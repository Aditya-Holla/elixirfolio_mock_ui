<?php

namespace App\Services\Allocation\V2;

class AllocationFormatter
{
    public function __construct(private bool $debug = true, private bool $includePrice = false)
    {
    }

    /**
     * Format allocations to standard flat structure with ALL fields
     * This creates a complete dataset that can be filtered by headers later
     *
     * @param array $allocations
     * @return array
     */
    public function format(array $allocations): array
    {
        return collect($allocations)->flatMap(function ($player) {
            $playerAllocations = $player['allocations'] ?? [];

            return collect($playerAllocations)->map(function ($allocation) use ($player) {
                $formatted = [
                    'player_id' => $player['player_id'],
                    'player_type' => $player['player_type'],
                    'player_name' => $player['player_name'] ?? null,
                    'allocation_id' => $allocation['id'] ?? null,
                    'allocation_name' => $allocation['name'] ?? null,
                    'allocation_type' => $allocation['type'] ?? null,
                    'ticker_symbol' => $allocation['ticker_symbol'] ?? null,
                    'allocation' => $allocation['allocation'] ?? 0,
                ];

                $formatted['ticker_symbol'] = $allocation['ticker_symbol'] ?? $allocation['symbol'] ?? null;
                $formatted['ticker_name'] = $allocation['ticker_name'] ?? null;
                $formatted['ticker_tag'] = $allocation['ticker_tag'] ?? $allocation['tag'] ?? null;
                $formatted['ticker_type'] = $allocation['ticker_type'] ?? null;
                $formatted['ticker_allocation'] = $allocation['ticker_allocation'] ?? null;
                $formatted['scaled_allocation'] = $allocation['scaled_allocation'] ?? $allocation['allocation'] ?? 0;

                if ($this->includePrice) {
                    $formatted['price_latest'] = $allocation['price_latest'] ?? null;
                    $formatted['price_previous_close'] = $allocation['price_previous_close'] ?? null;
                }

                if ($this->debug) {
                    $formatted['configuration'] = $player['configuration'] ?? null;
                    $formatted['darwin_portfolio_engine'] = $player['darwin_portfolio_engine'] ?? null;
                    $formatted['darwin_portfolio_version'] = $player['darwin_portfolio_version'] ?? null;
                }

                return $formatted;
            });
        })->toArray();
    }

    /**
     * Format allocations to ticker pivot format
     * Creates rows with player info and ticker tags as columns
     * This matches the legacy AllocationService::formatTickerAllocations() output
     *
     * Example output:
     * [
     *   'UMAi Portfolios' => 'Portfolio Name',
     *   'player-type' => 'darwin-portfolio-group',
     *   'equity' => 0.25,
     *   'bond' => 0.15,
     *   'cash' => 0.10
     * ]
     *
     * @param array $allocations
     * @return array
     */
    public function formatAsTicker(array $allocations): array
    {
        if (empty($allocations)) {
            return [];
        }

        // Extract all unique ticker tags from allocations
        $allTags = $this->extractUniqueTickerTags($allocations);

        // Build rows with ticker tags as columns
        return collect($allocations)->map(function ($player) use ($allTags) {
            return $this->buildTickerAllocationRow($player, $allTags);
        })->toArray();
    }

    /**
     * Extract unique ticker tags from all allocations
     * Only considers allocations with ticker_type === 'ticker'
     *
     * @param array $allocations
     * @return \Illuminate\Support\Collection
     */
    private function extractUniqueTickerTags(array $allocations): \Illuminate\Support\Collection
    {
        return collect($allocations)
            ->flatMap(function ($player) {
                return collect($player['allocations'] ?? [])
                    ->where('ticker_type', 'ticker')
                    ->pluck('ticker_tag');
            })
            ->unique()
            ->sort()
            ->values();
    }

    /**
     * Build a single row with player info and ticker allocations by tag
     *
     * @param array $player
     * @param \Illuminate\Support\Collection $allTags
     * @return array
     */
    private function buildTickerAllocationRow(array $player, \Illuminate\Support\Collection $allTags): array
    {
        // Group allocations by ticker tag and sum scaled_allocation
        $allocationsByTag = collect($player['allocations'] ?? [])
            ->where('ticker_type', 'ticker')
            ->groupBy('ticker_tag')
            ->map(function ($group) {
                return (float) number_format($group->sum('scaled_allocation'), 8);
            });

        // Build the row starting with player info
        $row = [
            'UMAi Portfolios' => $player['player_name'] ?? 'Unknown',
            'player-type' => $player['player_type'] ?? null,
        ];

        // Add columns for each ticker tag (0 if not present)
        foreach ($allTags as $tag) {
            $row[$tag] = $allocationsByTag->get($tag, 0);
        }

        return $row;
    }

    /**
     * Aggregate formatted allocations by player and ticker
     * Groups by player_id + player_name + ticker_symbol and sums scaled_allocation
     * This is used for tier-two (l2) reports
     *
     * Must be called AFTER format() - operates on flat formatted data
     * Returns ALL fields from the first item in each group, with scaled_allocation summed
     *
     * @param array $formattedAllocations Already formatted flat allocations
     * @return array Aggregated allocations with all fields preserved
     */
    public function aggregate(array $formattedAllocations): array
    {
        return collect($formattedAllocations)
            ->groupBy(function ($item) {
                // Group by combination of player_id, player_name, and ticker_symbol
                return "{$item['player_id']}-{$item['player_name']}-{$item['ticker_symbol']}";
            })
            ->map(function ($group) {
                // Take all fields from the first item
                $aggregated = $group->first();

                // Override scaled_allocation with the sum
                $aggregated['scaled_allocation'] = $group->sum('scaled_allocation');

                // Also sum the allocation field if it exists
                if (isset($aggregated['allocation'])) {
                    $aggregated['allocation'] = $group->sum('allocation');
                }

                return $aggregated;
            })
            ->values()
            ->toArray();
    }
}
