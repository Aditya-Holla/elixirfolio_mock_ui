<?php

namespace App\Services\Subscription;

use App\Enums\PartnerCode;
use App\Models\PlayerAllocation;
use Illuminate\Support\Facades\Cache;
use App\Models\UserAccessibility\Group;
use App\Services\MirrorTrading\MirrorTradingService;
use App\Models\DarwinPortfolio\Group\DarwinPortfolioGroupOptimizationCache;


class PlayerSubscriptionFieldService
{
    public function __construct(protected $subscriptions)
    {
    }

    public function addBasicFieldsToSubscriptions()
    {
        $groupedSubscriptions = $this->subscriptions->groupBy('player_type');

        if (isset($groupedSubscriptions['group'])) {
            $groupIds = collect($groupedSubscriptions['group'])
                ->where('player_type', 'group')
                ->pluck('player_id')
                ->toArray();

            $groups = Group::whereIn('id', $groupIds)->get();
        }

        foreach ($groupedSubscriptions as $playerType => $players) {
            if ($playerType === PartnerCode::GROUP->value) {
                foreach ($players as $player) {
                    $player->name = $groups->where('id', $player->player_id)->first()?->name;
                }
                continue;
            }

            $this->addBasicFieldsInToPlayers($players, $playerType);
        }

        return $this->subscriptions;
    }

    private function addBasicFieldsInToPlayers($players, $playerType)
    {
        $ids = $players->pluck('player_id')->toArray();
        $response = (new MirrorTradingService())->getPlayersFields($playerType, $ids);
        $namesMap = collect($response)->keyBy('id');

        foreach ($players as $player) {
            $player->name = $namesMap[$player->player_id]['name'] ?? null;
            $player->description = $namesMap[$player->player_id]['description'] ?? null;
        }
    }

    public function addAdditionalDarwinPortfolioPlayerFields()
    {
        $darwinPortfolioGroupOptimizationsCache = DarwinPortfolioGroupOptimizationCache::get();
        $groupedSubscriptions = $this->subscriptions->groupBy('player_type');

        foreach ($groupedSubscriptions as $playerType => $players) {
            if ($playerType === PartnerCode::DARWIN_PORTFOLIO_GROUP->value) {
                foreach ($players as $player) {
                    $darwinPortfolioGroupOptimizationCache = $darwinPortfolioGroupOptimizationsCache->where('darwin_portfolio_group_id', $player->player_id)->first();
                    $optimizationId = $darwinPortfolioGroupOptimizationCache->optimization_cache_key ?? $darwinPortfolioGroupOptimizationCache->latest_run_cache_key ?? null;
                    $player->darwin_result = Cache::get($optimizationId);
                    $player->optimization_id = $optimizationId;
                    $player->darwin_configuration = $player->configuration['configuration'] ?? null;
                }
            }
        }

        return $this->subscriptions;
    }

    public function addAdditionalMtePlayersWithFields()
    {
        collect($this->subscriptions)
            ->groupBy(groupBy: 'player_type')
            ->each(function ($subscriptions, $playerType) {
                if ($playerType === PartnerCode::PORTFOLIO->value || $playerType === PartnerCode::SIGNAL_ACCOUNT->value) {
                    $playersWithFields = collect((new MirrorTradingService())->getPlayersWithFields($subscriptions, $playerType, 'player_id'))
                        ->keyBy('id')
                        ->toArray();

                    $subscriptions->map(function ($entity) use ($playersWithFields) {
                        if (isset($playersWithFields[$entity->player_id])) {
                            $mtePlayer = $playersWithFields[$entity->player_id];
                            $entity->name = $mtePlayer['name'];
                            $entity->description = $mtePlayer['description'];
                            $entity->metrics = $mtePlayer['metrics'];
                            $entity->current_net_liquidation = $mtePlayer["current_net_liquidation"] ?? $mtePlayer["net_liquidation"] ?? null;
                        }
                    });
                }
            });

    }

    public function addAllocationsToSubscriptions()
    {
        $this->subscriptions->each(function ($subscription) {
            $subscription->allocations = PlayerAllocation::where('player_id', $subscription->player_id)
                ->where('player_type', $subscription->player_type)
                ->first()
                    ?->allocation;
        });

        return $this->subscriptions;
    }
}
