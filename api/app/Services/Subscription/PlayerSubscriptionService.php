<?php

namespace App\Services\Subscription;

use App\Enums\PartnerCode;
use App\Models\UserAccessibility\GroupEntity;
use App\Services\MirrorTrading\MirrorTrading;
use App\Models\Subscription\PlayerSubscription;


class PlayerSubscriptionService
{
    public function getConsolidatedGroupEntries($playerSubscribed)
    {
        $userPlayerSubscriptions = $playerSubscribed->user->subscriptions();
        $groupIds = $userPlayerSubscriptions->where('player_type', PartnerCode::GROUP->value)->pluck('player_id');
        return GroupEntity::whereIn('group_id', $groupIds)
            ->get()
            ->unique(fn($item) => "{$item->entity_id} | {$item->entity_type}")
            ->map(fn($item) => [
                'player_type' => $item->entity_type,
                'player_id' => $item->entity_id
            ])
            ->values()
            ->toArray();
    }

    public function getUserCurrentSubscriptions($playerSubscribed)
    {
        return $playerSubscribed->user
            ->subscriptions
            ->map(fn($subscribed) => [
                'player_type' => $subscribed->player_type,
                'player_id' => $subscribed->player_id,
            ])
            ->toArray();
    }

    public function getUserCurrentGroupSubscriptions($playerSubscribed)
    {
        return $playerSubscribed->user
            ->subscriptions()
            ->where('is_manually_subscribed', false)
            ->get()
            ->map(fn($subscribed) => [
                'player_type' => $subscribed->player_type,
                'player_id' => $subscribed->player_id,
            ])
            ->toArray();
    }

    public function subscribeGroupEntries($consolidatedGroupEntries, $currentGroupPlayersSubscriptions, $playerSubscribed, $groupId)
    {
        $subscribePlayers = collect($consolidatedGroupEntries)->filter(function ($entry) use ($currentGroupPlayersSubscriptions) {
            return !collect($currentGroupPlayersSubscriptions)->contains(function ($subscribed) use ($entry) {
                return $subscribed['player_type'] === $entry['player_type'] &&
                    $subscribed['player_id'] === $entry['player_id'];
            });
        })
            ->map(function ($subscribePlayer) use ($groupId) {
                return [
                    'player_id' => $subscribePlayer['player_id'],
                    'player_type' => $subscribePlayer['player_type'],
                    'group_id' => $groupId
                ];
            })
            ->values()
            ->toArray();

        $playerSubscribed->user->subscriptions()->createMany($subscribePlayers);
    }

    public function unsubscribeGroupEntries($consolidatedGroupEntries, $currentGroupPlayersSubscriptions)
    {
        $unsubscribePlayers = collect($currentGroupPlayersSubscriptions)->filter(function ($entry) use ($consolidatedGroupEntries) {
            return !collect($consolidatedGroupEntries)->contains(function ($subscribed) use ($entry) {
                return $subscribed['player_type'] === $entry['player_type'] &&
                    $subscribed['player_id'] === $entry['player_id'];
            });
        })->values()->toArray();

        if ($unsubscribePlayers) {
            PlayerSubscription::where(function ($query) use ($unsubscribePlayers) {
                foreach ($unsubscribePlayers as $player) {
                    $query->orWhere(function ($subQuery) use ($player) {
                        $subQuery->where('player_type', $player['player_type'])
                            ->where('player_id', $player['player_id'])
                            ->where('is_manually_subscribed', false);
                    });
                }
            })->delete();
        }
    }

    public function update($groupId)
    {
        PlayerSubscription::where('player_id', $groupId)
            ->where('player_type', PartnerCode::GROUP->value)
            ->get()
            ->each(function ($playerSubscribed) use ($groupId) {
                $consolidatedGroupEntries = $this->getConsolidatedGroupEntries($playerSubscribed);
                $currentPlayersSubscriptions = $this->getUserCurrentSubscriptions($playerSubscribed);
                $currentGroupPlayersSubscriptions = $this->getUserCurrentGroupSubscriptions($playerSubscribed);
                $this->subscribeGroupEntries($consolidatedGroupEntries, $currentPlayersSubscriptions, $playerSubscribed, $groupId);
                $this->unsubscribeGroupEntries($consolidatedGroupEntries, $currentGroupPlayersSubscriptions);
            });
    }

    public function updateFrequency($players)
    {
        $response = (new MirrorTrading())->post('darwin-portfolio-configurations', ["players" => $players]);
        if ($response) {
            collect($response)->each(function ($player) {
                $frequency = $player['configuration']['how_often_to_optimize'] ?? null;

                if (!$frequency) {
                    $frequency = $player['configuration']['rebalancing_frequency'] ?? null;
                }

                PlayerSubscription::where('player_id', $player['player_id'])
                    ->where('player_type', $player['player_type'])
                    ->update([
                        'frequency' => $frequency
                    ]);
            });
        }
    }
}
