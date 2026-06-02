<?php

namespace App\Services\Allocation;

use Exception;
use App\Models\User;
use RuntimeException;
use App\Enums\PartnerCode;
use App\Enums\EngineVersionCode;
use App\Models\PlayerAllocation;
use Illuminate\Support\Facades\DB;
use Spatie\SimpleExcel\SimpleExcelWriter;
use App\Services\MirrorTrading\MirrorTrading;
use App\Services\Optimize\OptimizeEntityService;
use App\Services\MirrorTrading\MirrorTradingService;
use App\Models\DarwinPortfolio\Group\DarwinPortfolioGroupOptimizationCache;

class AllocationService
{
    private $failedToOptimizePlayers = [];
    private $debug;
    private $frequency;
    private $realTime;

    public function __construct($realTime = false, $frequency = null, $debug = true)
    {
        $frequencyCodes = [
            'daily' => 'D',
            'weekly' => 'W',
            'monthly' => 'M',
            'quarterly' => 'Q',
        ];

        $this->realTime = $realTime;
        $this->frequency = $frequencyCodes[$frequency] ?? null;
        $this->debug = $debug;
    }

    public function playerSubscriptions(User $user, $players = [])
    {
        return $user->subscriptions()
            ->where(function ($query) use ($players) {
                foreach ($players as $player) {
                    $query->orWhere(function ($subQuery) use ($player) {
                        $subQuery->where('player_type', $player['player_type'])
                            ->where('player_id', $player['player_id']);
                    });
                }
            })->get();
    }

    public function getAllocations(User $user, $players = [])
    {
        try {
            $playerSubscriptions = $this->playerSubscriptions($user, $players);

            $allocations = $this->processAllocations($playerSubscriptions, $user);

            if (!$allocations) {
                return $allocations;
            }

            $allocationsWithPlayerName = $this->getAllocationsWithPlayerName($allocations);

            $allocationsWithTickerFields = $this->getAllocationsWithTickerFields($allocationsWithPlayerName);

            return $allocationsWithTickerFields;
        } catch (Exception $e) {
            throw new Exception("Failed to fetch user allocations: " . $e->getMessage(), 500);
        }
    }

    public function formatAllocations($allocations)
    {
        return collect($allocations)->flatMap(function ($player) {
            return collect($player['allocations'])->map(function ($allocation) use ($player) {

                $report = [
                    'player_type' => $player['player_type'],
                    'player_name' => $player['player_name'],
                    'player_id' => $player['player_id'],
                    'id' => $allocation['id'],
                    'type' => $allocation['type'],
                    'name' => $allocation['name'],
                    'allocation' => $allocation['allocation'],
                ];

                if ($this->debug) {
                    $report = array_merge($report, [
                        'configuration' => $player['configuration'] ?? null,
                        'darwin_portfolio_engine' => isset($player['darwin_portfolio_engine']) ? (int) $player['darwin_portfolio_engine'] : null,
                        'darwin_portfolio_version' => $player['darwin_portfolio_version'] ?? null,
                    ]);
                }

                $report = array_merge($report, [
                    'ticker_name' => $allocation['ticker_name'] ?? null,
                    'ticker_allocation' => $allocation['ticker_allocation'] ?? null,
                    'ticker_type' => $allocation['ticker_type'] ?? null,
                    'ticker_symbol' => $allocation['ticker_symbol'] ?? null,
                    'ticker_tag' => $allocation['ticker_tag'] ?? null,
                    'scaled_allocation' => $allocation['scaled_allocation'] ?? null,
                ]);

                return $report;
            });
        });
    }

    public function formatLevelOneSimpleReportAllocations($allocations)
    {
        return $this->formatSimpleReportAllocations($allocations, false);
    }

    public function formatLevelTwoSimpleReportAllocations($allocations)
    {
        return $this->formatSimpleReportAllocations($allocations, true);
    }

