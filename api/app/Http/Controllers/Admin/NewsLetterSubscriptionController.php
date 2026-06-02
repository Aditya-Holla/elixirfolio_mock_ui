<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Spatie\QueryBuilder\QueryBuilder;
use Spatie\QueryBuilder\AllowedFilter;
use App\Models\NewsLetterSubscription\NewsLetterSubscription;
use App\Http\Resources\UserAccessibility\NewsLetterSubscriptionResource;
use App\Http\Requests\NewsLetterSubscription\FetchNewsLetterSubscriptionRequest;
use App\Http\Requests\NewsLetterSubscription\FetchNewsLetterSubscriptionsRequest;

class NewsLetterSubscriptionController extends Controller
{
    public function index(FetchNewsLetterSubscriptionsRequest $request)
    {
        $newsLetterSubscriptions = QueryBuilder::for(NewsLetterSubscription::class)
            ->allowedFilters([
                AllowedFilter::partial('term', 'email'),
            ])
            ->paginate(request()->input('per_page', 20));

        return NewsLetterSubscriptionResource::collection($newsLetterSubscriptions);
    }

    public function show(NewsLetterSubscription $newsLetterSubscription, FetchNewsLetterSubscriptionRequest $request)
    {
        return NewsLetterSubscriptionResource::make($newsLetterSubscription);
    }
}
