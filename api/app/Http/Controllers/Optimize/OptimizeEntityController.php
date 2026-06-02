<?php

namespace App\Http\Controllers\Optimize;

use App\Http\Controllers\Controller;
use App\Services\Optimize\OptimizeEntityService;
use App\Http\Requests\Optimize\OptimizeEntityRequest;

class OptimizeEntityController extends Controller
{
    private $optimizeEntityService;
    public function __invoke(OptimizeEntityRequest $request)
    {
        $payload = [
            'id' => $request->input('id'),
            'type' => $request->input('type'),
            'share_link' => $request->input('share_link'),
            'secret' => $request->input('secret'),
        ];

        $this->optimizeEntityService = new OptimizeEntityService();

        $optimized = $this->optimizeEntityService->get($payload);

        $authUser = auth()->user();
        if (
            !$authUser ||
            is_null($authUser->settings) ||
            !isset($authUser->settings['view_custom_allocations']) ||
            $authUser->settings['view_custom_allocations'] === false
        ) {
            unset($optimized['current_allocation']);
            $optimized['weights_url'] = null;
        }

        return response()->json(['data' => $this->generateResponse($optimized)], 201);
    }

    public function generateResponse($response)
    {
        return [
            'metrics' => $response['portfolio_metrics'] ?? null,
            'group' => $this->optimizeEntityService->darwinPortfolioGroup,
            'version' => $this->optimizeEntityService->darwinPortfolioVersion,
            'optimization_id' => $response['optimization_id'],
            'current_allocation' => $response['current_allocation'] ?? null,
            'weights_url' => $response['weights_url'] ?? null,
            'darwin_url' => $this->optimizeEntityService->darwinUrl,
            'players' => $this->optimizeEntityService->players,
            'strategy' => $this->optimizeEntityService->strategy,
        ];
    }
}
