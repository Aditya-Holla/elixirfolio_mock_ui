<?php

namespace App\Http\Controllers\Trading;

use App\Http\Controllers\Controller;
use App\Http\Requests\Subscription\StoreSubscriptionAllocationRequest;
use App\Models\IBGateway\Connection\Connection;
use App\Models\Subscription\SubscriptionAllocation;
use App\Models\User;
use App\Services\Subscription\PlayerSubscriptionFieldService;
use Illuminate\Http\JsonResponse;

class SnaptradeSubscriptionAllocationController extends Controller
{
    public function index(User $user, Connection $connection): JsonResponse
    {
        $userAccount = $connection->snaptradeConnection()
            ->firstOrFail()
            ->userAccounts()
            ->firstOrFail();

        $allocations = $userAccount->subscriptionAllocations()->get();

        if ($allocations->isEmpty()) {
            return response()->json(['data' => []]);
        }

        $subscriptions = $connection->user->subscriptions;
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

    public function store(User $user, Connection $connection, StoreSubscriptionAllocationRequest $request): JsonResponse
    {
        $userAccount = $connection->snaptradeConnection()->firstOrFail()->userAccounts()->firstOrFail();

        $allocation = $userAccount->subscriptionAllocations()->updateOrCreate(
            ['player_id' => $request->input('player_id'), 'player_type' => $request->input('player_type')],
            ['target_allocation' => $request->input('target_allocation')],
        );

        return response()->json([
            'data' => $allocation,
            'message' => 'Subscription allocation saved successfully.',
        ], 201);
    }

    public function destroy(User $user, Connection $connection, SubscriptionAllocation $allocation): JsonResponse
    {
        $allocation->delete();

        return response()->json(['message' => 'Subscription allocation deleted successfully.']);
    }
}
