<?php

namespace App\Http\Controllers\Trading;

use App\Http\Controllers\Controller;
use App\Http\Resources\SnapTrade\SnaptradeConnectionResource;
use App\Models\IBGateway\Connection\Connection;
use App\Models\User;
use Illuminate\Http\Resources\Json\JsonResource;

class SnaptradeAccountController extends Controller
{
    public function __invoke(User $user, Connection $connection): JsonResource
    {
        $snaptradeConnection = $connection->snaptradeConnection()
            ->with(['snaptradeUser', 'userAccounts'])
            ->firstOrFail();

        return SnaptradeConnectionResource::make($snaptradeConnection);
    }
}
