<?php

namespace App\Jobs\Automation\Email;

use Throwable;
use Illuminate\Bus\Queueable;
use App\Mail\AllocationReportMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use App\Models\Automation\AutomationJobLog;

class ProcessAllocationsEmailingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @param string $filePath Path to the allocation file
     * @param string $fileName Name of the allocation file
     * @param array $recipientEmails Email addresses to send to
     * @param string $userName Name of the recipient user
     * @param string $subject Email subject line
     * @param array $entityNames Entity names for the report
     */
    public function __construct(
        protected string $filePath,
        protected string $fileName,
        protected array $recipientEmails,
        protected string $userName = 'User',
        protected string $subject = 'Allocation Report',
        protected array $entityNames = [],
    ) {
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $this->sendEmail($this->filePath, $this->fileName);
        $this->cleanupFile($this->filePath);
    }

    private function sendEmail(string $csvPath, string $fileName): void
    {
        Mail::to($this->recipientEmails)
            ->cc(config('my-stock-dna.allocations_report_email.carbon_copy'))
            ->send(new AllocationReportMail($csvPath, $fileName, $this->subject, $this->userName, $this->entityNames));
    }

    public function failed(Throwable $exception): void
    {
        AutomationJobLog::create([
            'name' => 'send-user-email-allocations',
            'error_message' => [
                'message' => $exception->getMessage(),
                'context' => [
                    'file_path' => $this->filePath,
                    'recipient_emails' => $this->recipientEmails,
                ],
            ],
        ]);
    }

    private function cleanupFile(string $filePath): void
    {
        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }
}
