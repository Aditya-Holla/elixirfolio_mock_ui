<?php

namespace App\Jobs\Automation\Email;

use Throwable;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use App\Services\Allocation\V2\AllocationEmailService;
use App\Models\Automation\AutomationJobLog;

class GenerateUserAllocationsJob implements ShouldQueue
{
    use Queueable;

    public $user;
    public $period;

    /**
     * Create a new job instance.
     */
    public function __construct(User $user, $period)
    {
        $this->user = $user;
        $this->period = $period;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $service = new AllocationEmailService(
            realTime: true,
            frequency: $this->period
        );

        $service->processAllocations($this->user);

        foreach ($service->getFailedPlayers() as $failedPlayer) {
            AutomationJobLog::create([
                'user_id' => $this->user->id,
                'name' => 'send-email-allocations',
                'error_message' => [
                    'message' => $failedPlayer['status'],
                    'context' => [
                        'player_id' => $failedPlayer['id'],
                        'player_type' => $failedPlayer['type'],
                    ],
                ],
                'meta' => ['period' => $this->period],
            ]);
        }

        // Skip if no allocations found
        if (!$service->hasAllocations()) {
            logger()->info("No allocations found for user {$this->user->id} with frequency {$this->period}. Skipping email.");
            return;
        }

        $headers = [
            [
                "code" => "player_type",
                "label" => "entity_type",
            ],
            [
                "code" => "player_id",
                "label" => "entity_id",
            ],
            [
                "code" => "player_name",
                "label" => "entity_name",
            ],
            [
                "code" => "allocation_name",
                "label" => "name",
            ],
            [
                "code" => "ticker_symbol",
                "label" => "symbol",
            ],
            [
                "code" => "scaled_allocation",
                "label" => "allocation",
            ],
        ];

        $service->sendEmail(
            headers: $headers,
            recipientEmails: $this->user->email,
            recipientName: $this->user->name,
            filenamePrefix: "current_allocation_report_level2-" . Str::random(8),
            subject: "Allocation Report - {$this->period}",
            sync: true
        );
    }

    public function failed(Throwable $exception): void
    {
        AutomationJobLog::create([
            'user_id' => $this->user->id,
            'name' => 'generate-user-email-allocations',
            'error_message' => [
                'message' => $exception->getMessage(),
                'context' => [
                    'user_id' => $this->user->id,
                ],
            ],
            'meta' => ['period' => $this->period],
        ]);
    }
}
