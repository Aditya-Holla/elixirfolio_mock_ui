<?php

namespace App\Jobs\Automation\Email;

use Throwable;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use App\Jobs\Automation\Email\GenerateUserAllocationsJob;
use App\Jobs\Allocation\UpdateSubscribedEntityFrequencyJob;
use App\Models\Automation\AutomationJobLog;

class AllocationsEmailingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private const VALID_PERIODS = [
        'weekly' => 'reallocate_weekly',
        'monthly' => 'reallocate_monthly',
        'quarterly' => 'reallocate_quarterly',
    ];

    /**
     * Create a new job instance.
     *
     * @param string $period Frequency period (daily, weekly, monthly, quarterly)
     */
    public function __construct(private readonly string $period)
    {
        //
    }

    /**
     * Execute the job.
     * Generates allocation reports for all users with subscriptions
     */
    public function handle(): void
    {
        dispatch_sync(new UpdateSubscribedEntityFrequencyJob);

        if (!$this->isValidPeriod()) {
            throw new \InvalidArgumentException("Invalid period provided for allocations emailing: {$this->period}");
        }

        User::whereHas('subscriptions')
            ->whereJsonContains('settings->send_allocation_email', true)
            ->get()
            ->each(function ($user) {
                dispatch(new GenerateUserAllocationsJob($user, $this->period));
            });
    }

    public function failed(Throwable $exception): void
    {
        AutomationJobLog::create([
            'name' => 'allocations-email',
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
