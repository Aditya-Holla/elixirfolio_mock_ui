<?php

namespace App\Http\Controllers\PlayerGroup;

use Exception;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Services\Export\ReportDownloaderService;
use App\Services\Subscription\SubscriptionAllocationService;
use App\Http\Requests\PlayerGroup\MySubscriptionsAllocationsRequest;

class MySubscriptionsAllocationsController extends Controller
{
    public function __construct(private SubscriptionAllocationService $allocationService)
    {
    }

    public function __invoke(MySubscriptionsAllocationsRequest $request)
    {
        $user = auth()->user();
        $players = $request->input('players', []);
        if (!$players) {
            $players = $user->subscriptions
                ->map(fn($subscription) => ['player_type' => $subscription->player_type, 'player_id' => $subscription->player_id])
                ->toArray();
        }

        $options = [
            'real_time' => $request->input('real_time', true),
            'frequency' => $request->input('frequency', null),
            'debug' => $request->input('debug', true),
            'report_type' => $request->input('report_type', 'level-2'),
            'format' => $request->input('format', 'json'),
            'include_price' => $request->input('format', 'json') === 'json',
        ];

        try {
            $data = $this->allocationService->generateAllocations($user, $players, $options);
            $fileName = $this->allocationService->generateFileName($options['report_type']);
            $reportDownloadService = (new ReportDownloaderService());
            $headers = [];
            if ($options['report_type'] !== 'complete') {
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

                if ($options['format'] === 'json') {
                    $headers[] = ['code' => 'price_latest', 'label' => 'price_latest'];
                    $headers[] = ['code' => 'price_previous_close', 'label' => 'price_previous_close'];
                }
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
