<?php

namespace App\Http\Controllers\IBGateway;

use App\Http\Controllers\Controller;
use App\Http\Requests\IBGateway\FetchIBConnectionsRequest;
use App\Models\IBGateway\IBConnection;
use App\Http\Resources\IBGateway\IBConnectionResource;
use Spatie\QueryBuilder\QueryBuilder;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\AllowedSort;

class IBConnectionController extends Controller
{
    /**
     * Paginated list of all IBConnections (admin).
     */
    public function index(FetchIBConnectionsRequest $request)
    {
        $connections = QueryBuilder::for(IBConnection::class)
            ->with(['user'])
            ->defaultSort('-created_at')
            ->paginate(request()->input('per_page', 20));

        return IBConnectionResource::collection($connections);
    }

}