    private function formatSimpleReportAllocations($allocations, $aggregate = false)
    {
        return collect($allocations)
            ->map(function ($players) use ($aggregate) {
                $mapped = $this->mapPlayerAllocations($players);
                return $aggregate
                    ? $this->aggregateByPlayerAndTicker($mapped)
                    : $mapped;
            });
    }

    private function mapPlayerAllocations($players)
    {
        return collect($players['allocations'])->map(function ($allocation) use ($players) {
            return [
                'player_id' => $players['player_id'],
                'player_name' => $players['player_name'],
                'ticker_symbol' => $allocation['ticker_symbol'] ?? null,
                'scaled_allocation' => $allocation['scaled_allocation'] ?? 0,
            ];
        })->sortBy('player_name');
    }

    private function aggregateByPlayerAndTicker($items)
    {
        return $items
            ->groupBy(fn($item) => "{$item['player_id']}-{$item['player_name']}-{$item['ticker_symbol']}")
            ->map(function ($group) {
                $first = $group->first();
                return [
                    'player_id' => $first['player_id'],
                    'player_name' => $first['player_name'],
                    'ticker_symbol' => $first['ticker_symbol'],
                    'scaled_allocation' => $group->sum('scaled_allocation'),
                ];
            })
            ->values();
    }

    public function formatLevelZeroSimpleReportAllocation($allocations)
    {
        return collect($allocations)
            ->map(function ($players, $type) {
                return collect($players['allocations'])->map(function ($allocation) use ($players) {
                    return [
                        'player_id' => $players['player_id'],
                        'player_name' => $players['player_name'],
                        'name' => $allocation['name'] ?? null,
                        'scaled_allocation' => $allocation['allocation'] ?? 0,
                    ];
                });
            })->sortBy('name');
    }

    public function addHeaderForSimpleReportAllocations($writer, $reportLevel)
    {
        $levels = [
            'l0' => [
                'player_id',
                'player_name',
                'name',
                'sum_of_scaled_allocation'
            ],
            'l1' => [
                'player_id',
                'player_name',
                'ticker_symbol',
                'sum_of_scaled_allocation'
            ],
            'l2' => [
                'player_id',
                'player_name',
                'ticker_symbol',
                'sum_of_scaled_allocation'
            ],
        ];
        return $writer->addHeader($levels[$reportLevel]);
    }

    public function addHeaderForAllocations($writer)
    {
        $headers = [
            'player_type',
            'player_name',
            'player_id',
            'id',
            'type',
            'name',
            'allocation',
        ];

        if ($this->debug) {
            $headers = array_merge($headers, [
                'configuration',
                'darwin_portfolio_engine',
                'darwin_portfolio_version'
            ]);
        }

        $headers = array_merge($headers, [
            'ticker_name',
            'ticker_allocation',
            'ticker_type',
            'ticker_symbol',
            'ticker_tag',
            'scaled_allocation',
        ]);

        return $writer->addHeader($headers);
    }

    public function downloadAllocationFile($allocations, $extension)
    {
        $currentDateTime = now()->format('Y_m_d_H_i_s');
        $fileName = "player_allocations_{$currentDateTime}.{$extension}";
        return $this->generateAllocationsExcelDownload($allocations, $fileName);
    }

    public function generateAllocationFile($allocations)
    {
        $flattenedData = $this->formatLevelOneSimpleReportAllocations($allocations);
        $fileName = 'allocations_' . now()->format('Y_m_d_H_i_s') . '-' . rand(1, 10) . '.csv';
        $filePath = storage_path('app/temp/' . $fileName);

        if (!file_exists(dirname($filePath))) {
            mkdir(dirname($filePath), 0755, true);
        }
        $writer = SimpleExcelWriter::create($filePath);
        $writer = $this->addHeaderForSimpleReportAllocations($writer, 'l1');

        $flattenedData->each(function ($allocations) use ($writer) {
            $allocations->each(function ($row) use ($writer) {
                $writer->addRow($row);
            });
        });

        $writer->close();

        return [$filePath, $fileName];
    }

