<?php

namespace App\Services\Optimize;

use Exception;
use Carbon\Carbon;
use RuntimeException;
use App\Enums\PartnerCode;
use Illuminate\Support\Str;
use InvalidArgumentException;
use App\Enums\EngineVersionCode;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Client\PendingRequest;
use App\Models\Optimization\OptimizationLog;
use Symfony\Component\HttpFoundation\Response;
use App\MyStockDna\Strategy\StrategyConfiguration;

class OptimizeEntityService
{
    protected PendingRequest $http;

    protected const VERSION_4_CONFIG_PARAMS = [
        'resample_frequency',
        'max_number_of_players',
        'asset_diversification_control',
        'lifetime_risk_control',
        'trend_risk_control',
        'lookback_period',
        'risk_control_periods',
        'target_volatility',
        'sharpe_threshold',
        'leverage',
        'optimization_type',
        'start_date',
        'chaos_monkey_percentage',
        'how_often_to_optimize',
        'seasonality_risk_control',
        'trend_risk_mechanism',
        'risk_map',
        'hmm_map',
        'asset_volatility_control',
        'portfolio_volatility_control',
        'risk_control_setting'
    ];

    protected const VERSION_5_CONFIG_PARAMS = [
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
        'risk_level_for_optimization'
    ];

    public $engine;
    public $darwinPortfolioGroup = null;
    public $darwinPortfolioVersion = null;
    public $darwinUrl = null;
    public $players = null;
    public $strategy = null;
    public $failedToOptimizePlayers = [];

    public function __construct()
    {
        $this->http = Http::timeout(30)
            ->baseUrl(config('mirror-trading.base_url'));
    }

    public function get(array $payload)
    {
        try {
            $darwinPortfolioId = $payload['id'] ?? null;
            $type = $payload['type'] ?? null;
            $shareLink = $payload['share_link'] ?? null;
            $secret = $payload['secret'] ?? null;
            $darwinPortfolioConfigurations = null;
            $darwinPortfolioParameter = null;

            if ($darwinPortfolioId) {
                $darwinPortfolioParameter = $this->getDarwinPortfolioViaId($darwinPortfolioId, $type, $secret);
                $this->engine = $this->setEngine($darwinPortfolioParameter, $shareLink);
                $darwinPortfolioConfigurations = $this->buildConfigurationsFromPortfolio($darwinPortfolioParameter);
            } elseif ($shareLink) {
                $this->engine = $this->setEngine($darwinPortfolioParameter, $shareLink);
                $darwinPortfolioConfigurations = $this->parseUrl($shareLink);
                $this->setAdditionalOptimizeResponse(null, null, $darwinPortfolioConfigurations);
            }

            if ($darwinPortfolioConfigurations) {
                return $this->optimize($darwinPortfolioConfigurations);
            }
        } catch (Exception $e) {
            $this->failedToOptimizePlayers = ['id' => $darwinPortfolioId, 'type' => $type, 'name' => $this->darwinPortfolioGroup['name'] ?? null, 'status' => $e->getMessage()];
            info("An error got for optimization. {$e->getMessage()}");
            throw $e;
        }
    }

    public function setEngine($darwinPortfolioParameter, $shareLink)
    {
        if ($darwinPortfolioParameter) {
            return $darwinPortfolioParameter['engine']['version'];
        }

        $queryParams = $this->getUrlParams($shareLink);

        if (array_key_exists("risk_levels", $queryParams)) {
            return EngineVersionCode::VERSION_5->value;
        }
        return EngineVersionCode::VERSION_4->value;
    }

    public function buildConfigurationsFromPortfolio($darwinPortfolioParameter)
    {
        try {
            $assets = $this->getAssetsAndPlayers($darwinPortfolioParameter, 'assets');
            $players = $this->getAssetsAndPlayers($darwinPortfolioParameter, 'players');

            return [
                'configuration' => $darwinPortfolioParameter['configuration'],
                'assets' => $assets,
                'players' => $players,
                'exchange' => 'usa'
            ];
        } catch (Exception $e) {
            info("Configuration build failed. {$e->getMessage()}");
        }
    }

