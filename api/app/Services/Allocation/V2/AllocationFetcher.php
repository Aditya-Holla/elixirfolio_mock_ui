<?php

namespace App\Services\Allocation\V2;

use Exception;
use App\Models\User;
use App\Enums\PartnerCode;
use App\Enums\EngineVersionCode;
use App\Models\PlayerAllocation;
use App\Services\MirrorTrading\MirrorTrading;
use App\Services\Optimize\OptimizeEntityService;
use App\Models\DarwinPortfolio\Group\DarwinPortfolioGroupOptimizationCache;
use Illuminate\Support\Facades\DB;

class AllocationFetcher
{
    private array $failedToOptimizePlayers = [];

    public function __construct(
        private bool $realTime = false,
        private ?string $frequency = null
    ) {
    }

    /**
     * Get user subscriptions filtered by players
     *
     * @param User $user
     * @param array $players [['player_type' => 'value', 'player_id' => 'value']]
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getSubscriptions(User $user, array $players = [])
    {
        $query = $user->subscriptions();

        if (!empty($players)) {
            $query->where(function ($query) use ($players) {
                collect($players)
                    ->groupBy('player_type')
                    ->each(function ($group, $key) use ($query) {
                        $query->orWhere(function ($subquery) use ($group, $key) {
                            $subquery->where('player_type', $key)->whereIn('player_id', $group->pluck('player_id'));
                        });
                    });
            });
        }

        if ($this->frequency) {
            $reallocateColumn = $this->getFrequencyColumn();
            if ($reallocateColumn) {
                $query->where($reallocateColumn, true);
            }
        }

        return $query->get();
    }

    /**
     * Fetch allocations (real-time or cached)
     *
     * @param User $user
     * @param array $players
     * @return array
     */
    public function fetch(User $user, array $players = []): array
    {
        $subscriptions = $this->getSubscriptions($user, $players);

        if ($subscriptions->isEmpty()) {
            return [];
        }

        if ($this->realTime) {
            return $this->fetchRealTime($subscriptions, $user);
        }

        return $this->fetchFromDatabase($user, $subscriptions);
    }

    /**
     * Fetch allocations in real-time from APIs
     *
     * @param $subscriptions
     * @param User $user
     * @return array
     */
    private function fetchRealTime($subscriptions, User $user): array
    {
        $grouped = $subscriptions->groupBy('player_type');
        $results = [];

        // Fetch Darwin portfolio group allocations
        if ($grouped->has(PartnerCode::DARWIN_PORTFOLIO_GROUP->value)) {
            $darwinResults = $this->fetchDarwinAllocations(
                $grouped[PartnerCode::DARWIN_PORTFOLIO_GROUP->value]
            );
            $results = array_merge($results, $darwinResults);
        }

        // Fetch MirrorTrading allocations (portfolios & signal accounts)
        $mirrorTypes = [
            PartnerCode::PORTFOLIO->value,
            PartnerCode::SIGNAL_ACCOUNT->value
        ];

        $mirrorSubscriptions = $grouped->filter(function ($group, $type) use ($mirrorTypes) {
            return in_array($type, $mirrorTypes);
        });

        if ($mirrorSubscriptions->isNotEmpty()) {
            $mirrorResults = $this->fetchMirrorTradingAllocations($mirrorSubscriptions);
            $results = array_merge($results, $mirrorResults);
        }

        return $results;
    }

    /**
     * Fetch Darwin portfolio allocations from optimizer
     *
     * @param $subscriptions
     * @return array
     */
    private function fetchDarwinAllocations($subscriptions): array
    {
        $optimizeService = new OptimizeEntityService();
        $results = [];

        foreach ($subscriptions as $subscription) {
            try {
                $playerId = $subscription->player_id;
                $playerType = $subscription->player_type;

                $optimized = $optimizeService->get([
                    'id' => $playerId,
                    'type' => $playerType,
                    'secret' => config('my-stock-dna.platform_secret'),
                ]);

                if (!$optimized) {
                    $this->failedToOptimizePlayers[] = $optimizeService->failedToOptimizePlayers;
                    continue;
                }

                // Cache optimization result
                $this->cacheDarwinOptimization($optimized, $playerId);

                $engine = $optimized['engine'];
                $configuration = $optimized['darwin_state']['configuration'] ?? [];
                $currentAllocation = $optimized['current_allocation'] ?? null;

                if (!$currentAllocation) {
                    continue;
                }

                // Handle v4 engine format
                if ($engine === EngineVersionCode::VERSION_4->value) {
                    $currentAllocation = collect($currentAllocation)->map(function ($allocation) {
                        return [
                            'id' => $allocation['id'],
                            'name' => $allocation['name'],
                            'type' => $allocation['type'],
                            'allocation' => (float) number_format($allocation['allocation'] / 100, 8),
                        ];
                    })->toArray();
                }

                // Handle v5 engine format
                if ($engine === EngineVersionCode::VERSION_5->value) {
                    $riskLevel = $configuration['risk_level_for_optimization'] ?? null;
                    if ($riskLevel && isset($currentAllocation[$riskLevel])) {
                        $currentAllocation = $currentAllocation[$riskLevel];
                    }
                }

                $results[] = [
                    'player_id' => $playerId,
                    'player_type' => $playerType,
                    'allocations' => $currentAllocation,
                    'configuration' => is_array($configuration) ? json_encode($configuration) : $configuration,
                    'darwin_portfolio_engine' => $engine,
                    'darwin_portfolio_version' => $optimized['darwin_portfolio']['version'] ?? null,
                ];
            } catch (Exception $e) {
                logger()->error("Failed to fetch Darwin allocation for player {$subscription->player_id}: " . $e->getMessage());
                $this->failedToOptimizePlayers[] = [
                    'id' => $subscription->player_id,
                    'type' => $subscription->player_type,
                    'status' => $e->getMessage()
                ];
            }
        }

        return $results;
    }

