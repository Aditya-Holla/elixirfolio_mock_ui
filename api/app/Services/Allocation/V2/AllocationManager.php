<?php

namespace App\Services\Allocation\V2;

use App\Models\User;
use RuntimeException;

class AllocationManager
{
    private AllocationFetcher $fetcher;
    private AllocationEnricher $enricher;
    private AllocationFormatter $formatter;
    private AllocationExporter $exporter;

    private array $allocations = [];
    private bool $isFormatted = false;

    /**
     * Create a new AllocationManager instance
     *
     * @param bool $realTime Whether to fetch real-time or cached allocations
     * @param string|null $frequency Filter by frequency (daily, weekly, monthly, quarterly)
     * @param bool $debug Include debug information in output
     */
    public function __construct(
        private bool $realTime = false,
        private ?string $frequency = null,
        private bool $debug = true,
        private bool $includePrice = false
    ) {
        $this->fetcher = new AllocationFetcher($this->realTime, $this->frequency);
        $this->enricher = new AllocationEnricher();
        $this->formatter = new AllocationFormatter($this->debug, $this->includePrice);
        $this->exporter = new AllocationExporter();
    }

    /**
     * Get subscribed players for user
     *
     * @param User $user
     * @param array $players [['player_type' => 'value', 'player_id' => 'value']]
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function playerSubscriptions(User $user, array $players = [])
    {
        return $this->fetcher->getSubscriptions($user, $players);
    }

    /**
     * Get allocations (real-time or cached based on constructor)
     *
     * @param User $user
     * @param array $players [['player_type' => 'value', 'player_id' => 'value']]
     * @return self Fluent interface for method chaining
     */
    public function getAllocations(User $user, array $players = []): self
    {
        $this->allocations = $this->fetcher->fetch($user, $players);
        $this->isFormatted = false;
        return $this;
    }

    /**
     * Enrich allocations with additional data
     * This is an optional step - controller decides if enrichment is needed
     *
     * @param string $type 'player_fields', 'ticker_data', or 'all'
     * @return self Fluent interface for method chaining
     * @throws \InvalidArgumentException
     */
    public function enrich(string $type = 'all'): self
    {
        $this->allocations = match ($type) {
            'player_fields' => $this->enricher->addPlayerNames($this->allocations),
            'ticker_data' => $this->enricher->addTickerData($this->allocations),
            'all' => $this->enricher->addAll($this->allocations),
            default => throw new \InvalidArgumentException("Invalid enrich type: {$type}. Use 'player_fields', 'ticker_data', or 'all'")
        };
        return $this;
    }

    /**
     * Expand MTE strategies to show underlying tickers
     * This is an optional step - only needed for 'complete', 'l1', 'l2' reports
     * NOT needed for 'l0' reports
     *
     * @return self Fluent interface for method chaining
     */
    public function expandMteStrategies(): self
    {
        $this->allocations = $this->enricher->expandMteStrategies($this->allocations);
        return $this;
    }

    /**
     * Format allocations to standard structure with ALL fields
     * This must be called before toArray() or download()
     *
     * @return self Fluent interface for method chaining
     */
    public function format(): self
    {
        if (!$this->isFormatted) {
            $this->allocations = $this->formatter->format($this->allocations);
            $this->isFormatted = true;
        }
        return $this;
    }

    /**
     * Format allocations to ticker pivot format
     * Creates a pivot table with players as rows and ticker tags as columns
     * Use this for ticker allocation reports (legacy formatTickerAllocations)
     *
     * Note: This is a special format that doesn't require calling format() first
     * It works directly on raw allocations from getAllocations()
     *
     * @return self Fluent interface for method chaining
     */
    public function formatAsTicker(): self
    {
        $this->allocations = $this->formatter->formatAsTicker($this->allocations);
        $this->isFormatted = true;
        return $this;
    }

    /**
     * Aggregate allocations by player and ticker symbol
     * Groups by player_id + player_name + ticker_symbol and sums scaled_allocation
     *
     * Use this for tier-two (l2) reports after calling format()
     * This matches legacy AllocationService::formatLevelTwoSimpleReportAllocations()
     *
     * Must be called AFTER format() - operates on formatted flat data
     *
     * @return self Fluent interface for method chaining
     * @throws RuntimeException if format() hasn't been called
     */
    public function aggregate(): self
    {
        $this->ensureFormatted();
        $this->allocations = $this->formatter->aggregate($this->allocations);
        return $this;
    }

