<?php

namespace App\Services\Allocation\V2;

use App\Enums\PartnerCode;
use App\Services\MirrorTrading\MirrorTrading;

/**
 * Shared helper for processing MirrorTrading API calls
 * Used by both AllocationFetcher and AllocationEnricher
 */
class MirrorTradingHelper
{
    /**
     * Process MirrorTrading API call for portfolios/signal accounts
     * Supports optional configuration (amount, cash_percentage) from players
     *
     * @param array $players [['player_id' => 'id', 'player_type' => 'type', 'configuration' => [...]]]
     * @param string $playerType 'portfolio' or 'signal-account'
     * @return array Keyed by player_id with allocation data
     */
    public static function processMirrorTradingPlayers(array $players, string $playerType): array
    {
        $playerConfig = [
            PartnerCode::PORTFOLIO->value => ['path' => 'portfolios', 'id' => 'portfolio_id'],
            PartnerCode::SIGNAL_ACCOUNT->value => ['path' => 'signal-accounts', 'id' => 'signal_account_id'],
        ];

        if (!isset($playerConfig[$playerType])) {
            logger()->warning("Unsupported player type for MirrorTrading: {$playerType}");
            return [];
        }

        $playerIds = collect($players)->pluck('player_id')->filter();
        if ($playerIds->isEmpty()) {
            return [];
        }

        // Extract configuration from first player (all players in group have same config)
        $firstPlayer = $players[0] ?? [];
        $configuration = $firstPlayer['configuration'] ?? null;

        $payload = [
            'generate_complete_report' => true,
            'hide_zero_allocation' => false,
            'secret' => config('my-stock-dna.platform_secret'),
            'ids' => $playerIds->toArray(),
            'format' => 'json',
        ];

        // Add configuration if present
        if ($configuration) {
            $payload['amount'] = $configuration['amount'] ?? null;
            $payload['cash_percentage'] = $configuration['cash_percentage'] ?? null;
        }

        $mirrorTrading = new MirrorTrading();
        $response = $mirrorTrading->post(
            "/reports/{$playerConfig[$playerType]['path']}/generate-current-allocation-report",
            $payload,
            ["is_raw_response" => false]
        );

        if (!$response || !isset($response['data'])) {
            logger()->warning("Empty response from MirrorTrading API for type: {$playerType}");
            return [];
        }

        return collect($response['data'])
            ->filter(fn($allocation) => ($allocation['reported_allocation'] ?? 0) != 0)
            ->map(function ($allocation) use ($playerConfig, $playerType) {
                return [
                    'player_id' => $allocation[$playerConfig[$playerType]['id']],
                    'allocation_data' => [
                        'id' => $allocation['symbol'],
                        'name' => $allocation['symbol'],
                        'allocation' => (float) number_format($allocation['reported_allocation'] / 100, 8),
                        'type' => $allocation['symbol'] === 'CASH-1' ? 'cash' : 'ticker',
                        'tag' => $allocation['tag'] ?? null,
                        'ticker_name' => $allocation['ticker_name'] ?? null,
                    ]
                ];
            })
            ->groupBy('player_id')
            ->map(function ($group) {
                return $group->pluck('allocation_data')->toArray();
            })
            ->toArray();
    }
}