    public function formatTickerAllocations($allocationsWithPlayers)
    {
        if (empty($allocationsWithPlayers)) {
            return collect([]);
        }

        $allTags = $this->extractUniqueTickerTags($allocationsWithPlayers);

        return collect($allocationsWithPlayers)->map(function ($allocationsWithPlayer) use ($allTags) {
            return $this->buildAllocationRow($allocationsWithPlayer, $allTags);
        });
    }

    private function extractUniqueTickerTags($allocationsWithPlayers)
    {
        return collect($allocationsWithPlayers)
            ->flatMap(
                fn($item) => collect($item['allocations'])
                    ->where('ticker_type', 'ticker')
                    ->pluck('ticker_tag')
            )
            ->unique()
            ->sort()
            ->values();
    }

    private function buildAllocationRow($allocationsWithPlayer, $allTags)
    {
        $allocationsByTag = collect($allocationsWithPlayer['allocations'])
            ->where('ticker_type', 'ticker')
            ->groupBy('ticker_tag')
            ->map(fn($group) => (float) number_format($group->sum('scaled_allocation'), 8));

        $row = ['UMAi Portfolios' => $allocationsWithPlayer['player_name']];
        $row['player-type'] = $allocationsWithPlayer['player_type'];

        foreach ($allTags as $tag) {
            $row[$tag] = $allocationsByTag->get($tag, 0);
        }

        return $row;
    }

    public function downloadTickersAllocationsFile($allocations, $extension)
    {
        return $this->generateTickersAllocationsExcelDownload($allocations, $extension);
    }

    public function generateExtendedTickersAllocations($allocations)
    {
        $uniqueMteStrategyIds = $this->extractUniqueMteStrategyIds($allocations);
        $signalAccountTickersAllocations = $this->getSignalAccountAllocations($uniqueMteStrategyIds);

        return $this->expandMteStrategyAllocations(
            $allocations,
            $signalAccountTickersAllocations
        );
    }

    public function downloadLevelOneSimpleReportAllocationsFile($allocations, $extension)
    {
        return $this->generateSimpleReportAllocationsExcelDownload($allocations, $extension, 'l1');
    }

    public function downloadLevelTwoSimpleReportAllocationsFile($allocations, $extension)
    {
        return $this->generateSimpleReportAllocationsExcelDownload($allocations, $extension, 'l2');
    }

    public function downloadLevelZeroSimpleReportAllocationsFile($allocations, $extension)
    {
        return $this->generateSimpleReportAllocationsExcelDownload($allocations, $extension, 'l0');
    }

    public function downloadIntermediateTickersAllocationsFile($allocations, $extension)
    {
        $currentDateTime = now()->format('Y_m_d_H_i_s');
        $fileName = "current_allocation_report_complete_{$currentDateTime}.{$extension}";
        return $this->generateAllocationsExcelDownload($allocations, $fileName);
    }

    private function extractUniqueMteStrategyIds($allocations)
    {
        return collect($allocations)
            ->flatMap(
                fn($allocation) =>
                collect($allocation['allocations'])
                    ->where('type', 'mte-strategy')
                    ->pluck('id')
            )
            ->unique()
            ->values();
    }

    private function getSignalAccountAllocations($mteStrategyIds)
    {
        if ($mteStrategyIds->isEmpty()) {
            return [];
        }

        $playerIds = $mteStrategyIds->map(fn($id) => ['player_id' => $id]);

        return $this->processMirrorTradingPlayers($playerIds, 'signal-account');
    }

    private function expandMteStrategyAllocations($allocations, $signalAccountAllocations)
    {
        return collect($allocations)->map(function ($allocation) use ($signalAccountAllocations) {
            return [
                'player_name' => $allocation['player_name'],
                'player_id' => $allocation['player_id'],
                'player_type' => $allocation['player_type'],
                'allocations' => $this->expandAllocations(
                    $allocation,
                    $signalAccountAllocations
                ),
                'configuration' => $allocation['configuration'] ?? null,
                'darwin_portfolio_engine' => $allocation['darwin_portfolio_engine'] ?? null,
                'darwin_portfolio_version' => $allocation['darwin_portfolio_version'] ?? null,
            ];
        });
    }

