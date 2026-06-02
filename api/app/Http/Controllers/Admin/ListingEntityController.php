<?php

namespace App\Http\Controllers\Admin;

use Exception;
use App\Http\Controllers\Controller;
use App\Services\MirrorTrading\MirrorTrading;
use Symfony\Component\HttpFoundation\Response;
use App\Http\Requests\Admin\Listing\FetchListingEntitiesRequest;

class ListingEntityController extends Controller
{
    public function index($id, FetchListingEntitiesRequest $request)
    {
        $params = [
            'include' => $request->input('include'),
            'filter[term]' => $request->input('filter.term'),
            'per_page' => $request->input('per_page'),
            'page' => $request->input('page'),
        ];

        try {
            return (new MirrorTrading())->get("/listings/{$id}/entries", $params);
        } catch (Exception $e) {
            return response()->json(['message' => 'Failed to fetch listing entities.'], $e->getCode() ?: 500);
        }
    }
}
