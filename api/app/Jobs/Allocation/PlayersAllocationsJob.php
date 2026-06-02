<?php

namespace App\Jobs\Allocation;

use Throwable;
use App\Models\User;
use App\Enums\PartnerCode;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use App\Jobs\Allocation\DarwinPortfolioGroupProcessJob;
use App\Jobs\Allocation\PortfolioAndSignalAccountProcessJob;
use App\Models\Automation\AutomationJobLog;

class PlayersAllocationsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private const VALID_PERIODS = [
        'weekly' => 'reallocate_weekly',
        'monthly' => 'reallocate_monthly',
        'quarterly' => 'reallocate_quarterly',
    ];

    /**
     * Create a new job instance.
     */
    public function __construct(private readonly string $period, private readonly User|null $user = null)
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        dispatch_sync(new UpdateSubscribedEntityFrequencyJob);

        if (!$this->isValidPeriod()) {
            throw new \InvalidArgumentException("Invalid period provided for player allocation: {$this->period}");
        }

        $periodCode = self::VALID_PERIODS[$this->period];

        $query = User::with('subscriptions');

        if ($this->user) {
            $query->where('id', $this->user->id);
        }

        $usersWithSubscriptions = $query->whereHas('subscriptions')->get();

        $subscriptions = $usersWithSubscriptions->flatMap(fn($user) => $user->subscriptions);

        $players = $subscriptions->unique(function ($item) {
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
            ->filter(fn($subscription) => $subscription[$periodCode] === true)
            ->values()
            ->toArray();

        collect($players)->each(function ($player) {
            dispatch(new DarwinPortfolioGroupProcessJob($player));
        });

        $usersWithSubscriptions->each(function ($userSubscriptions) use ($periodCode) {
            $portfolioAndSignalAccountSubscriptions = $userSubscriptions->subscriptions
                ->filter(fn($subscription) => $subscription['player_type'] === PartnerCode::PORTFOLIO->value || $subscription['player_type'] === PartnerCode::SIGNAL_ACCOUNT->value)
                ->filter(fn($subscription) => $subscription[$periodCode] === true)
                ->map(function ($subscription) {
                    return [
                        'player_type' => $subscription->player_type,
                        'player_id' => $subscription->player_id,
                        'configuration' => $subscription->configuration,
                    ];
                })->values()
                ->toArray();

            dispatch(new PortfolioAndSignalAccountProcessJob($userSubscriptions, $portfolioAndSignalAccountSubscriptions));
        });
    }

    public function failed(Throwable $exception): void
    {
        AutomationJobLog::create([
            'name' => 'automation-player-allocation',
            'error_message' => [
                'message' => $exception->getMessage(),
                'context' => [
                    'period' => $this->period,
                ],
            ],
            'meta' => ['period' => $this->period],
        ]);
    }

    private function isValidPeriod(): bool
    {
        return array_key_exists($this->period, self::VALID_PERIODS);
    }
}
