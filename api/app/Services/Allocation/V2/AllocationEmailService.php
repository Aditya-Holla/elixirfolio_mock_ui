<?php

namespace App\Services\Allocation\V2;

use App\Models\User;
use App\Services\Export\ReportDownloaderService;
use App\Services\Allocation\V2\AllocationManager;
use App\Jobs\Automation\Email\ProcessAllocationsEmailingJob;

class AllocationEmailService
{
    private AllocationManager $manager;
    private ReportDownloaderService $reportService;

    public function __construct(
        private bool $realTime = true,
        private ?string $frequency = null,
        private bool $debug = false
    ) {
        $this->manager = new AllocationManager(
            realTime: $this->realTime,
            frequency: $this->frequency,
            debug: $this->debug
        );
        $this->reportService = new ReportDownloaderService();
    }

    /**
     * Fetch and process allocations for a user
     */
    public function processAllocations(User $user, array $players = []): self
    {
        $this->manager->getAllocations($user, $players);

        if (!empty($this->manager->raw())) {
            $this->manager
                ->expandMteStrategies()
                ->enrich('all')
                ->format()
                ->aggregate();
        }

        return $this;
    }

    /**
     * Check if allocations exist
     */
    public function hasAllocations(): bool
    {
        return !empty($this->manager->raw());
    }

    /**
     * Get raw allocations data
     */
    public function raw(): array
    {
        return $this->manager->raw();
    }

    /**
     * Generate file and dispatch email
     *
     * @param array $headers Header configuration from controller
     * @param string $recipientEmail
     * @param string $recipientName
     * @param string $filenamePrefix
     * @param string $subject
     * @param bool $sync Whether to dispatch synchronously
     */
    public function sendEmail(
        array $headers,
        string|array $recipientEmails,
        string $recipientName,
        string $filenamePrefix = 'current_allocation_report_level2',
        string $subject = 'Allocation Report',
        bool $sync = false
    ): void {
        [$filePath, $fileName] = $this->reportService->save(
            $this->manager->raw(),
            $headers,
            $filenamePrefix,
            'csv'
        );

        $entityNames = $this->getEntityNames();

        $emails = is_array($recipientEmails) ? $recipientEmails : [$recipientEmails];

        $job = new ProcessAllocationsEmailingJob(
            $filePath,
            $fileName,
            $emails,
            $recipientName,
            $subject,
            $entityNames
        );

        if ($sync) {
            dispatch_sync($job);
        } else {
            dispatch($job);
        }
    }

    /**
     * Get unique entity names from raw allocations
     */
    public function getEntityNames(): array
    {
        return collect($this->manager->raw())
            ->pluck('player_name')
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Get failed players from the fetcher
     */
    public function getFailedPlayers(): array
    {
        return $this->manager->getFailedPlayers();
    }

    /**
     * Get the underlying AllocationManager instance
     */
    public function getManager(): AllocationManager
    {
        return $this->manager;
    }
}
