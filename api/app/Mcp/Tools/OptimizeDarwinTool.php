<?php

namespace App\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use App\Http\Controllers\Optimize\OptimizeEntityController;
use App\Http\Requests\Optimize\OptimizeEntityRequest;

#[Description('Optimize a Darwin entity by ID+type or share link and return portfolio metrics and allocation data.')]
class OptimizeDarwinTool extends Tool
{
    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response
    {
        $formRequest = OptimizeEntityRequest::create('/', 'POST', [
            'id' => $request->get('id'),
            'type' => $request->get('type'),
            'share_link' => $request->get('share_link'),
            'secret' => $request->get('secret'),
        ]);

        $jsonResponse = app()->call(
            [app(OptimizeEntityController::class), '__invoke'],
            ['request' => $formRequest]
        );

        return Response::text(json_encode($jsonResponse->getData(true)));
    }

    /**
     * Get the tool's input schema.
     *
     * @return array<string, JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->nullable()->description('Darwin portfolio ID'),
            'type' => $schema->string()->nullable()->enum(['darwin-portfolio-version', 'darwin-portfolio-group'])->description('Type of Darwin entity'),
            'share_link' => $schema->string()->nullable()->description('Share link URL (use instead of id+type)'),
            'secret' => $schema->string()->nullable()->description('Secret key for the Darwin portfolio'),
        ];
    }
}
