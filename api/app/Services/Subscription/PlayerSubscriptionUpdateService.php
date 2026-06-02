<?php

namespace App\Services\Subscription;

use Exception;
use App\Models\User;
use App\Enums\PartnerCode;
use Illuminate\Support\Facades\DB;
use App\Models\UserAccessibility\GroupEntity;
use Symfony\Component\HttpFoundation\Response;

class PlayerSubscriptionUpdateService
{
    public function updatePlayerSubscriptions(User $user, array $subscriptions, ?array $configuration = null)
    {
        try {
            DB::beginTransaction();

            $incomingPlayersSubscription = $this->regenerateIncomingPlayersWithExtraFields($subscriptions, $configuration);
            $groupPlayersSubscription = $this->regenerateIncomingGroupPlayersWithExtraFields($incomingPlayersSubscription, $configuration);
            $incomingSubscriptionsWithGroupSubscriptions = $this->contactIncomingAndGroupPlayersSubscription($incomingPlayersSubscription, $groupPlayersSubscription);
            $existingSubscriptions = $this->getExistingUserSubscriptionPlayers($user);
            $this->updateAndCreateUserSubscriptionPlayers($user, $incomingSubscriptionsWithGroupSubscriptions, $existingSubscriptions);

            DB::commit();

            return ['success' => true];
        } catch (Exception $e) {
            DB::rollBack();
            info("Failed to subscribe entities - {$e}");

            return [
                'success' => false,
                'message' => 'Failed to subscribe entities.' . $e->getMessage(),
                'status_code' => Response::HTTP_INTERNAL_SERVER_ERROR
            ];
        }
    }

    private function regenerateIncomingPlayersWithExtraFields($requestedPlayers, $commonConfiguration)
    {
        return collect($requestedPlayers)
            ->map(function ($subscription) use ($commonConfiguration) {
                if (in_array($subscription['player_type'], [PartnerCode::PORTFOLIO->value, PartnerCode::SIGNAL_ACCOUNT->value], true)) {
                    return [
                        ...$subscription,
                        'configuration' => $commonConfiguration,
                        'is_manually_subscribed' => true,
                    ];
                }
                return [
                    ...$subscription,
                    'is_manually_subscribed' => true
                ];
            })
            ->values()
            ->toArray();
    }

    private function regenerateIncomingGroupPlayersWithExtraFields($incomingSubscriptions, $commonConfiguration)
    {
        $groupSubscriptions = [];
        collect($incomingSubscriptions)->groupBy('player_type')
            ->each(function ($subscriptions, $type) use (&$groupSubscriptions, $commonConfiguration) {
                if ($type === PartnerCode::GROUP->value) {
                    $subscriptions->each(function ($subscription) use (&$groupSubscriptions, $commonConfiguration) {

                        $groupEntities = GroupEntity::where('group_id', $subscription['player_id'])
                            ->get()
                            ->map(function ($player) use ($subscription, $commonConfiguration) {
                                $configuration = null;
                                if (in_array($player->entity_type, [PartnerCode::PORTFOLIO->value, PartnerCode::SIGNAL_ACCOUNT->value], true)) {
                                    $configuration = $commonConfiguration ?? null;
                                }
                                return [
                                    'player_id' => $player->entity_id,
                                    'player_type' => $player->entity_type,
                                    'configuration' => $configuration,
                                    'group_id' => $subscription['player_id']
                                ];
                            })
                            ->toArray();
                        $groupSubscriptions = array_merge($groupSubscriptions, $groupEntities);
                    });
                }
            });

        return $groupSubscriptions;
    }

    private function contactIncomingAndGroupPlayersSubscription($incomingSubscriptions, $groupSubscriptions)
    {
        return collect($incomingSubscriptions)
            ->concat($groupSubscriptions)
            ->unique(function ($item) {
                return $item['player_id'] . '|' . $item['player_type'];
            })
            ->values();
    }

    private function getExistingUserSubscriptionPlayers($user)
    {
        return $user->subscriptions()
            ->get()
            ->keyBy(function ($subscription) {
                return $subscription->player_id . '|' . $subscription->player_type;
            });
    }

    private function updateAndCreateUserSubscriptionPlayers($user, $incomingSubscriptionsWithGroupSubscriptions, $existingSubscriptions)
    {
        $toCreate = collect();
        $toUpdate = collect();

        $incomingSubscriptionsWithGroupSubscriptions->each(function ($subscriptionData) use ($existingSubscriptions, &$toCreate, &$toUpdate) {
            $key = $subscriptionData['player_id'] . '|' . $subscriptionData['player_type'];
            if ($existingSubscriptions->has($key)) {
                $parts = explode('|', $key);
                $playerId = $parts[0];
                $playerType = $parts[1];
                $playerSubscribed = $existingSubscriptions
                    ->where('player_id', $playerId)
                    ->where('player_type', $playerType)
                    ->where('is_manually_subscribed', false)
                    ->first();
                if ($playerSubscribed) {
                    $toUpdate->push(array_merge($subscriptionData, ['id' => $playerSubscribed->id]));
                }
            } else {
                $toCreate->push($subscriptionData);
            }
        });

        $toUpdate->each(function ($subscriptionData) use ($user) {
            $user->subscriptions()
                ->where('id', $subscriptionData['id'])
                ->update([
                    'player_id' => $subscriptionData['player_id'],
                    'player_type' => $subscriptionData['player_type'],
                    'configuration' => isset($subscriptionData['configuration']) ? array_merge($subscriptionData['configuration'], ['configuration_updated_at' => now()->format('Y-m-d H:i:s')]) : null,
                    'is_manually_subscribed' => $subscriptionData['is_manually_subscribed'] ?? false,
                ]);
        });

        if ($toCreate->isNotEmpty()) {
            $newSubscriptions = $toCreate->map(function ($subscriptionData) use ($user) {
                return [
                    'user_id' => $user->id,
                    'player_id' => $subscriptionData['player_id'],
                    'player_type' => $subscriptionData['player_type'],
                    'configuration' => isset($subscriptionData['configuration']) ? array_merge($subscriptionData['configuration'], ['configuration_updated_at' => now()->format('Y-m-d H:i:s')]) : null,
                    'is_manually_subscribed' => $subscriptionData['is_manually_subscribed'] ?? false,
                    'group_id' => $subscriptionData['group_id'] ?? null,
                ];
            });

            $user->subscriptions()->createMany($newSubscriptions);
        }
    }
}
