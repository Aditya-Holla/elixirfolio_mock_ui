<?php

namespace App\Jobs\Allocation;

use App\Enums\PartnerCode;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class OptimizeUserSubscriptionsJob implements ShouldQueue
{
    use Queueable;

    public function __construct(private array $subscriptions, private User $user) {}

    public function handle(): void
    {
        dispatch_sync(new UpdateSubscribedEntityFrequencyJob);

        $players = collect($this->subscriptions)->unique(function ($item) {
            return $item['player_id'] . '|' . $item['player_type'];
        })->map(function ($item) {
            return [
                'player_id' => $item['player_id'],
                'player_type' => $item['player_type'],
                'reallocate_weekly' => $item['reallocate_weekly'],
                'reallocate_monthly' => $item['reallocate_monthly'],
                'reallocate_quarterly' => $item['reallocate_quarterly'],
            ];
        })
            ->filter(fn($subscription) => in_array($subscription['player_type'], [PartnerCode::DARWIN_PORTFOLIO_GROUP->value]))
            ->values()
            ->toArray();

        collect($players)->each(function ($player) {
            dispatch(new DarwinPortfolioGroupProcessJob($player));
        });

        $portfolioAndSignalAccountSubscriptions = collect($this->subscriptions)
            ->filter(fn($subscription) => $subscription['player_type'] === PartnerCode::PORTFOLIO->value || $subscription['player_type'] === PartnerCode::SIGNAL_ACCOUNT->value)
            ->map(function ($subscription) {
                return [
                    'player_type' => $subscription['player_type'],
                    'player_id' => $subscription['player_id'],
                    'configuration' => $subscription['configuration'],
                ];
            })->values()
            ->toArray();

        if (!empty($portfolioAndSignalAccountSubscriptions)) {
            dispatch(new PortfolioAndSignalAccountProcessJob($this->user, $portfolioAndSignalAccountSubscriptions));
        }
    }
}