    public function getPlayerFields($ids, $type)
    {
        $response = $this->http->post("/players-fields", [
            "ids" => $ids,
            "type" => $type
        ]);
        if (!$response->ok()) {
            return response()->json(['message' => 'Failed to fetch darwin portfolio players fields'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
        return $response->json();
    }

    public function getUrlParams($url)
    {
        $parsedUrl = parse_url($url);
        $queryString = $parsedUrl['query'] ?? '';
        parse_str($queryString, $queryParams);
        return $queryParams;
    }

    public function parseUrl($url)
    {
        $queryParams = $this->getUrlParams($url);

        $result = [
            'configuration' => [],
            'players' => [],
            'assets' => [],
            'exchange' => 'usa'
        ];

        $predefinedConfigurationKeys = self::VERSION_4_CONFIG_PARAMS;

        if ($this->engine === EngineVersionCode::VERSION_5->value) {
            $predefinedConfigurationKeys = self::VERSION_5_CONFIG_PARAMS;
        }

        $result['configuration'] = collect($predefinedConfigurationKeys)
            ->mapWithKeys(function ($param) use ($queryParams) {
                if (!isset($queryParams[$param])) {
                    return [$param => null];
                }

                $value = $queryParams[$param];
                if ($param === 'risk_levels') {
                    $value = explode(',', $queryParams[$param]);
                }

                return [$param => $this->castValue($value)];
            })->all();

        if (!empty($queryParams['players'])) {
            $result = $this->processPlayers($queryParams['players'], $result);
        }

        if (!empty($queryParams['assets'])) {
            $result['assets'] = $this->processAssets($queryParams['assets']);
        }

        return $result;
    }

    public function processPlayers(string $playersParam, array $result): array
    {
        $mteStrategyPlayerIds = [];
        $uxWealthStrategyPlayerIds = [];

        $result['players'] = collect(explode('|', $playersParam))
            ->map(function ($player) use (&$uxWealthStrategyPlayerIds, &$mteStrategyPlayerIds) {
                $parts = explode(',', $player);

                if (count($parts) < 3) {
                    return null;
                }

                $playerType = $parts[3];

                if ($playerType === 'ux-wealth-strategy') {
                    $uxWealthStrategyPlayerIds[] = $parts[0];
                } elseif ($playerType === 'mte-strategy') {
                    $mteStrategyPlayerIds[] = $parts[0];
                }

                return [
                    'id' => $parts[0],
                    'name' => $parts[0],
                    'min' => (float) $parts[1],
                    'max' => (float) $parts[2],
                    'type' => $playerType
                ];
            })
            ->filter()
            ->values()
            ->all();

        $result = $this->enrichPlayerNames($result, $mteStrategyPlayerIds, 'mte-strategy');
        $result = $this->enrichPlayerNames($result, $uxWealthStrategyPlayerIds, 'ux-wealth-strategy');

        return $result;
    }

    public function enrichPlayerNames(array $result, array $playerIds, string $type): array
    {
        if (empty($playerIds)) {
            return $result;
        }

        $playersWithNames = collect($this->getPlayerFields($playerIds, $type))->keyBy('id');

        if ($playersWithNames->isEmpty()) {
            return $result;
        }

        $result['players'] = collect($result['players'])
            ->map(function ($player) use ($playersWithNames) {
                if ($playersWithNames->has($player['id'])) {
                    $player['name'] = $playersWithNames[$player['id']]['name'];
                }
                return $player;
            })
            ->toArray();

        return $result;
    }

    public function processAssets(string $assetsParam): array
    {
        return collect(explode('|', $assetsParam))
            ->map(function ($asset) {
                $parts = explode(',', $asset);

                if (count($parts) < 3) {
                    return null;
                }

                return [
                    'id' => $parts[0],
                    'name' => $parts[0],
                    'min' => (float) $parts[1],
                    'max' => (float) $parts[2],
                    'type' => $parts[3]
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    public function castValue($value)
    {
        if ($value === '') {
            return null;
        }

        if ($value === 'true') {
            return true;
        } elseif ($value === 'false') {
            return false;
        }

        if (is_numeric($value)) {
            return strpos($value, '.') !== false ? (float) $value : (int) $value;
        }

        return $value;
    }

    public function setAdditionalOptimizeResponse($type = null, $idResponse = null, $shareLinkResponse = null)
    {
        if ($idResponse) {
            $response = $idResponse->json('data');
            $engineVersion = $this->setEngine($response, null);
            $this->darwinPortfolioGroup = $type === PartnerCode::DARWIN_PORTFOLIO_GROUP->value ? [
                'id' => $response['id'],
                'name' => $response['name'],
            ] : [
                'id' => $response['group']['id'],
                'name' => $response['group']['name'],
            ];
            $this->darwinPortfolioVersion = $type === PartnerCode::DARWIN_PORTFOLIO->value ? [
                'id' => $response['id'],
                'label' => $response['label'],
                'version' => $response['version'],
            ] : [
                'id' => $response['live_darwin_portfolio']['id'],
                'label' => $response['live_darwin_portfolio']['label'],
                'version' => $response['live_darwin_portfolio']['version'],
            ];
            $this->players = $type === PartnerCode::DARWIN_PORTFOLIO_GROUP->value ? $response['live_darwin_portfolio']['players'] : $response['players'];
            $this->strategy = null;

            if ($type === PartnerCode::DARWIN_PORTFOLIO_GROUP->value && $response['account']) {
                $this->strategy = [
                    'id' => $response['account']['id'],
                    'name' => $response['account']['name'],
                    'type' => $response['type']
                ];
            }

            if ($type === PartnerCode::DARWIN_PORTFOLIO->value && $response['group']['account']) {
                $this->strategy = [
                    'id' => $response['group']['account']['id'],
                    'name' => $response['group']['account']['name'],
                    'type' => $response['group']['type'],
                ];
            }

            if ($engineVersion === EngineVersionCode::VERSION_4->value) {
                $this->darwinUrl = "https://mystockdna.com/darwin-4?id={$this->darwinPortfolioVersion['id']}";
            }
            if ($engineVersion === EngineVersionCode::VERSION_5->value) {
                $this->darwinUrl = "https://mystockdna.com/darwin-5?id={$this->darwinPortfolioVersion['id']}";
            }
        }

        if ($shareLinkResponse) {
            $this->players = $shareLinkResponse['players'] + $shareLinkResponse['assets'];
        }
    }

    public function getDarwinPortfolioViaId($id, $type, $secret)
    {
        try {
            $types = [
                PartnerCode::DARWIN_PORTFOLIO->value => "/darwin-portfolios/{$id}?secret={$secret}",
                PartnerCode::DARWIN_PORTFOLIO_GROUP->value => "/darwin-portfolio-groups/{$id}?secret={$secret}"
            ];

            if (!isset($types[$type])) {
                throw new InvalidArgumentException("Type '{$type}' is not valid value.");
            }

            $response = $this->http->get($types[$type]);

            if (200 !== $response->status()) {
                throw new RuntimeException('Issue with mirror-trading api.');
            }

            if ($type === PartnerCode::DARWIN_PORTFOLIO_GROUP->value) {
                $darwinPortfolio = $response->json('data')['live_darwin_portfolio'] ?? null;
                if (!$darwinPortfolio) {
                    throw new RuntimeException('darwin portfolio is not live');
                }
            }
            $this->setAdditionalOptimizeResponse($type, $response, null);

            if ($type === PartnerCode::DARWIN_PORTFOLIO_GROUP->value) {
                return $response->json('data')['live_darwin_portfolio'];
            }

            return $response->json('data');

        } catch (Exception $e) {
            $this->failedToOptimizePlayers = [
                'id' => $id,
                'type' => $type,
                'name' => $this->darwinPortfolioGroup['name'] ?? null,
                'status' => $e->getMessage(),
            ];

            info("Failed to get darwin portfolio. {$e->getMessage()}");
            throw $e;
        }
    }

    public function getAssetsAndPlayers($darwinPortfolio, $entity)
    {
        $value = $entity === 'assets' ? 1 : 0;
        return collect($darwinPortfolio['players'])
            ->filter(function ($player) use ($value) {
                return $player['is_diversified_asset'] == $value;
            })
            ->map(function ($player) {
                if ($player['type'] === 'ticker') {
                    return [
                        'id' => $player['symbol'],
                        'name' => $player['name'],
                        'type' => $player['type'],
                        'min' => $player['min'],
                        'max' => $player['max'],
                    ];
                }

                return [
                    'id' => $player['player_id'],
                    'name' => $player['name'],
                    'type' => $player['type'],
                    'min' => $player['min'],
                    'max' => $player['max'],
                ];
            })
            ->values()
            ->all();
    }

    public function setCacheKey($optimizeData)
    {
        $randomString = Str::random(16);
        $currentDateTime = Carbon::now()->format('Y-m-d-H-i-s');
        $cacheKey = "optimize-{$this->engine}-{$currentDateTime}-{$randomString}";
        Cache::put($cacheKey, $optimizeData, 24 * 60 * 60 * 32 * 4);
        return $cacheKey;
    }

    public function optimize($configurations)
    {
        $configuration = new StrategyConfiguration($configurations, $this->engine);

        $darwinPortfolioConfiguration = $configuration->get();

        $executedAt = Carbon::now();

        $optimization = OptimizationLog::create([
            'user_id' => Auth::id() ?? null,
            'configuration' => $darwinPortfolioConfiguration,
            'executed_at' => $executedAt,
            'is_successful' => false,
        ]);

        try {
            $response = (new StrategyOptimizeService($this->engine))
                ->optimize($configuration);

            $optimizeData = $this->formatDarwinOptimizeResponse($response, $darwinPortfolioConfiguration);
            $cacheKey = $this->setCacheKey($optimizeData);

            $optimization->update([
                'is_successful' => true,
            ]);

            $optimizeData['optimization_id'] = $cacheKey;
            $optimizeData['darwin_portfolio'] = $this->darwinPortfolioVersion;

            return $optimizeData;

        } catch (Exception $e) {
            throw new RuntimeException($e->getMessage(), $e->getCode() ?? 500);
        } finally {
            $completedAt = Carbon::now();
            $optimization->update([
                'completed_at' => $completedAt,
                'run_time' => $executedAt->diffInSeconds($completedAt),
            ]);
        }
    }

    public function formatDarwinOptimizeResponse($response, $darwinPortfolioConfiguration)
    {
        if ($this->engine === EngineVersionCode::VERSION_4->value) {
            return [
                'monthly_returns' => $response['monthly_returns'],
                'portfolio_metrics' => $response['portfolio_metrics'],
                'execution_date' => $response['execution_date'],
                'allocation_date' => $response['allocation_date'],
                'monthly_close_price_url' => $response['monthly_close_price_url'],
                'weights_url' => $response['weights_url'],
                'performances_url' => $response['performances_url'],
                'returns_url' => $response['returns_url'],
                'current_allocation' => $response['current_allocation'],
                'darwin_state' => [
                    'players' => $darwinPortfolioConfiguration["players"],
                    'assets' => $darwinPortfolioConfiguration["assets"],
                    'configuration' => $darwinPortfolioConfiguration["configuration"],
                ],
                'engine' => $this->engine,
            ];
        }

        if ($this->engine === EngineVersionCode::VERSION_5->value) {
            return [
                'result_url' => $response['result_url'],
                'warnings' => $response['warnings'],
                "portfolio_metrics" => $response['portfolio_metrics'],
                "execution_date" => $response['execution_date'],
                "current_allocation" => $response['current_allocation'],
                "allocation_date" => $response['allocation_date'],
                'darwin_state' => [
                    'players' => $darwinPortfolioConfiguration["players"],
                    'configuration' => $darwinPortfolioConfiguration["configuration"],
                ],
                'engine' => $this->engine,
            ];
        }
    }
}
