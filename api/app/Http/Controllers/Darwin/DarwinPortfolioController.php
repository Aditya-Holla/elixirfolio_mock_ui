<?php

namespace App\Http\Controllers\Darwin;

use App\Enums\PartnerCode;
use App\Http\Controllers\Controller;
use App\Services\MirrorTrading\MirrorTrading;
use App\Http\Requests\Darwin\DarwinPortfolioRequest;
use App\Http\Requests\Darwin\DarwinPortfoliosRequest;

class DarwinPortfolioController extends Controller
{
    public function index(DarwinPortfoliosRequest $request)
    {
        $params = [
            'filter[engine]' => $request->input('filter.engine'),
            'per_page' => $request->input('per_page'),
            'page' => $request->input('page')
        ];
        return (new MirrorTrading())->get("/darwin-portfolios", $params);
    }

    public function show($id, DarwinPortfolioRequest $request)
    {
        $darwinPortfolio = (new MirrorTrading())->get("/darwin-portfolios/{$id}");

        $groupId = $darwinPortfolio['data']['group']['id'];

        $isAccessible = isGroupEntityAccessible($groupId, PartnerCode::DARWIN_PORTFOLIO_GROUP->value) || hasUserSubscribed($groupId, PartnerCode::DARWIN_PORTFOLIO_GROUP->value);

        $darwinPortfolio["meta"] = ["is_allocation_accessible" => $isAccessible];
        return $darwinPortfolio;
    }
}
