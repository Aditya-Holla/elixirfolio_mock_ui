<?php

namespace App\Http\Controllers\Darwin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Services\MirrorTrading\MirrorTrading;
use App\Http\Requests\Darwin\DarwinPortfolioGroupRequest;

class DarwinPortfolioGroupController extends Controller
{
    public function index(DarwinPortfolioGroupRequest $request)
    {
        $params = [
            'filter[engine]' => $request->input('filter.engine') ?? null,
            'filter[player_type]' => $request->input('filter.player_type') ?? null,
            'filter[term]' => $request->input('filter.term') ?? null,
            'per_page' => $request->input('per_page'),
            'page' => $request->input('page')
        ];
        return (new MirrorTrading())->get("/darwin-portfolio-groups", $params);
    }
}
