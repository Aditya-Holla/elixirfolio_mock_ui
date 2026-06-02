<?php

namespace App\Services\Group;

use App\Enums\PartnerCode;
use App\Enums\PlayerLevel;
use Illuminate\Support\Facades\Cache;
use App\Services\MirrorTrading\MirrorTrading;
use App\Models\Subscription\PlayerSubscription;
use App\Services\MirrorTrading\MirrorTradingService;
use App\Models\DarwinPortfolio\Group\DarwinPortfolioGroupOptimizationCache;

class GroupEntitiesFieldService
{
    public function formatEntitiesFields($response, $entities)
    {
        return collect($response)->map(function ($data) use ($entities) {
            $entity = $entities[$data['id']];
            return [
                "id" => $entity->id,
                "name" => $data["name"],
                "group_id" => $entity->group_id ?? null,
                "entity_type" => $entity->entity_type,
                "entity_id" => $entity->entity_id,
                'description' => $data["description"] ?? null,
                "metrics" => $data["metrics"] ?? null,
                "optimization_id" => $data["optimization_id"] ?? null,
                "darwin_result" => $data["result"] ?? null,
                "darwin_configuration" => $data["configuration"] ?? null,
                "current_net_liquidation" => $data["current_net_liquidation"] ?? $data["net_liquidation"] ?? null,
                "created_at" => $entity->created_at,
                "updated_at" => $entity->updated_at
            ];
        })->toArray();
    }

    public function getMtePlayersWithFields($entitiesMap, $entityType)
    {
        return (new MirrorTradingService())->getPlayersWithFields($entitiesMap, $entityType, 'entity_id');
    }

    public function getDarwinPortfolioPlayersWithFields($entitiesMap, $entityType)
    {
        $darwinPortfolioGroupOptimizationsCache = DarwinPortfolioGroupOptimizationCache::get();
        $playerWithFields = collect($entitiesMap->pluck('entity_id'))
            ->flatMap(function ($id) use ($darwinPortfolioGroupOptimizationsCache) {
                return PlayerSubscription::where('player_id', $id)
                    ->where('player_type', PartnerCode::DARWIN_PORTFOLIO_GROUP)
                    ->get()
                    ->map(function ($subscription) use ($darwinPortfolioGroupOptimizationsCache) {
                        $darwinPortfolioGroupOptimizationCache = $darwinPortfolioGroupOptimizationsCache->where('darwin_portfolio_group_id', $subscription->player_id)->first();
                        $optimizationId = $darwinPortfolioGroupOptimizationCache->optimization_cache_key ?? $darwinPortfolioGroupOptimizationCache->latest_run_cache_key ?? null;

                        return [
                            'player_id' => $subscription->player_id,
                            'player_type' => $subscription->player_type,
                            'result' => Cache::get($optimizationId),
                            'optimization_id' => $optimizationId,
                            'configuration' => $subscription->configuration['configuration'] ?? null,
                        ];
                    });
            })
            ->filter(fn($subscription) => !empty($subscription))
            ->keyBy('player_id');

        $response = (new MirrorTrading())
            ->post('/players-fields', [
                'type' => $entityType,
                'ids' => $entitiesMap->pluck('entity_id')
            ]); //TODO: Need to add data key and its value at mirror trading.

        return collect($response)->map(function ($darwinPortfolioPlayer) use ($playerWithFields) {

            if (!isset($playerWithFields[$darwinPortfolioPlayer['id']])) {
                return $darwinPortfolioPlayer;
            }

            $darwinPortfolioPlayer['result'] = $playerWithFields[$darwinPortfolioPlayer['id']]['result'];
            $darwinPortfolioPlayer['configuration'] = $playerWithFields[$darwinPortfolioPlayer['id']]['configuration'];
            $darwinPortfolioPlayer['optimization_id'] = $playerWithFields[$darwinPortfolioPlayer['id']]['optimization_id'];

            return $darwinPortfolioPlayer;
        });
    }
}
