<?php

namespace App\Http\Controllers\Subscription;

use App\Models\User;
use App\Enums\PartnerCode;
use App\Http\Controllers\Controller;
use App\Models\Subscription\PlayerSubscription;
use App\Jobs\Allocation\OptimizeUserSubscriptionsJob;
use App\Http\Requests\Subscription\OptimizeUserSubscriptionsRequest;

class OptimizeUserSubscriptionsController extends Controller
{
    public function __invoke(User $user, OptimizeUserSubscriptionsRequest $request)
    {
        $playerSubscriptions = PlayerSubscription::whereIn('id', $request->input('player_subscription_id'))
            ->get();

        $groupIds = $playerSubscriptions
            ->where('player_type', PartnerCode::GROUP->value)
            ->pluck('player_id');

        if ($groupIds->isNotEmpty()) {
            $groupSubscriptions = PlayerSubscription::whereIn('group_id', $groupIds)
                ->where('user_id', $user->id)
                ->get();
            $playerSubscriptions = $playerSubscriptions->merge($groupSubscriptions);
        }

        dispatch(new OptimizeUserSubscriptionsJob($playerSubscriptions->toArray(), $user));

        return response()->json(['success' => true]);
    }
}
