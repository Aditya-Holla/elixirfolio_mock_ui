<?php

namespace App\Http\Controllers\PlayerSubscription;

use Exception;
use App\Models\User;
use App\Http\Controllers\Controller;
use App\Services\Allocation\V2\AllocationManager;
use App\Services\Allocation\V2\AllocationReportHeaders;
use App\Jobs\Allocation\UpdateSubscribedEntityFrequencyJob;
use App\Http\Requests\Subscription\FetchPlayerAllocationBasedOnPlayersRequest;

class PlayerSubscriptionAllocationBasedOnPlayersController extends Controller
{
    public function __invoke(User $user, FetchPlayerAllocationBasedOnPlayersRequest $request)
    {
        try {
            dispatch_sync(new UpdateSubscribedEntityFrequencyJob);

            $manager = new AllocationManager(
                realTime: $request->input('real_time', false),
                frequency: $request->input('frequency', null),
                debug: $request->input('debug', true)
            );

            $manager
                ->getAllocations($user, $request->input('players', []))
                ->enrich('all')
                ->format();

            $format = $request->input('format', 'json');

            $headers = AllocationReportHeaders::get('tier-zero-complete', $request->input('debug', false));
            $currentDateTime = now()->format('Y_m_d_H_i_s');
            $fileName = "player_allocations_{$currentDateTime}";

            if ($format === 'excel') {
                return $manager->download($headers, 'xlsx', $fileName);
            }

            if ($format === 'csv') {
                return $manager->download($headers, 'csv', $fileName);
            }

            $data = $manager->toArray($headers);

            return response()->json([
                'data' => $data
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], $e->getCode() ?: 500);
        }
    }
}
