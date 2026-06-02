<?php

namespace App\Http\Controllers\InteractiveBrokerGateway\Connection;

use App\Models\User;
use App\Http\Controllers\Controller;
use App\Models\IBGateway\Connection\Connection;
use App\Http\Requests\InteractiveBrokerGateway\Connection\FetchConnectionRequest;
use App\Http\Requests\InteractiveBrokerGateway\Connection\FetchConnectionsRequest;
use App\Http\Requests\InteractiveBrokerGateway\Connection\UpdateConnectionRequest;
use App\Http\Requests\InteractiveBrokerGateway\Connection\DestroyConnectionRequest;
use App\Http\Resources\IBGateway\Connection\ConnectionResource;
use Spatie\QueryBuilder\QueryBuilder;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\AllowedSort;

class ConnectionController extends Controller
{
    public function index(User $user, FetchConnectionsRequest $request)
    {
        $connections = QueryBuilder::for(Connection::class)
            ->with(['custodian', 'ibConnection'])
            ->where('user_id', $user->id)
            ->allowedFilters([
                AllowedFilter::partial('name'),
            ])
            ->allowedSorts([
                AllowedSort::field('name'),
                AllowedSort::field('created_at'),
            ])
            ->defaultSort('-created_at')
            ->get();

        return ConnectionResource::collection($connections);
    }

    public function show(User $user, Connection $connection, FetchConnectionRequest $request)
    {
        $connection->load(['accounts', 'ibConnection']);
        return new ConnectionResource($connection);
    }

    public function update(User $user, Connection $connection, UpdateConnectionRequest $request)
    {
        $connection->update([
            'name' => $request->input('name')
        ]);

        if ($request->input('ib_username')) {
            $connection->ibConnection()?->update([
                'ib_username' => $request->input('ib_username'),
            ]);
        }
    }

    public function destroy(User $user, Connection $connection, DestroyConnectionRequest $request)
    {
        $connection->delete();
    }
}
