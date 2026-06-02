<?php

namespace App\Http\Controllers\PlayerGroup;

use Exception;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\UserAccessibility\Group;
use App\Services\Allocation\V2\AllocationManager;
use App\Jobs\Allocation\UpdateSubscribedEntityFrequencyJob;
use App\Http\Requests\PlayerGroup\PlayerGroupTickerAllocationsRequest;

class PlayerGroupTickerAllocationsController extends Controller
{
    public function __invoke(Group $group, PlayerGroupTickerAllocationsRequest $request)
    {
        $players = $request->input('players', []);
        if (!$players) {
            $players = $group->groupEntities
                ->map(fn($entity) => ['player_type' => $entity->entity_type, 'player_id' => $entity->entity_id])
                ->toArray();
        }

        try {
            dispatch_sync(new UpdateSubscribedEntityFrequencyJob);

            $manager = new AllocationManager(
                realTime: $request->input('real_time', false),
                frequency: $request->input('frequency', null),
                debug: $request->input('debug', true)
            );

            $allocations = $manager
                ->getAllocations(auth()->user(), $players)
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
