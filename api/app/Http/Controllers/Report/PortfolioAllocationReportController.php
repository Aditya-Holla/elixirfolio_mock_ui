<?php

namespace App\Http\Controllers\Report;

use Exception;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\UserAccessibility\Group;
use App\Services\MirrorTrading\MirrorTrading;
use App\Http\Requests\Report\PortfolioAllocationReportRequest;

class PortfolioAllocationReportController extends Controller
{
    public function __invoke(Group $group, PortfolioAllocationReportRequest $request)
    {
        $responseTypes = [
            "csv" => ["is_raw_response" => true],
            "spreadsheet" => ["is_raw_response" => true],
            "json" => ["is_raw_response" => false],
        ];

        $reportUrls = [
            'portfolio' => '/reports/portfolios/generate-current-allocation-report',
            'signal-account' => '/reports/signal-accounts/generate-current-allocation-report',
        ];

        $entity_type = $group->groupEntities()->first()->entity_type;

        $format = $request->input('format', 'json');

        $payload = [
            'generate_complete_report' => $request->input('generate_complete_report', false),
            'amount' => $request->input('amount'),
            'cash_percentage' => $request->input('cash_percentage'),
            'hide_zero_allocation' => $request->input('hide_zero_allocation', false),
            'secret' => config('my-stock-dna.platform_secret'),
            'ids' => $group->groupEntities()
                ->where('entity_type', $entity_type)
                ->pluck('entity_id')
                ->toArray(),
            'format' => $format,
        ];

        $isRawResponse = $responseTypes[$format]["is_raw_response"] ?? false;

        try {
            $response = (new MirrorTrading())->post($reportUrls[$entity_type], $payload, ["is_raw_response" => $isRawResponse]);

            if (!$response) {
                throw new Exception('Internal server error: ' . $response?->status(), 500);
            }

            if ($isRawResponse) {
                return response()->make($response, $response->status(), [
                    'Content-Type' => $response->header('content-type'),
                    'Content-Disposition' => $response->header('content-disposition')
                ]);
            }

            return $response;
        } catch (Exception $e) {
            return response()->json([
                "message" => "Failed to generate report: {$e->getMessage()}"
            ], $e->getCode() ?: 500);
        }
    }
}
