<?php

namespace App\Http\Controllers\Subscription\User;

use App\Models\User;
use App\Enums\PartnerCode;
use App\Http\Controllers\Controller;
use Spatie\QueryBuilder\AllowedSort;
use Spatie\QueryBuilder\QueryBuilder;
use App\Services\Subscription\PlayerSubscriptionFieldService;
use App\Http\Resources\Subscription\User\PlayerSubscriptionEntitiesResource;
use App\Http\Requests\Subscription\User\FetchPlayerSubscriptionsDetailsRequest;

class PlayerSubscriptionEntitiesController extends Controller
{
    public function index(FetchPlayerSubscriptionsDetailsRequest $request)
    {
        $user = auth()->user();
        $subscriptions = QueryBuilder::for($user->subscriptions()->getQuery())
            ->allowedSorts(
                AllowedSort::field('player_type')
            )
            ->where('player_type', '!=', PartnerCode::GROUP->value)
            ->paginate(request()->input('per_page', 20));

        $playerSubscriptionFieldService = new PlayerSubscriptionFieldService(collect($subscriptions->items()));
        $playerSubscriptionFieldService->addBasicFieldsToSubscriptions();
        $playerSubscriptionFieldService->addAdditionalDarwinPortfolioPlayerFields();
        $playerSubscriptionFieldService->addAdditionalMtePlayersWithFields();

        return PlayerSubscriptionEntitiesResource::collection($subscriptions);
    }
}
