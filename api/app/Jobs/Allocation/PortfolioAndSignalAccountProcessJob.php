<?php

namespace App\Jobs\Allocation;

use Throwable;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use App\Services\Allocation\V2\MirrorTradingHelper;
use App\Models\Automation\AutomationJobLog;

class PortfolioAndSignalAccountProcessJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @param User $user
     * @param array $players [['player_id' => 'id', 'player_type' => 'type', 'configuration' => [...]]]
     */
    public function __construct(
        private User $user,
        private array $players
    ) {
        //
    }

    /**
     * Execute the job.
     * Fetches allocations for portfolios and signal accounts, then stores in database
     */
    public function handle(): void
    {
        if (empty($this->players)) {
            return;
        }

        // Group players by type to batch API calls
        $groupedPlayers = collect($this->players)->groupBy('player_type');

        // Process each player type
        foreach ($groupedPlayers as $playerType => $players) {
            // Further group by configuration to optimize API calls
            $groupedByConfig = $players->groupBy(function ($player) {
                $config = $player['configuration'] ?? null;
                if ($config === null) {
                    return 'no_config';
                }
                $amount = $config['amount'] ?? null;
                $cashPercentage = $config['cash_percentage'] ?? null;
                return "amount_{$amount}_cash_{$cashPercentage}";
            });

            foreach ($groupedByConfig as $configGroup) {
                $allocations = MirrorTradingHelper::processMirrorTradingPlayers(
                    $configGroup->toArray(),
                    $playerType
                );

                foreach ($allocations as $playerId => $allocation) {
                    $this->user->allocations()->updateOrCreate([
                        'player_id' => $playerId,
                        'player_type' => $playerType
                    ], [
                        'allocation' => $allocation,
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function failed(Throwable $exception): void
    {
        AutomationJobLog::create([
            'user_id' => $this->user->id,
            'name' => 'fetch-portfolios-signal-accounts-report-and-store',
            'error_message' => [
                'message' => $exception->getMessage(),
                'context' => [
                    'user_id' => $this->user->id,
                ],
            ],
        ]);
    }
}
