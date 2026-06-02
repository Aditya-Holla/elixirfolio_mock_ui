<?php

namespace App\Http\Controllers\NewsLetterSubscription;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\NewsLetterSubscription\NewsLetterSubscription;
use App\Http\Requests\NewsLetterSubscription\CreateNewsLetterSubscriptionRequest;

class NewsLetterSubscriptionController extends Controller
{
    public function __invoke(CreateNewsLetterSubscriptionRequest $request)
    {
        NewsLetterSubscription::firstOrCreate(['email' => $request->input('email')]);
    }
}
