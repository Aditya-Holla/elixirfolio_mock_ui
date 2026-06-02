<?php

namespace App\Http\Controllers\IBGateway;

use App\Models\User;
use App\Http\Controllers\Controller;
use App\Models\IBGateway\IBConnection;
use App\Models\IBGateway\Connection\Connection;
use App\Http\Resources\IBGateway\IBConnectionResource;

class IBConnectionShowController extends Controller
{
    public function __invoke(User $user, Connection $connection)
    {
        $ibConnection = IBConnection::where('user_id', $user->id)
            ->where('connection_id', $connection->id)
            ->latest()
            ->first();

        if (! $ibConnection) {
            return response()->json(null);
        }

        return IBConnectionResource::make($ibConnection);
    }
}