    /**
     * Get allocations as array (for JSON responses)
     * Headers control which fields to include and how to rename them
     *
     * @param array $headers [['code' => 'field_name', 'label' => 'Display Name']]
     *                       If empty, returns all fields
     * @return array
     * @throws RuntimeException if format() hasn't been called
     */
    public function toArray(array $headers = []): array
    {
        $this->ensureFormatted();

        if (empty($headers)) {
            return $this->allocations;
        }

        return $this->exporter->filter($this->allocations, $headers);
    }

    /**
     * Download allocations as file (Excel or CSV)
     * Headers control which fields to include and how to label them
     * When debug is enabled, includes failed allocation players in a separate section
     *
     * @param array $headers [['code' => 'field_name', 'label' => 'Display Name']]
     * @param string $format 'xlsx' or 'csv'
     * @param string|null $filename Optional custom filename (extension added automatically)
     * @return mixed Stream download response
     * @throws RuntimeException if format() hasn't been called
     */
    public function download(array $headers, string $format = 'xlsx', ?string $filename = null)
    {
        $this->ensureFormatted();

        return $this->exporter->export(
            data: $this->allocations,
            headers: $headers,
            format: $format,
            filename: $filename,
            debug: $this->debug,
            failedPlayers: $this->fetcher->getFailedPlayers()
        );
    }

    /**
     * Download ticker pivot format (special handling)
     * Use this after calling formatAsTicker()
     * No headers needed - ticker tags become columns automatically
     *
     * @param string $format 'xlsx' or 'csv'
     * @param string|null $filename Optional custom filename
     * @return mixed Stream download response
     * @throws RuntimeException if formatAsTicker() hasn't been called
     */
    public function downloadTickerPivot(string $format = 'xlsx', ?string $filename = null)
    {
        $this->ensureFormatted();

        return $this->exporter->exportTickerPivot(
            data: $this->allocations,
            format: $format,
            filename: $filename
        );
    }

    /**
     * Generate a file on disk (for email attachments, background jobs, etc.)
     * Returns the file path and filename for later use
     * When debug is enabled, includes failed allocation players in a separate section
     *
     * @param array $headers [['code' => 'field_name', 'label' => 'Display Name']]
     * @param string $format 'xlsx' or 'csv'
     * @param string|null $filename Optional custom filename (extension added automatically)
     * @return array [$filePath, $fileName]
     * @throws RuntimeException if format() hasn't been called
     */
    public function generateFile(array $headers, string $format = 'csv', ?string $filename = null): array
    {
        $this->ensureFormatted();

        return $this->exporter->generateFile(
            data: $this->allocations,
            headers: $headers,
            format: $format,
            filename: $filename,
            debug: $this->debug,
            failedPlayers: $this->fetcher->getFailedPlayers()
        );
    }

    /**
     * Get raw allocations (before formatting)
     * Useful for debugging or custom processing
     *
     * @return array
     */
    public function raw(): array
    {
        return $this->allocations;
    }

    /**
     * Get failed optimization players (for debugging)
     * Only populated when using real-time fetching for Darwin portfolios
     *
     * @return array
     */
    public function getFailedPlayers(): array
    {
        return $this->fetcher->getFailedPlayers();
    }

    /**
     * Cache Darwin portfolio optimization result
     * This is a utility method for caching optimization results from OptimizeEntityService
     *
     * @param array|null $optimized The optimization result from OptimizeEntityService
     * @param string $playerId Darwin portfolio group ID
     * @return void
     */
    public function cacheDarwinOptimization(?array $optimized, string $playerId): void
    {
        $this->fetcher->cacheDarwinOptimization($optimized, $playerId);
    }

    /**
     * Ensure allocations have been formatted before export
     *
     * @throws RuntimeException
     */
    private function ensureFormatted(): void
    {
        if (!$this->isFormatted) {
            throw new RuntimeException(
                'Allocations must be formatted before export. Call format() first. ' .
                'Example: $manager->getAllocations($user)->format()->toArray()'
            );
        }
    }
}
