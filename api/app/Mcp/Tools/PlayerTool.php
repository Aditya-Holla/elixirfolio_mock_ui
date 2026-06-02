<?php

namespace App\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use App\Http\Controllers\Player\PlayerController;
use App\Http\Requests\Player\ViewPlayerRequest;
use App\Http\Requests\Player\ViewPlayersRequest;

#[Description('Fetch a list of players or a single player by ID, filtered by type (L0 or L1).')]
class PlayerTool extends Tool
{
    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response
    {
        $id = $request->get('id');
        $type = $request->get('type');

        if ($id) {
            $formRequest = ViewPlayerRequest::create('/', 'GET', [
                'type' => $type,
                'secret' => config('my-stock-dna.platform_secret'),
            ]);

            $response = app()->call(
                [app(PlayerController::class), 'show'],
                ['request' => $formRequest, 'id' => $id]
            );
        } else {
            $formRequest = ViewPlayersRequest::create('/', 'GET', [
                'type' => $type,
                'secret' => config('my-stock-dna.platform_secret'),
            ]);

            $response = app()->call(
                [app(PlayerController::class), 'index'],
                ['request' => $formRequest]
            );
        }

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
            'type' => $schema->string()->enum(['L0', 'L1'])->description('Player level type'),
            'id' => $schema->integer()->nullable()->description('Player ID — omit to fetch all players, provide to fetch a single player'),
        ];
    }
}
