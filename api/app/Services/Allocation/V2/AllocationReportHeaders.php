<?php

namespace App\Services\Allocation\V2;

/**
 * Predefined header configurations for different allocation report types
 * Controllers can use these presets or define custom headers
 */
class AllocationReportHeaders
{
    /**
     * Get headers for a specific report type
     *
     * @param string $reportType 'standard', 'tier-zero', 'tier-one', 'tier-two', 'ticker'
     * @param bool $debug Include debug fields (configuration, engine info)
     * @return array
     */
    public static function get(string $reportType, bool $debug = true): array
    {
        return match ($reportType) {
            'tier-zero-complete' => self::tierZeroComplete($debug),
            'tier-one-complete', 'complete' => self::tierOneComplete($debug),
            'tier-zero', 'level-0' => self::tierZero(),
            'tier-one', 'level-1' => self::tierOne(),
            'tier-two', 'level-2' => self::tierTwo(),
            default => throw new \InvalidArgumentException("Unknown report type: {$reportType}")
        };
    }

    /**
     * Standard allocation report headers (all fields)
     * This matches the old AllocationService::formatAllocations() output
     *
     * @param bool $debug
     * @return array
     */
    public static function tierZeroComplete(bool $debug = true): array
    {
        return self::getBaseHeaders($debug);
    }

    /**
     * Standard allocation report headers (all fields)
     * This matches the old AllocationService::formatAllocations() output
     *
     * @param bool $debug
     * @return array
     */
    public static function tierOneComplete(bool $debug = true): array
    {
        return array_merge(
            self::getBaseHeaders($debug),
            self::getTickerHeaders()
        );
    }

    /**
     * Get base allocation headers
     *
     * @param bool $debug
     * @return array
     */
    private static function getBaseHeaders(bool $debug = true): array
    {
        $headers = [
            ['code' => 'player_type', 'label' => 'player_type'],
            ['code' => 'player_name', 'label' => 'player_name'],
            ['code' => 'player_id', 'label' => 'player_id'],
            ['code' => 'allocation_id', 'label' => 'id'],
            ['code' => 'allocation_type', 'label' => 'type'],
            ['code' => 'allocation_name', 'label' => 'name'],
            ['code' => 'ticker_symbol', 'label' => 'ticker_symbol'],
            ['code' => 'allocation', 'label' => 'allocation'],
        ];

        if ($debug) {
            $headers = array_merge($headers, [
                ['code' => 'configuration', 'label' => 'configuration'],
                ['code' => 'darwin_portfolio_engine', 'label' => 'darwin_portfolio_engine'],
                ['code' => 'darwin_portfolio_version', 'label' => 'darwin_portfolio_version'],
            ]);
        }

        return $headers;
    }

    /**
     * Get ticker-specific headers
     *
     * @return array
     */
    private static function getTickerHeaders(): array
    {
        return [
            ['code' => 'ticker_name', 'label' => 'ticker_name'],
            ['code' => 'ticker_allocation', 'label' => 'ticker_allocation'],
            ['code' => 'ticker_type', 'label' => 'ticker_type'],
            ['code' => 'ticker_tag', 'label' => 'ticker_tag'],
            ['code' => 'scaled_allocation', 'label' => 'scaled_allocation'],
        ];
    }

    private static function baseTier(): array
    {
        return [
            ['code' => 'player_id', 'label' => 'player_id'],
            ['code' => 'player_name', 'label' => 'player_name'],
            ['code' => 'allocation_name', 'label' => 'name'],
            ['code' => 'ticker_symbol', 'label' => 'ticker_symbol'],
            ['code' => 'scaled_allocation', 'label' => 'sum_of_scaled_allocation'],
        ];
    }

    /**
     * Tier Zero (L0) report headers - Player level allocations
     * Shows: player info and allocation name
     *
     * @return array
     */
    public static function tierZero(): array
    {
        return self::baseTier();
    }

    /**
     * Tier One (L1) report headers - Ticker level allocations
     * Shows: player info and ticker symbols
     *
     * @return array
     */
    public static function tierOne(): array
    {
        return self::baseTier();
    }

    /**
     * Tier Two (L2) report headers - Aggregated ticker allocations
     * Shows: player info and aggregated ticker symbols
     * Same as Tier One but data should be pre-aggregated
     *
     * @return array
     */
    public static function tierTwo(): array
    {
        return self::baseTier();
    }

    /**
     * Create custom headers from array
     * Useful when controller needs to modify or extend existing headers
     *
     * @param array $fields Simple array of field codes
     * @return array Formatted header array
     *
     * Example: custom(['player_name', 'ticker_symbol', 'allocation'])
     * Returns: [
     *   ['code' => 'player_name', 'label' => 'player_name'],
     *   ['code' => 'ticker_symbol', 'label' => 'ticker_symbol'],
     *   ['code' => 'allocation', 'label' => 'allocation']
     * ]
     */
    public static function custom(array $fields): array
    {
        return collect($fields)->map(function ($field) {
            if (is_array($field)) {
                // Already in correct format
                return $field;
            }
            // Convert simple string to header format
            return ['code' => $field, 'label' => $field];
        })->toArray();
    }

    /**
     * Merge multiple header sets
     * Useful when combining different header presets
     *
     * @param array ...$headerSets
     * @return array
     */
    public static function merge(array ...$headerSets): array
    {
        return array_merge(...$headerSets);
    }

    /**
     * Rename header labels
     * Useful when controller wants to customize labels
     *
     * @param array $headers
     * @param array $renames ['old_label' => 'new_label']
     * @return array
     *
     * Example: rename($headers, ['sum_of_scaled_allocation' => 'Allocation %'])
     */
    public static function rename(array $headers, array $renames): array
    {
        return collect($headers)->map(function ($header) use ($renames) {
            if (isset($renames[$header['label']])) {
                $header['label'] = $renames[$header['label']];
            }
            return $header;
        })->toArray();
    }
}
