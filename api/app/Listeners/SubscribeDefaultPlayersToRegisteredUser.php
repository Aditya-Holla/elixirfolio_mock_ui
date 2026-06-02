<?php

namespace App\Listeners;

use App\Services\Subscription\PlayerSubscriptionUpdateService;
use Illuminate\Auth\Events\Registered;

class SubscribeDefaultPlayersToRegisteredUser
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(Registered $event): void
    {
        /** @var \App\Models\User $user */
        $user = $event->user;

        $defaultSubscriptions = config('my-stock-dna.default_subscriptions');

        if (empty($defaultSubscriptions)) {
            return;
        }

        $subscriptionUpdateService = new PlayerSubscriptionUpdateService();
        $subscriptionUpdateService->updatePlayerSubscriptions($user, $defaultSubscriptions);
    }
}
