<?php

namespace App\Http\Controllers\PlayerGroup;

use Exception;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\UserAccessibility\Group;
use App\Services\Export\ReportDownloaderService;
use App\Services\Subscription\SubscriptionAllocationService;
use App\Http\Requests\PlayerGroup\PlayerGroupAllocationBasedOnPlayersRequest;

class PlayerGroupAllocationBasedOnPlayersController extends Controller
{
    public function __construct(private SubscriptionAllocationService $allocationService)
    {
    }

    public function __invoke(Group $group, PlayerGroupAllocationBasedOnPlayersRequest $request)
    {
        $user = auth()->user() ?? auth('sanctum')->user() ?? null;
        $players = $request->input('players', []);
        if (!$players) {
            $players = $group->groupEntities
                ->map(fn($entity) => ['player_type' => $entity->entity_type, 'player_id' => $entity->entity_id])
                ->toArray();
        }

        $options = [
            'real_time' => $request->input('real_time', true),
            'frequency' => $request->input('frequency', null),
            'debug' => $request->input('debug', true),
            'report_type' => $request->input('report_type', 'level-2'),
            'format' => $request->input('format', 'json'),
        ];

        try {
            $data = $this->allocationService->generateAllocations($user, $players, $options);
            $fileName = $this->allocationService->generateFileName($options['report_type']);
            $routeName = $request->route()->getName();
            $reportDownloadService = (new ReportDownloaderService());
            $headers = [];

            if (!$routeName && $options['report_type'] !== 'complete') {
                $symbol = match ($options['report_type']) {
                    'level-0' => 'strategy',
                    default => 'symbol',
                };

                $headers = [
                    ['code' => 'player_type', 'label' => 'entity_type'],
                    ['code' => 'player_id', 'label' => 'entity_id'],
                    ['code' => 'player_name', 'label' => 'entity_name'],
                    ['code' => 'allocation_name', 'label' => 'name'],
                    ['code' => 'ticker_symbol', 'label' => $symbol],
                    ['code' => 'scaled_allocation', 'label' => 'allocation'],
                ];
            }

            if ($routeName === 'generate-allocations' && $options['report_type'] !== 'complete') {
                $headers = [
                    ['code' => 'player_id', 'label' => 'player_id'],
                    ['code' => 'player_name', 'label' => 'player_name'],
                    ['code' => 'allocation_name', 'label' => 'name'],
                    ['code' => 'ticker_symbol', 'label' => 'ticker_symbol'],
                    ['code' => 'scaled_allocation', 'label' => 'scaled_allocation'],
                ];
            }

            if ('csv' === $options['format'] || 'spreadsheet' === $options['format']) {
                $extension = $this->allocationService->generateExtension($options['format']);
                return $reportDownloadService->download($data, $headers, $fileName, $extension);
            }

            if ('complete' !== $options['report_type']) {
                $data = $reportDownloadService->filterAndMapData($data, $headers);
            }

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
