<?php

namespace App\Services\Allocation\V2;

use App\Services\MirrorTrading\MirrorTradingService;
use App\Enums\PartnerCode;

class AllocationEnricher
{
    private MirrorTradingService $mirrorTradingService;

    public function __construct()
    {
        $this->mirrorTradingService = new MirrorTradingService();
    }

    /**
     * Add all enrichments (player names and ticker data)
     *
     * @param array $allocations
     * @return array
     */
    public function addAll(array $allocations): array
    {
        $allocations = $this->addPlayerNames($allocations);
        $allocations = $this->addTickerData($allocations);
        return $allocations;
    }

    /**
     * Expand MTE strategies to show underlying tickers
     * This fetches signal account data and expands MTE strategies into their actual ticker allocations
     * Also enriches regular cash/ticker allocations with proper field structure
     *
     * @param array $allocations
     * @return array
     */
    public function expandMteStrategies(array $allocations): array
    {
        // Extract unique MTE strategy IDs
        $mteStrategyIds = $this->extractUniqueMteStrategyIds($allocations);

        // Fetch signal account allocations for MTE strategies (if any exist)
        $signalAccountAllocations = [];
        if ($mteStrategyIds->isNotEmpty()) {
            $signalAccountAllocations = $this->getSignalAccountAllocations($mteStrategyIds);
        }

        // ALWAYS expand allocations to enrich cash/ticker with proper fields
        // This is needed even without MTE strategies to add ticker_allocation, ticker_type, etc.
        return $this->expandMteStrategyAllocations($allocations, $signalAccountAllocations);
    }

    /**
     * Add player names to allocations by fetching from MirrorTrading API
     *
     * @param array $allocations
     * @return array
     */
    public function addPlayerNames(array $allocations): array
    {
        $groupedPlayersWithFieldsIncluded = collect($allocations)
            ->pluck('allocations')
            ->flatten(1)
            ->whereIn('type', ['mte-strategy'])
            ->groupBy('type')
            ->map(function ($allocations, $playerType) {
                $ids = $allocations->pluck('id')->unique()->toArray();
                return $this->mirrorTradingService->getPlayersFields($playerType, $ids);
            })->toArray();

        $allocations = collect($allocations)->map(function ($allocation) use ($groupedPlayersWithFieldsIncluded) {
            if (!isset($allocation['allocations'])) {
                return $allocation;
            }

            $allocation['allocations'] = collect($allocation['allocations'])
                ->map(function ($item) use ($groupedPlayersWithFieldsIncluded) {
                    $type = $item['type'];
                    if (array_key_exists($type, $groupedPlayersWithFieldsIncluded)) {
                        $groupedPlayerWithFieldsIncluded = $groupedPlayersWithFieldsIncluded[$type];
                        $playerWithExtraField = collect($groupedPlayerWithFieldsIncluded)->where('id', $item['id'])->first();
                        if ($playerWithExtraField) {
                            $item['ticker_symbol'] = $playerWithExtraField['symbol'];
                            return $item;
                        }
                    }
                    return $item;
                })
                ->toArray();

            return $allocation;
        })->toArray();

        $grouped = collect($allocations)->groupBy('player_type');

        return $grouped->flatMap(function ($players, $playerType) {
            $ids = $players->pluck('player_id')->unique();

            try {
                $playerDetails = $this->mirrorTradingService->getPlayersFields($playerType, $ids);

                return $players->map(function ($allocation) use ($playerDetails) {
                    $player = collect($playerDetails)->firstWhere('id', $allocation['player_id']);
                    $allocation['player_name'] = $player['name'] ?? 'Unknown';
                    return $allocation;
                });
            } catch (\Exception $e) {
                // If fetching player names fails, return allocations without names
                logger()->warning("Failed to fetch player names for type {$playerType}: " . $e->getMessage());
                return $players;
            }
        })->values()->toArray();
    }

