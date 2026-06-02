<?php

namespace App\Http\Controllers\Player;

use Exception;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Services\MirrorTrading\MirrorTrading;
use App\Http\Requests\Player\ViewPlayerRequest;
use App\Http\Requests\Player\ViewPlayersRequest;

class PlayerController extends Controller
{
    public function index(ViewPlayersRequest $request)
    {
        try {
            $query = [
                'type' => $request->input('type'),
                'secret' => config('my-stock-dna.platform_secret'),
            ];

            return (new MirrorTrading())->get("/players", $query);
        } catch (Exception $e) {
            return response()->json(['message' => "Failed to fetch players."], $e->getCode());
        }
    }

    public function show($id, ViewPlayerRequest $request)
    {
        try {
            $query = [
                'type' => $request->input('type'),
                'secret' => config('my-stock-dna.platform_secret'),
            ];

            return (new MirrorTrading())->get("/players/{$id}", $query);
        } catch (Exception $e) {
            return response()->json(['message' => "Failed to fetch player."], $e->getCode());
        }
    }
}
