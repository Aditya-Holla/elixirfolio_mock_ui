<?php

namespace App\Services\Subscription;

use Exception;
use App\Models\User;
use App\Services\Allocation\V2\AllocationManager;
use App\Services\Allocation\V2\AllocationReportHeaders;
use App\Jobs\Allocation\UpdateSubscribedEntityFrequencyJob;

class SubscriptionAllocationService
{
    /**
     * Generate allocations for given players and user.
     *
     * @param User|null $user
     * @param array $players
     * @param array $options
     * @return array
     * @throws Exception
     */
    public function generateAllocations(?User $user, array $players, array $options = []): array
    {
        $realTime = $options['real_time'] ?? true;
        $frequency = $options['frequency'] ?? null;
        $debug = $options['debug'] ?? true;
        $reportType = $options['report_type'] ?? 'level-0';
        $includePrice = $options['include_price'] ?? false;

        dispatch_sync(new UpdateSubscribedEntityFrequencyJob);

        $manager = new AllocationManager(
            realTime: $realTime,
            frequency: $frequency,
            debug: $debug,
            includePrice: $includePrice
        );

        $manager->getAllocations($user, $players);
        $manager->enrich('all');

        if (in_array($reportType, ['complete', 'level-1', 'level-2'])) {
            $manager->expandMteStrategies();
        }

        $manager->format();

        if ($reportType === 'level-2') {
            $manager->aggregate();
        }

        return $manager->raw();
    }

    public function generateFileName($reportType)
    {
        $subFileNameType = [
            'complete' => "current_allocation_report_complete",
            'level-0' => "current_allocation_report_level0",
            'level-1' => "current_allocation_report_level1",
            'level-2' => "current_allocation_report_level2",
        ];
        return $subFileNameType[$reportType];
    }

    public function generateExtension($format)
    {
        $extensionType = [
            'csv' => '.csv',
            'spreadsheet' => '.xlsx'
        ];
        return $extensionType[$format];
    }

    public function generateHeaders($reportType, $debug)
    {
        return AllocationReportHeaders::get($reportType, $debug);
    }
}