    private function expandAllocations($rawAllocation, $signalAccountAllocations)
    {
        return collect($rawAllocation['allocations'])
            ->flatMap(function ($allocation) use ($signalAccountAllocations) {
                if ($allocation['type'] === 'cash') {
                    return [
                        [
                            'id' => 'CASHX',
                            'type' => $allocation['type'],
                            'allocation' => $allocation['allocation'],
                            'name' => 'CASHX',
                            'ticker_allocation' => 1,
                            'ticker_tag' => 'cash',
                            'ticker_symbol' => 'CASHX',
                            'ticker_type' => 'cash',
                            'ticker_name' => 'CASHX',
                            'scaling_factor' => 1,
                            'scaled_allocation' => $allocation['allocation'],
                        ]
                    ];
                }

                if ($allocation['type'] === 'ticker') {
                    return [
                        [
                            'id' => $allocation['id'],
                            'name' => $allocation['name'],
                            'type' => $allocation['type'],
                            'allocation' => $allocation['allocation'],
                            'ticker_name' => $allocation['name'],
                            'ticker_allocation' => 1,
                            'ticker_symbol' => $allocation['symbol'],
                            'ticker_type' => $allocation['type'],
                            'ticker_tag' => $allocation['tag'],
                            'scaling_factor' => 1,
                            'scaled_allocation' => $allocation['allocation'],
                        ]
                    ];
                }

                if ($allocation['type'] === 'ux-wealth-strategy') {
                    return [
                        [
                            'id' => $allocation['id'],
                            'name' => $allocation['name'],
                            'type' => $allocation['type'],
                            'allocation' => $allocation['allocation'],
                            'ticker_name' => $allocation['name'],
                            'ticker_allocation' => $allocation['allocation'],
                            'ticker_symbol' => $allocation['name'],
                            'ticker_type' => $allocation['type'],
                            'ticker_tag' => $allocation['type'],
                            'scaling_factor' => $allocation['allocation'],
                            'scaled_allocation' => $allocation['allocation'],
                        ]
                    ];
                }

                if ($allocation['type'] === 'mte-strategy') {
                    return $this->expandMteStrategy($allocation, $signalAccountAllocations);
                }

                return [$allocation];
            })
            ->toArray();
    }

    private function expandMteStrategy($mteAllocation, $signalAccountAllocations)
    {
        $strategyAllocations = $signalAccountAllocations[$mteAllocation['id']] ?? [];

        return collect($strategyAllocations)->map(function ($tickerAllocation) use ($mteAllocation) {
            if ($tickerAllocation['type'] === 'ticker') {
                return array_merge($tickerAllocation, [
                    'id' => $mteAllocation['id'],
                    'symbol' => $tickerAllocation['id'],
                    'name' => $mteAllocation['name'],
                    'type' => $mteAllocation['type'],
                    'allocation' => $mteAllocation['allocation'],
                    'configuration' => $mteAllocation['configuration'] ?? null,
                    'darwin_portfolio_engine' => $mteAllocation['darwin_portfolio_engine'] ?? null,
                    'darwin_portfolio_version' => $mteAllocation['darwin_portfolio_version'] ?? null,
                    'ticker_name' => $tickerAllocation['ticker_name'] ?? null,
                    'ticker_type' => $tickerAllocation['type'] ?? null,
                    'ticker_allocation' => $tickerAllocation['allocation'] ?? 1,
                    'ticker_symbol' => $tickerAllocation['id'],
                    'ticker_tag' => $tickerAllocation['tag'],
                    'scaling_factor' => $mteAllocation['allocation'],
                    'scaled_allocation' => $tickerAllocation['allocation'] * $mteAllocation['allocation'],
                ]);
            }

            if ($tickerAllocation['type'] === 'cash') {
                return array_merge($tickerAllocation, [
                    'id' => $mteAllocation['id'],
                    'symbol' => 'cash',
                    'name' => $mteAllocation['name'],
                    'type' => $mteAllocation['type'],
                    'allocation' => $mteAllocation['allocation'],
                    'ticker_name' => 'CASHX',
                    'ticker_type' => $tickerAllocation['type'] ?? null,
                    'ticker_allocation' => $tickerAllocation['allocation'] ?? null,
                    'ticker_tag' => 'cash',
                    'ticker_symbol' => 'CASHX',
                    'scaling_factor' => $mteAllocation['allocation'],
                    'scaled_allocation' => $tickerAllocation['allocation'] * $mteAllocation['allocation'],
                ]);
            }

            return $tickerAllocation;
        });
    }

