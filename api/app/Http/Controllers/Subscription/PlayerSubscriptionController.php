<?php

namespace App\Http\Controllers\Subscription;

use App\Models\User;
use App\Enums\PartnerCode;
use App\Http\Controllers\Controller;
use Spatie\QueryBuilder\AllowedSort;
use Spatie\QueryBuilder\QueryBuilder;
use App\Models\Subscription\PlayerSubscription;
use App\Services\Subscription\PlayerSubscriptionFieldService;
use App\Services\Subscription\PlayerSubscriptionUpdateService;
use App\Http\Resources\Subscription\PlayerSubscriptionResource;
use App\Http\Requests\Subscription\FetchPlayerSubscriptionRequest;
use App\Http\Requests\Subscription\DeletePlayerSubscriptionRequest;
use App\Http\Requests\Subscription\FetchPlayerSubscriptionsRequest;
use App\Http\Requests\Subscription\UpdatePlayerSubscriptionsRequest;

class PlayerSubscriptionController extends Controller
{
    public function index(User $user, FetchPlayerSubscriptionsRequest $request)
    {
        $subscriptions = QueryBuilder::for($user->subscriptions()->getQuery())
            ->with('group')
            ->allowedSorts(
                AllowedSort::field('player_type')
            )
            ->paginate(request()->input('per_page', 20));

        $playerSubscriptionFieldService = new PlayerSubscriptionFieldService(collect($subscriptions->items()));
        $playerSubscriptionFieldService->addBasicFieldsToSubscriptions();
        $playerSubscriptionFieldService->addAllocationsToSubscriptions();

        return PlayerSubscriptionResource::collection($subscriptions);
    }

    public function update(User $user, UpdatePlayerSubscriptionsRequest $request)
    {
        $subscriptionUpdateService = new PlayerSubscriptionUpdateService();
        $result = $subscriptionUpdateService->updatePlayerSubscriptions(
            $user,
            $request->input('subscriptions', []),
            $request->input('configuration')
        );

        if (!$result['success']) {
            return response()->json(
                ['message' => $result['message']],
                $result['status_code']
            );
        }
    }

    public function show(User $user, PlayerSubscription $subscription, FetchPlayerSubscriptionRequest $request)
    {
        $playerSubscriptionFieldService = new PlayerSubscriptionFieldService(collect([$subscription]));
        $playerSubscriptionFieldService->addBasicFieldsToSubscriptions();
        $playerSubscriptionFieldService->addAllocationsToSubscriptions();
        return PlayerSubscriptionResource::make($subscription);
    }

    public function destroy(User $user, DeletePlayerSubscriptionRequest $request)
    {
        $ids = $request->input('ids');
        $playerEntitiesId = PlayerSubscription::whereIn('id', $ids)
            ->get()
            ->flatMap(function ($subscription) use ($user) {
                if ($subscription->player_type === PartnerCode::GROUP->value) {
                    return PlayerSubscription::where('group_id', $subscription->player_id)
                        ->where('user_id', $user->id)
                        ->where('is_manually_subscribed', false)
                        ->pluck('id')
                        ->toArray();
                }
            });

        $playerSubscriptionIds = collect($ids)
            ->merge($playerEntitiesId)
            ->unique()
            ->values()
            ->toArray();

        PlayerSubscription::whereIn('id', $playerSubscriptionIds)->delete();
    }
}
