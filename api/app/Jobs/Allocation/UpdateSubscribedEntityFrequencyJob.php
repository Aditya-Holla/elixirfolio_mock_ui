<?php

namespace App\Jobs\Allocation;

use App\Models\User;
use App\Enums\PartnerCode;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use App\Services\MirrorTrading\MirrorTrading;
use App\Models\Subscription\PlayerSubscription;

class UpdateSubscribedEntityFrequencyJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $subscriptions = User::with('subscriptions')
            ->whereHas('subscriptions')
            ->get()
            ->flatMap(fn($user) => $user->subscriptions);

        $uniqueSubscriptions = $subscriptions->unique(function ($item) {
            return $item['player_id'] . '|' . $item['player_type'];
        })->map(function ($item) {
            return [
                'player_id' => $item['player_id'],
                'player_type' => $item['player_type']
            ];
        })
            ->where('player_type', '!=', PartnerCode::GROUP->value)
            ->values()
            ->toArray();

        $response = (new MirrorTrading())->post('darwin-portfolio-configurations', ["players" => $uniqueSubscriptions]);

        collect($response)->each(function ($entity) {
            $frequency = $entity['configuration']['how_often_to_optimize'] ?? null;
            $reallocateMonthly = $entity['reallocate_monthly'] ?? false;
            $reallocateWeekly = $entity['reallocate_weekly'] ?? false;
            $reallocateQuarterly = $entity['reallocate_quarterly'] ?? false;

            if (!$frequency) {
                $frequency = $entity['configuration']['rebalancing_frequency'] ?? null;
            }

            PlayerSubscription::where('player_id', $entity['player_id'])
                ->where('player_type', $entity['player_type'])
                ->update([
                    'frequency' => $frequency,
                    'reallocate_monthly' => $reallocateMonthly,
                    'reallocate_weekly' => $reallocateWeekly,
                    'reallocate_quarterly' => $reallocateQuarterly,
                ]);
        });
    }
}