    private function addFailedAllocationReportPlayers($writer)
    {
        $writer->addRow([]);
        $writer->addRow(['Failed optimizations']);

        $writer->addHeader(['id', 'player', 'name', 'status']);

        $mirrorTradingService = new MirrorTradingService;

        $players = collect($this->failedToOptimizePlayers)
            ->groupBy('type')
            ->flatMap(function ($players, $type) use ($mirrorTradingService) {

                $ids = $players->pluck('id')->toArray();
                $playersWithName = $mirrorTradingService->getPlayersFields($type, $ids);

                return collect($playersWithName)->map(fn($player) => [
                    'id' => $player['id'],
                    'name' => $player['name'],
                    'type' => $type,
                ]);
            })
            ->map(function ($player) {
                $status = collect($this->failedToOptimizePlayers)
                    ->firstWhere(
                        fn($tp) =>
                        $tp['id'] === $player['id'] &&
                        $tp['type'] === $player['type']
                    )['status'] ?? null;

                return [
                    'id' => $player['id'],
                    'name' => $player['name'],
                    'type' => $player['type'],
                    'status' => $status,
                ];
            })
            ->values()
            ->toArray();

        foreach ($players as $failed) {
            $writer->addRow([
                'id' => $failed['id'],
                'player' => $failed['type'],
                'name' => $failed['name'],
                'status' => $failed['status'],
            ]);
        }

        return $writer;
    }

    private function generateAllocationsExcelDownload($allocations, $fileName)
    {
        $writer = SimpleExcelWriter::streamDownload($fileName);
        $writer = $this->addHeaderForAllocations($writer);
        $allocations->each(function ($row) use ($writer) {
            $writer->addRow($row);
        });

        if ($this->debug) {
            $writer = $this->addFailedAllocationReportPlayers($writer);
        }

        return $writer->toBrowser();
    }

    private function generateSimpleReportAllocationsExcelDownload($allocations, $extension, $reportLevel)
    {
        $currentDateTime = now()->format('Y_m_d_H_i_s');
        $levels = [
            'l0' => ['file_name' => "current_allocation_report_level0_{$currentDateTime}"],
            'l1' => ['file_name' => "current_allocation_report_level1_{$currentDateTime}"],
            'l2' => ['file_name' => "current_allocation_report_level2_{$currentDateTime}"],
        ];
        $fileName = $levels[$reportLevel]['file_name'];
        $writer = SimpleExcelWriter::streamDownload("{$fileName}.{$extension}");
        $writer = $this->addHeaderForSimpleReportAllocations($writer, $reportLevel);
        $allocations->each(function ($allocations) use ($writer) {
            $allocations->each(function ($row) use ($writer) {
                $writer->addRow($row);
            });
        });

        return $writer->toBrowser();
    }

    private function generateTickersAllocationsExcelDownload($allocations, $extension)
    {
        $currentDateTime = now()->format('Y_m_d_H_i_s');
        $fileName = $fileName = "tickers_player_allocations_{$currentDateTime}.{$extension}";
        $writer = SimpleExcelWriter::streamDownload($fileName);
        $allocations->each(fn($row) => $writer->addRow($row));

        return $writer->toBrowser();
    }

