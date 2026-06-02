<?php

namespace App\MyStockDna\Strategy;

use Exception;
use App\Enums\EngineVersionCode;

class StrategyConfiguration
{
    public $configuration = [];
    public $players = [];
    public $assets = [];
    public $exchange = [];

    public $validParameterKeys;

    public $validPlayerKeys = [
        'id',
        'name',
        'type',
        'min',
        'max',
    ];

    public function __construct($configurations, $engine)
    {
        if ($engine === EngineVersionCode::VERSION_4->value) {
            $this->validParameterKeys = [
                'asset_diversification_control',
                'asset_volatility_control',
                'chaos_monkey_percentage',
                'hmm_map',
                'how_often_to_optimize',
                'leverage',
                'lifetime_risk_control',
                'lookback_period',
                'max_number_of_players',
                'optimization_type',
                'portfolio_volatility_control',
                'resample_frequency',
                'risk_control_periods',
                'risk_control_setting',
                'risk_map',
                'seasonality_risk_control',
                'sharpe_threshold',
                'start_date',
                'target_volatility',
                'trend_risk_control',
                'trend_risk_mechanism'
            ];
        }
        if ($engine === EngineVersionCode::VERSION_5->value) {
            $this->validParameterKeys = [
                'risk_levels',
                'start_date',
                'optimization_type',
                'benchmark',
                'sampling_frequency',
                'rebalancing_frequency',
                'leverage',
                'max_number_of_players',
                'target_player_volatility',
                'target_portfolio_volatility',
                'lookback_periods',
                'volatility_control_setting',
                'seasonality_risk_control',
                'trend_risk_control_setting',
                'risk_control_periods',
                'lifetime_risk_control',
                'return_risk_trade_off',
                'seasonal_pattern',
                'risk_pattern_map',
                'risk_free_rate',
                'leverage_cost',
                'slippage',
                'chaos_type',
                'chaos_monkey_percentage',
                'risk_level_for_optimization',
            ];
        }
        $this->validate($configurations);
        $this->validatePlayers($configurations['players']);
        $this->validatePlayers($configurations['assets'], true);

        $this->configuration = $configurations['configuration'];
        $this->players = $configurations['players'];
        $this->assets = $configurations['assets'];
        $this->exchange = $configurations['exchange'];
    }

    public function validate($configurations)
    {
        if (!array_key_exists("configuration", $configurations)) {
            throw new Exception("configuration key not specified in strategy configuration.");
        }

        if (!array_key_exists("assets", $configurations)) {
            throw new Exception("assets key not specified in strategy configuration.");
        }

        if (!array_key_exists("players", $configurations)) {
            throw new Exception("players key not specified in strategy configuration.");
        }

        collect($this->validParameterKeys)->each(function ($key) use ($configurations) {
            if (!array_key_exists($key, $configurations["configuration"])) {
                throw new Exception("{$key} not found in configuration");
            }
        });
    }

    public function validatePlayers($players, $isAsset = false)
    {

        collect($players)->each(function ($player) use ($isAsset) {
            $notFoundKeys = collect($this->validPlayerKeys)->diff(array_keys($player));

            if (count($notFoundKeys) > 0) {
                throw new Exception("One of the player did not specify following keys: " . $notFoundKeys->join(", "));
            }
        });

    }

    public function get(): array
    {
        return [
            'configuration' => $this->configuration,
            'players' => $this->players,
            'assets' => $this->assets,
            'exchange' => $this->exchange,
            'environment' => config('my-stock-dna.optimize.environment')
        ];
    }
}
