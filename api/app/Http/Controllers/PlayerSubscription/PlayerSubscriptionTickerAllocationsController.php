<?php

namespace App\Http\Controllers\PlayerSubscription;

use Exception;
use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Services\Allocation\V2\AllocationManager;
use App\Jobs\Allocation\UpdateSubscribedEntityFrequencyJob;
use App\Http\Requests\Subscription\PlayerSubscriptionTickerAllocationsRequest;

class PlayerSubscriptionTickerAllocationsController extends Controller
{
    public function __invoke(User $user, PlayerSubscriptionTickerAllocationsRequest $request)
    {
        try {
            dispatch_sync(new UpdateSubscribedEntityFrequencyJob);

            $manager = new AllocationManager(
                realTime: $request->input('real_time', false),
                frequency: $request->input('frequency', null),
                debug: $request->input('debug', true)
            );

            $allocations = $manager
                ->getAllocations($user, $request->input('players', []))
                ->expandMteStrategies()
                ->enrich('all')
                ->formatAsTicker()
                ->raw();

            $format = $request->input('format', 'json');

            if ($format === 'excel') {
                return $manager->downloadTickerPivot('xlsx');
            }

            if ($format === 'csv') {
                return $manager->downloadTickerPivot('csv');
            }

            return response()->json([
                'data' => $allocations
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], $e->getCode() ?: 500);
        }
    }
}