    private function processAllocations($playerSubscriptions, $user)
    {
        try {
            $results = collect();
            $playerSubscriptionsGroupedByPlayerType = $playerSubscriptions->groupBy('player_type')
                ->filter(function ($entities) {
                    return $entities->isNotEmpty();
                });

            foreach ($playerSubscriptionsGroupedByPlayerType as $playerType => $playerSubscriptions) {
                $allocations = $this->realTime ?
                    $this->getRealTimePlayerAllocations($playerSubscriptions, $playerType) :
                    $this->getStoredPlayerAllocations($playerSubscriptions, $playerType, $user);

                $results = $results->concat(collect($allocations));
            }

            $response = $results->toArray();

            return $response;
        } catch (Exception $e) {
            throw new Exception("Failed to process allocations: " . $e->getMessage(), $e->getCode() ?: 500);
        }
    }

    public function cacheDarwinPortfolioGroupOptimization(null|array $optimized, string $playerId)
    {
        try {
            DB::beginTransaction();

            DarwinPortfolioGroupOptimizationCache::updateOrCreate([
                'darwin_portfolio_group_id' => $playerId,
            ], [
                'darwin_portfolio_group_id' => $playerId,
                'latest_run_cache_key' => $optimized['optimization_id'] ?? null,
            ]);

            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            throw new RuntimeException("Failed to store cache. {$e->getMessage()}");
        }
    }

    public function getRealTimePlayerAllocations($playerSubscriptions, $playerType)
    {
        try {
            if ($playerType === PartnerCode::PORTFOLIO->value || $playerType === PartnerCode::SIGNAL_ACCOUNT->value) {
                $players = $playerSubscriptions
                    ->filter(function ($playerSubscription) {
                        if ($this->frequency) {
                            return $playerSubscription->frequency === $this->frequency;
                        }
                        return $playerSubscription;
                    })
                    ->filter(fn($playerSubscription) => $playerSubscription->player_type === PartnerCode::PORTFOLIO->value || $playerSubscription->player_type === PartnerCode::SIGNAL_ACCOUNT->value)
                    ->map(fn($playerSubscription) => [
                        'player_id' => $playerSubscription->player_id,
                        'player_type' => $playerSubscription->player_type,
                        'configuration' => $playerSubscription->configuration ?? null
                    ])->toArray();

                $mirrorTradingAllocations = $this->fetchMirrorTradingPlayersAllocations($players);

                return collect($mirrorTradingAllocations)
                    ->reduce(function ($carry, $mirrorTradingAllocation, $key) use ($playerType) {
                        $carry[] = [
                            'player_id' => $key,
                            'player_type' => $playerType,
                            'allocations' => $mirrorTradingAllocation,
                        ];
                        return $carry;
                    }, []);
            }

            $optimizeService = new OptimizeEntityService();

            return $playerSubscriptions
                ->filter(function ($playerSubscription) {
                    if ($this->frequency) {
                        return $playerSubscription->frequency === $this->frequency;
                    }

                    return $playerSubscription;
                })
                ->filter(fn($playerSubscription) => $playerSubscription->player_type === PartnerCode::DARWIN_PORTFOLIO_GROUP->value)
                ->map(function ($playerSubscription) use ($optimizeService) {
                    $playerId = $playerSubscription->player_id;
                    $playerType = $playerSubscription->player_type;
                    $optimized = $optimizeService->get([
                        'id' => $playerId,
                        'type' => $playerType,
                        'secret' => config('my-stock-dna.platform_secret'),
                    ]);

                    if (!$optimized) {
                        $this->failedToOptimizePlayers[] = $optimizeService->failedToOptimizePlayers;
                        return [];
                    }
                    $this->cacheDarwinPortfolioGroupOptimization($optimized, $playerId);

                    $engine = $optimized['engine'];
                    $configuration = $optimized['darwin_state']['configuration'];

                    if ($optimized && isset($optimized['current_allocation'])) {
                        $currentAllocation = $optimized['current_allocation'] ?? null;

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

                        if ($engine === EngineVersionCode::VERSION_5->value) {
                            $currentAllocation = $optimized['current_allocation'][$configuration['risk_level_for_optimization']];
                        }

                        return [
                            'player_id' => $playerId,
                            'player_type' => $playerType,
                            'allocations' => $currentAllocation,
                            'configuration' => is_array($configuration) ? json_encode($configuration) : $configuration,
                            'darwin_portfolio_engine' => $engine,
                            'darwin_portfolio_version' => $optimized['darwin_portfolio']['version'],
                        ];
                    }
                })->filter(fn($allocation) => !empty($allocation))
                ->toArray();
        } catch (Exception $e) {
            info("Failed to fetch darwin portfolio allocations. {$e->getMessage()}");
        }
    }