    /**
     * Add ticker details to allocations by fetching from MirrorTrading API
     * Also handles cash allocations by setting ticker_symbol to 'CASHX'
     *
     * @param array $allocations
     * @return array
     */
    public function addTickerData(array $allocations): array
    {
        // Extract unique ticker symbols from all allocations
        $symbols = collect($allocations)
            ->pluck('allocations')
            ->flatten(1)
            ->where('type', 'ticker')
            ->pluck('id')
            ->unique()
            ->filter();

        $tickerDetails = [];
        if ($symbols->isNotEmpty()) {
            try {
                $tickerDetails = $this->mirrorTradingService->getTickersFields($symbols);
            } catch (\Exception $e) {
                logger()->warning("Failed to fetch ticker data: " . $e->getMessage());
            }
        }

        // Process allocations - enrich tickers and handle cash
        return collect($allocations)->map(function ($allocation) use ($tickerDetails) {
            if (!isset($allocation['allocations'])) {
                return $allocation;
            }

            $allocation['allocations'] = collect($allocation['allocations'])
                ->map(function ($item) use ($tickerDetails) {
                    // Handle ticker type - fetch details from API
                    if (($item['type'] ?? null) === 'ticker') {
                        $ticker = collect($tickerDetails)->firstWhere('symbol', $item['id']);

                        if ($ticker) {
                            $item['id'] = $ticker['id'] ?? $item['id'];
                            $item['name'] = $ticker['name'] ?? $item['name'];
                            $item['ticker_name'] = $ticker['name'] ?? null;
                            $item['ticker_symbol'] = $ticker['symbol'] ?? null;

                            // Extract asset-type tag
                            $tag = collect($ticker['tags'] ?? [])
                                ->firstWhere('type', 'asset-type');
                            $item['ticker_tag'] = $tag['slug']['en'] ?? 'undefined';

                            // Extract price data as flat fields
                            $item['price_latest'] = $ticker['price']['latest'] ?? null;
                            $item['price_previous_close'] = $ticker['price']['previous_close'] ?? null;
                        }
                    }

                    // Handle cash type - set ticker_symbol to CASHX
                    if (($item['type'] ?? null) === 'cash') {
                        $item['ticker_symbol'] = 'CASHX';
                        $item['ticker_name'] = $item['ticker_name'] ?? 'CASHX';
                        $item['ticker_tag'] = 'cash';
                    }

                    if (($item['type'] ?? null) === 'ux-wealth-strategy') {
                        $item['ticker_symbol'] = $item['name'] ?? null;
                    }

                    return $item;
                })
                ->toArray();

            return $allocation;
        })->toArray();
    }

    /**
     * Extract unique MTE strategy IDs from allocations
     *
     * @param array $allocations
     * @return \Illuminate\Support\Collection
     */
    private function extractUniqueMteStrategyIds(array $allocations)
    {
        return collect($allocations)
            ->pluck('allocations')
            ->flatten(1)
            ->where('type', 'mte-strategy')
            ->pluck('id')
            ->unique()
            ->filter();
    }

    /**
     * Get signal account allocations for MTE strategies
     *
     * @param \Illuminate\Support\Collection $mteStrategyIds
     * @return array
     */
    private function getSignalAccountAllocations($mteStrategyIds): array
    {
        if ($mteStrategyIds->isEmpty()) {
            return [];
        }

        $playerIds = $mteStrategyIds->map(fn($id) => ['player_id' => $id])->toArray();

        return $this->processMirrorTradingPlayers($playerIds, PartnerCode::SIGNAL_ACCOUNT->value);
    }

