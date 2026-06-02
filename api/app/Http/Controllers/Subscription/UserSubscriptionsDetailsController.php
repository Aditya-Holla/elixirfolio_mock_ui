<?php

namespace App\Http\Controllers\Subscription;

use App\Models\User;
use App\Http\Controllers\Controller;
use Spatie\QueryBuilder\QueryBuilder;
use App\Services\Subscription\PlayerSubscriptionFieldService;
use App\Http\Resources\Subscription\PlayerSubscriptionResource;

class UserSubscriptionsDetailsController extends Controller
{
    public function __invoke(User $user)
    {
        $subscriptions = QueryBuilder::for($user->subscriptions()->getQuery())
            ->paginate(request()->input('per_page', 100));

        (new PlayerSubscriptionFieldService(collect($subscriptions->items())))->addBasicFieldsToSubscriptions();

        return PlayerSubscriptionResource::collection($subscriptions);
    }
}
