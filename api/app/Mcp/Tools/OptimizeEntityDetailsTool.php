<?php

namespace App\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use App\Http\Controllers\Optimize\OptimizeEntityDetailsController;
use App\Http\Requests\Optimize\OptimizeEntityDetailsRequest;

#[Description('Fetch optimization details (allocation, performance, returns, monthly close price) for a given optimization ID.')]
class OptimizeEntityDetailsTool extends Tool
{
    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response
    {
        $formRequest = OptimizeEntityDetailsRequest::create('/', 'GET', [
            'optimization_id' => $request->get('optimization_id'),
            'type' => $request->get('type'),
            'from_date' => $request->get('from_date'),
            'to_date' => $request->get('to_date'),
            'date' => $request->get('date'),
        ]);

        $response = app()->call(
            [app(OptimizeEntityDetailsController::class), '__invoke'],
            ['request' => $formRequest]
        );

        $data = is_object($response) && method_exists($response, 'getData') ? $response->getData(true) : $response;

        return Response::text(json_encode(['data' => $data]));
    }

    /**
     * Get the tool's input schema.
     *
     * @return array<string, JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'optimization_id' => $schema->string()->description('Optimization ID returned from the optimize tool'),
            'type' => $schema->string()->enum(['monthly_close_price', 'allocation', 'performance', 'returns'])->description('Type of detail to fetch'),
            'from_date' => $schema->string()->nullable()->description('Start date filter (YYYY-MM-DD). Cannot be used with date.'),
            'to_date' => $schema->string()->nullable()->description('End date filter (YYYY-MM-DD). Cannot be used with date.'),
            'date' => $schema->string()->nullable()->description('Exact date filter (YYYY-MM-DD). Cannot be used with from_date or to_date.'),
        ];
    }
}
