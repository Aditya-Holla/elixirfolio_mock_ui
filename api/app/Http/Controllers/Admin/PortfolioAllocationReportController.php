<?php

namespace App\Http\Controllers\Admin;

use Exception;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\UserAccessibility\Group;
use App\Services\MirrorTrading\MirrorTrading;
use App\Http\Requests\Admin\PortfolioAllocationReportRequest;

class PortfolioAllocationReportController extends Controller
{
    public function __invoke(Group $group, PortfolioAllocationReportRequest $request)
    {
        $responseTypes = [
            "csv" => ["is_raw_response" => true],
            "spreadsheet" => ["is_raw_response" => true],
            "json" => ["is_raw_response" => false],
        ];

        $payload = [
            'generate_complete_report' => $request->input('generate_complete_report', false),
            'amount' => $request->input('amount'),
            'cash_percentage' => $request->input('cash_percentage'),
            'hide_zero_allocation' => $request->input('hide_zero_allocation', false),
            'secret' => $request->input('secret'),
            'ids' => $group->groupEntities()
                ->where('entity_type', 'portfolio')
                ->pluck('entity_id')
                ->toArray(),
            'format' => $request->input('format', 'json'),
        ];

        $isRawResponse = $responseTypes[$request->input('format')]["is_raw_response"] ?? false;

        try {
            $response = (new MirrorTrading())->post('/reports/portfolios/generate-current-allocation-report', $payload, ["is_raw_response" => $isRawResponse]);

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