    public function getAllocationsWithPlayerName($playersWithAllocations)
    {
        return collect($playersWithAllocations)
            ->groupBy('player_type')
            ->flatMap(function ($playersAllocations, $playerType) {
                $ids = $playersAllocations->pluck('player_id');
                $response = (new MirrorTradingService())->getPlayersFields($playerType, $ids);

                $allocations = collect($playersAllocations)->map(function ($playersAllocation) use ($response) {
                    $response = collect($response)->where('id', $playersAllocation['player_id'])->first();
                    return [
                        'player_name' => $response['name'],
                        ...$playersAllocation
                    ];
                })->toArray();

                return $allocations;
            })->toArray();
    }

    public function getAllocationsWithTickerFields($playersWithAllocations)
    {
        return collect($playersWithAllocations)->map(function ($playerWithAllocation) {
            $symbols = collect($playerWithAllocation['allocations'])
                ->filter(fn($allocation) => $allocation['type'] === 'ticker')
                ->pluck('id')
                ->unique();

            if ($symbols) {
                $response = (new MirrorTradingService())->getTickersFields($symbols);
            }

            $allocations = collect($playerWithAllocation['allocations'])->map(function ($allocation) use ($response) {

                if ($allocation['type'] === 'ticker') {
                    $ticker = collect($response)->where('symbol', $allocation['id'])->first();
                    $tag = collect($ticker['tags'])->filter(fn($tag) => $tag['type'] === 'asset-type')->first();
                    return [
                        'id' => $ticker['id'],
                        'name' => $ticker['name'],
                        'allocation' => $allocation['allocation'],
                        'tag' => $tag['slug']['en'] ?? 'undefined',
                        'type' => $allocation['type'],
                        'symbol' => $allocation['id'],
                    ];
                }
                return $allocation;
            })->toArray();

            return [
                "player_name" => $playerWithAllocation['player_name'],
                "player_id" => $playerWithAllocation['player_id'],
                "player_type" => $playerWithAllocation['player_type'],
                "allocations" => $allocations,
                "configuration" => $playerWithAllocation['configuration'] ?? null,
                'darwin_portfolio_engine' => $playerWithAllocation['darwin_portfolio_engine'] ?? null,
                'darwin_portfolio_version' => $playerWithAllocation['darwin_portfolio_version'] ?? null,
            ];
        })->toArray();
    }

    public function fetchMirrorTradingPlayersAllocations(array $players)
    {
        try {
            $playersForAllocation = collect($players);
            $results = [];

            $groupedByPlayerType = $playersForAllocation->groupBy('player_type')
                ->filter(function ($entities) {
                    return $entities->isNotEmpty();
                });

            foreach ($groupedByPlayerType as $playerType => $entities) {
                $groupedByConfiguration = $this->groupByConfiguration($entities);

                foreach ($groupedByConfiguration as $configGroup) {
                    $processedData = $this->processMirrorTradingPlayers($configGroup, $playerType);
                    if ($processedData) {
                        foreach ($processedData as $key => $value) {
                            $results[$key] = $value;
                        }
                    }
                }
            }

            return $results;
        } catch (Exception $e) {
            throw new Exception("Failed to process portfolio and signal account players: " . $e->getMessage(), 500);
        }
    }

