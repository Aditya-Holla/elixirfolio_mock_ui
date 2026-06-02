<?php

namespace App\Http\Controllers\Subscription;

use App\Http\Controllers\Controller;
use App\Models\Subscription\SubscriptionAllocation;
use App\Models\IBGateway\Account\IbUserAccount;
use App\Services\Subscription\PlayerSubscriptionFieldService;
use App\Http\Requests\Subscription\StoreSubscriptionAllocationRequest;

class SubscriptionAllocationController extends Controller
{
    public function index(IbUserAccount $ibUserAccount)
    {
        $allocations = $ibUserAccount->subscriptionAllocations()->get();

        if ($allocations->isEmpty()) {
            return response()->json(['data' => []]);
        }

        $subscriptions = $ibUserAccount->connection->user->subscriptions;
        (new PlayerSubscriptionFieldService($subscriptions))->addBasicFieldsToSubscriptions();

        $result = $allocations->map(function ($allocation) use ($subscriptions) {
            $subscription = $subscriptions
                ->where('player_id', $allocation->player_id)
                ->first();

            return [
                'id' => $allocation->id,
                'player_id' => $allocation->player_id,
                'player_type' => $allocation->player_type,
                'name' => $subscription?->name ?? 'Unknown',
                'target_allocation' => $allocation->target_allocation,
            ];
        });

        return response()->json(['data' => $result]);
    }

    public function store(IbUserAccount $ibUserAccount, StoreSubscriptionAllocationRequest $request)
    {
        $allocation = $ibUserAccount->subscriptionAllocations()->updateOrCreate(
            ['player_id' => $request->input('player_id'), 'player_type' => $request->input('player_type')],
            ['target_allocation' => $request->input('target_allocation')],
        );

        return response()->json([
            'data' => $allocation,
            'message' => 'Subscription allocation saved successfully.',
        ], 201);
    }

    public function destroy(IbUserAccount $ibUserAccount, SubscriptionAllocation $subscriptionAllocation)
    {
        $subscriptionAllocation->delete();

        return response()->json([
            'message' => 'Subscription allocation deleted successfully.',
        ]);
    }
}
