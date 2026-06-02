<?php

namespace App\Http\Controllers\Admin;

use Exception;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Services\MirrorTrading\MirrorTrading;
use Symfony\Component\HttpFoundation\Response;
use App\Http\Requests\Admin\Listing\FetchListingsRequest;

class ListingController extends Controller
{
    public function index($id, FetchListingsRequest $request)
    {
        $params = [
            'filter[term]' => $request->input('filter.term'),
        ];

        try {
            return (new MirrorTrading())->get("/vendors/{$id}/listings", $params);
        } catch (Exception $e) {
            return response()->json(['message' => 'Failed to fetch listings.'], $e->getCode());
        }
    }
}