    private function groupByConfiguration($entities)
    {
        return $entities->groupBy(function ($player) {
            $config = $player['configuration'] ?? null;

            if ($config === null) {
                return 'no_config';
            }

            $amount = $config['amount'] ?? null;
            $cashPercentage = $config['cash_percentage'] ?? null;

            return "amount_{$amount}_cash_{$cashPercentage}";
        })->values();
    }

    private function processMirrorTradingPlayers($entities, $playerType)
    {
        $players = [
            PartnerCode::PORTFOLIO->value => ['path' => 'portfolios', 'id' => 'portfolio_id'],
            PartnerCode::SIGNAL_ACCOUNT->value => ['path' => 'signal-accounts', 'id' => 'signal_account_id'],
        ];

        if (!isset($players[$playerType])) {
            throw new Exception("Unsupported player type: {$playerType}", 400);
        }

        $entitiesMap = $entities->keyBy('player_id');
        $playerIds = $entitiesMap->pluck('player_id');

        if ($playerIds->isEmpty()) {
            throw new Exception("No player IDs found for player type: {$playerType}", 400);
        }

        $groupFirstEntity = $entities->first();
        $configuration = $groupFirstEntity['configuration'] ?? null;

        $payload = [
            'generate_complete_report' => true,
            'hide_zero_allocation' => false,
            'secret' => config('my-stock-dna.platform_secret'),
            'ids' => $playerIds,
            'format' => 'json'
        ];

        $payload['amount'] = $configuration['amount'] ?? null;
        $payload['cash_percentage'] = $configuration['cash_percentage'] ?? null;

        if (empty($payload['secret'])) {
            throw new Exception("Platform secret not configured", 500);
        }

        try {
            $mirrorTrading = new MirrorTrading();
            $response = $mirrorTrading->post(
                "/reports/{$players[$playerType]['path']}/generate-current-allocation-report",
                $payload,
                ["is_raw_response" => false]
            );

            if (!$response) {
                throw new Exception("Empty response from MirrorTrading API", 502);
            }

            if (!isset($response['data']) || !is_array($response['data'])) {
                throw new Exception("Invalid response format from MirrorTrading API", 502);
            }

            return collect($response['data'])
                ->filter(fn($allocation) => $allocation['reported_allocation'] != 0)
                ->map(function ($allocation) use ($players, $playerType) {
                    if (!isset($allocation['symbol']) || !isset($allocation['reported_allocation'])) {
                        throw new Exception("Invalid allocation data structure", 502);
                    }

                    return [
                        'player_id' => $allocation[$players[$playerType]['id']],
                        'allocation_data' => [
                            'id' => $allocation['symbol'],
                            'name' => $allocation['symbol'],
                            'allocation' => (float) number_format($allocation['reported_allocation'] / 100, 8),
                            'type' => $allocation['symbol'] === 'CASH-1' ? 'cash' : 'ticker',
                            'entity' => $playerType,
                            'tag' => $allocation['tag'],
                            'ticker_name' => $allocation['ticker_name'] ?? null,
                        ]
                    ];
                })
                ->groupBy('player_id')
                ->map(function ($group) {
                    return $group->pluck('allocation_data')->toArray();
                })
                ->toArray();
        } catch (Exception $e) {
            $playerIdsInString = implode(',', $playerIds->toArray());
            logger()->error("Failed to fetch player allocations for type '{$playerType}' where ids : [{$playerIdsInString}] " . $e->getMessage());
        }
    }

    private function getStoredPlayerAllocations($playerSubscriptions, $playerType, $user)
    {
        $playerSubscriptionsMap = $playerSubscriptions->keyBy('player_id');
        $playerIds = $playerSubscriptionsMap->pluck('player_id');

        if ($playerIds->isEmpty()) {
            throw new Exception("No IDs found for entity {$playerType}.", 400);
        }

        try {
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
                $query->where('player_subscriptions.frequency', $this->frequency);
            }

            return $query->get()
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
                })->toArray();
        } catch (Exception $e) {
            throw new Exception(
                "Failed to fetch players allocations: " . $e->getMessage(),
                $e->getCode() ?: 502
            );
        }
    }
}