    /**
     * Expand MTE strategy allocations with signal account data
     *
     * @param array $allocations
     * @param array $signalAccountAllocations
     * @return array
     */
    private function expandMteStrategyAllocations(array $allocations, array $signalAccountAllocations): array
    {
        return collect($allocations)->map(function ($allocation) use ($signalAccountAllocations) {
            return [
                'player_name' => $allocation['player_name'] ?? null,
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
        })->toArray();
    }

    /**
     * Expand individual allocations (handles cash, ticker, ux-wealth-strategy, mte-strategy)
     *
     * @param array $rawAllocation
     * @param array $signalAccountAllocations
     * @return array
     */
    private function expandAllocations(array $rawAllocation, array $signalAccountAllocations): array
    {
        return collect($rawAllocation['allocations'] ?? [])
            ->flatMap(function ($allocation) use ($signalAccountAllocations) {
                // Handle cash allocation
                if (($allocation['type'] ?? null) === 'cash') {
                    return [
                        [
                            'id' => 'CASHX',
                            'type' => 'cash',
                            'allocation' => $allocation['allocation'] ?? 0,
                            'name' => 'CASHX',
                            'ticker_allocation' => 1,
                            'ticker_tag' => 'cash',
                            'ticker_symbol' => 'CASHX',
                            'ticker_type' => 'cash',
                            'ticker_name' => 'CASHX',
                            'scaling_factor' => 1,
                            'scaled_allocation' => $allocation['allocation'] ?? 0,
                        ]
                    ];
                }

                // Handle ticker allocation
                if (($allocation['type'] ?? null) === 'ticker') {
                    return [
                        [
                            'id' => $allocation['id'] ?? null,
                            'name' => $allocation['ticker_name'] ?? $allocation['name'] ?? null,
                            'type' => 'ticker',
                            'allocation' => $allocation['allocation'] ?? 0,
                            'ticker_name' => $allocation['ticker_name'] ?? $allocation['name'] ?? null,
                            'ticker_allocation' => 1,
                            'ticker_symbol' => $allocation['ticker_symbol'] ?? $allocation['id'] ?? null,
                            'ticker_type' => 'ticker',
                            'ticker_tag' => $allocation['tag'] ?? 'undefined',
                            'scaling_factor' => 1,
                            'scaled_allocation' => $allocation['allocation'] ?? 0,
                            'price_latest' => $allocation['price_latest'] ?? null,
                            'price_previous_close' => $allocation['price_previous_close'] ?? null,
                        ]
                    ];
                }

                // Handle ux-wealth-strategy allocation
                if (($allocation['type'] ?? null) === 'ux-wealth-strategy') {
                    return [
                        [
                            'id' => $allocation['id'] ?? null,
                            'name' => $allocation['name'] ?? null,
                            'type' => 'ux-wealth-strategy',
                            'allocation' => $allocation['allocation'] ?? 0,
                            'ticker_name' => $allocation['name'] ?? null,
                            'ticker_allocation' => $allocation['allocation'] ?? 0,
                            'ticker_symbol' => $allocation['name'] ?? null,
                            'ticker_type' => 'ux-wealth-strategy',
                            'ticker_tag' => 'ux-wealth-strategy',
                            'scaling_factor' => $allocation['allocation'] ?? 0,
                            'scaled_allocation' => $allocation['allocation'] ?? 0,
                        ]
                    ];
                }

                // Handle MTE strategy allocation (expand into underlying tickers)
                if (($allocation['type'] ?? null) === 'mte-strategy') {
                    return $this->expandMteStrategy($allocation, $signalAccountAllocations);
                }

                // Return as-is for unknown types
                return [$allocation];
            })
            ->toArray();
    }

    /**
     * Expand a single MTE strategy into its underlying ticker allocations
     *
     * @param array $mteAllocation
     * @param array $signalAccountAllocations
     * @return array
     */
    private function expandMteStrategy(array $mteAllocation, array $signalAccountAllocations): array
    {
        $strategyId = $mteAllocation['id'] ?? null;
        $strategyAllocations = $signalAccountAllocations[$strategyId] ?? [];

        return collect($strategyAllocations)->map(function ($tickerAllocation) use ($mteAllocation) {
            $baseAllocation = $mteAllocation['allocation'] ?? 0;

            // Handle ticker within MTE strategy
            if (($tickerAllocation['type'] ?? null) === 'ticker') {
                return [
                    'id' => $mteAllocation['id'] ?? null,
                    'symbol' => $tickerAllocation['id'] ?? null,
                    'name' => $mteAllocation['name'] ?? null,
                    'type' => 'mte-strategy',
                    'allocation' => $baseAllocation,
                    'ticker_name' => $tickerAllocation['ticker_name'] ?? null,
                    'ticker_type' => 'ticker',
                    'ticker_allocation' => $tickerAllocation['allocation'] ?? 0,
                    'ticker_symbol' => $tickerAllocation['id'] ?? null,
                    'ticker_tag' => $tickerAllocation['tag'] ?? 'undefined',
                    'scaling_factor' => $baseAllocation,
                    'scaled_allocation' => ($tickerAllocation['allocation'] ?? 0) * $baseAllocation,
                    'price_latest' => $tickerAllocation['price_latest'] ?? null,
                    'price_previous_close' => $tickerAllocation['price_previous_close'] ?? null,
                ];
            }

            // Handle cash within MTE strategy
            if (($tickerAllocation['type'] ?? null) === 'cash') {
                return [
                    'id' => $mteAllocation['id'] ?? null,
                    'symbol' => 'cash',
                    'name' => $mteAllocation['name'] ?? null,
                    'type' => 'mte-strategy',
                    'allocation' => $baseAllocation,
                    'ticker_name' => 'CASHX',
                    'ticker_type' => 'cash',
                    'ticker_allocation' => $tickerAllocation['allocation'] ?? 0,
                    'ticker_tag' => 'cash',
                    'ticker_symbol' => 'CASHX',
                    'scaling_factor' => $baseAllocation,
                    'scaled_allocation' => ($tickerAllocation['allocation'] ?? 0) * $baseAllocation,
                ];
            }

            return $tickerAllocation;
        })->toArray();
    }

    /**
     * Process MirrorTrading players (portfolios/signal accounts)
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
}