    /**
     * Fetch MirrorTrading allocations (portfolios and signal accounts)
     *
     * @param $subscriptions
     * @return array
     */
    private function fetchMirrorTradingAllocations($subscriptions): array
    {
        $results = [];

        foreach ($subscriptions as $playerType => $subs) {
            // Group by configuration to batch API calls
            $groupedByConfig = $subs->groupBy(function ($sub) {
                $config = $sub->configuration ?? null;
                if ($config === null) {
                    return 'no_config';
                }
                $amount = $config['amount'] ?? null;
                $cashPercentage = $config['cash_percentage'] ?? null;
                return "amount_{$amount}_cash_{$cashPercentage}";
            });

            foreach ($groupedByConfig as $configGroup) {
                $players = $configGroup->map(function ($sub) {
                    return [
                        'player_id' => $sub->player_id,
                        'player_type' => $sub->player_type,
                        'configuration' => $sub->configuration ?? null
                    ];
                })->toArray();

                $allocations = $this->processMirrorTradingPlayers($players, $playerType);

                foreach ($allocations as $playerId => $allocationData) {
                    $results[] = [
                        'player_id' => $playerId,
                        'player_type' => $playerType,
                        'allocations' => $allocationData,
                    ];
                }
            }
        }

        return $results;
    }

    /**
     * Process MirrorTrading API call for portfolios/signal accounts
     * Delegates to shared MirrorTradingHelper
     *
     * @param array $players
     * @param string $playerType
     * @return array
     */
    private function processMirrorTradingPlayers(array $players, string $playerType): array
    {
        return MirrorTradingHelper::processMirrorTradingPlayers($players, $playerType);
    }

    /**
     * Fetch allocations from database
     *
     * @param User $user
     * @param $subscriptions
     * @return array
     */
    private function fetchFromDatabase(User $user, $subscriptions): array
    {
        $subscriptionMap = $subscriptions->groupBy('player_type');
        $results = [];

        foreach ($subscriptionMap as $playerType => $subs) {
            $playerIds = $subs->pluck('player_id');

            $query = PlayerAllocation::query()
                ->leftJoin('player_subscriptions', function ($join) {
                    $join->on('player_allocations.player_id', '=', 'player_subscriptions.player_id')
                        ->on('player_allocations.player_type', '=', 'player_subscriptions.player_type');
                })
                ->whereIn('player_allocations.player_id', $playerIds)
                ->where('player_allocations.player_type', $playerType)
                ->where('player_subscriptions.user_id', $user->id)
                ->where(function ($query) use ($user) {
                    $query->whereNull('player_allocations.user_id')
                        ->orWhere('player_allocations.user_id', $user->id);
                })
                ->select(
                    'player_allocations.player_id',
                    'player_allocations.player_type',
                    'player_allocations.allocation',
                    'player_subscriptions.configuration',
                    'player_subscriptions.meta',
                    'player_subscriptions.frequency'
                );

            if ($this->frequency) {
                $reallocateColumn = $this->getFrequencyColumn();
                if ($reallocateColumn) {
                    $query->where("player_subscriptions.{$reallocateColumn}", true);
                }
            }

            $allocations = $query->get()
                ->map(function ($player) {
                    $meta = json_decode($player->meta, true) ?? [];
                    return [
                        'player_id' => $player->player_id,
                        'player_type' => $player->player_type,
                        'allocations' => $player->allocation,
                        'configuration' => $player->configuration,
                        'darwin_portfolio_version' => $meta['darwin_portfolio_version'] ?? null,
                        'darwin_portfolio_engine' => $meta['darwin_portfolio_engine'] ?? null,
                    ];
                })
                ->toArray();

            $results = array_merge($results, $allocations);
        }

        return $results;
    }

    /**
     * Cache Darwin portfolio optimization result
     *
     * @param array|null $optimized
     * @param string $playerId
     * @return void
     */
    public function cacheDarwinOptimization(?array $optimized, string $playerId): void
    {
        try {
            DB::beginTransaction();

            DarwinPortfolioGroupOptimizationCache::updateOrCreate(
                ['darwin_portfolio_group_id' => $playerId],
                [
                    'darwin_portfolio_group_id' => $playerId,
                    'latest_run_cache_key' => $optimized['optimization_id'] ?? null,
                ]
            );

            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            logger()->error("Failed to cache Darwin optimization: {$e->getMessage()}");
        }
    }

    /**
     * Get failed optimization players (for debugging)
     *
     * @return array
     */
    public function getFailedPlayers(): array
    {
        return $this->failedToOptimizePlayers;
    }

    /**
     * Get the database column name for the given frequency
     *
     * @return string|null
     */
    private function getFrequencyColumn(): ?string
    {
        $frequencyCodes = [
            'daily' => 'reallocate_daily',
            'weekly' => 'reallocate_weekly',
            'monthly' => 'reallocate_monthly',
            'quarterly' => 'reallocate_quarterly',
        ];

        return $frequencyCodes[$this->frequency] ?? null;
    }
}
