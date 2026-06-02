<?php

namespace App\Http\Controllers\Listing;

use Exception;
use App\Enums\PartnerCode;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Repositories\ListingEntityRepository;
use App\Services\MirrorTrading\MirrorTrading;
use Symfony\Component\HttpFoundation\Response;
use App\Http\Requests\Listing\FetchListingEntityRequest;
use App\Http\Requests\Listing\FetchListingEntitiesRequest;

class ListingEntityController extends Controller
{
    public function index(string $code, FetchListingEntitiesRequest $request)
    {
        $params = [
            'include' => $request->input('include'),
            'filter[term]' => $request->input('filter.term'),
            'filter[player_type]' => $request->input('filter.player_type'),
            'filter[engines]' => $request->input('filter.engines'),
            'sort' => $request->input('sort'),
            'per_page' => $request->input('per_page'),
            'page' => $request->input('page'),
        ];

        try {
            return (new MirrorTrading())->get("/listing-codes/{$code}/entries", $params);
        } catch (Exception $e) {
            return response()->json(['message' => 'Failed to fetch listing entities.'], $e->getCode() ?: 500);
        }
    }

    public function show($id, FetchListingEntityRequest $request)
    {
        $typeString = $request->input('entity_type');

        try {
            $type = PartnerCode::getByValue($typeString);
            $params = [
                'include' => $request->input('include'),
            ];
            return (new ListingEntityRepository())->get($id, $type, $params);
        } catch (Exception $e) {
            return response()->json(['message' => 'Failed to get entities details: ' . $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }
}
