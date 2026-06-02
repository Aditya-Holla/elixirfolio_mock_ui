<?php

namespace App\Services\Allocation\V2;

use Spatie\SimpleExcel\SimpleExcelWriter;
use App\Services\MirrorTrading\MirrorTradingService;

class AllocationExporter
{
    /**
     * Filter data by headers (for JSON responses)
     *
     * @param array $data
     * @param array $headers [['code' => 'field', 'label' => 'Display']]
     * @return array
     */
    public function filter(array $data, array $headers): array
    {
        if (empty($headers)) {
            return $data;
        }

        $fields = collect($headers)->pluck('code')->toArray();
        $labelMap = collect($headers)->pluck('label', 'code')->toArray();

        return collect($data)->map(function ($row) use ($fields, $labelMap) {
            $filtered = [];
            foreach ($fields as $field) {
                if (array_key_exists($field, $row)) {
                    $key = $labelMap[$field] ?? $field;
                    $filtered[$key] = $row[$field];
                }
            }
            return $filtered;
        })->toArray();
    }

    /**
     * Export data to file (Excel or CSV)
     *
     * @param array $data
     * @param array $headers [['code' => 'field', 'label' => 'Display']]
     * @param string $format 'xlsx' or 'csv'
     * @param string|null $filename
     * @param bool $debug Include failed allocations section
     * @param array $failedPlayers Failed optimization players
     * @return mixed
     */
    public function export(
        array $data,
        array $headers,
        string $format = 'xlsx',
        ?string $filename = null,
        bool $debug = false,
        array $failedPlayers = []
    ) {
        $filename = $filename ?? $this->generateFilename($format);

        // Ensure filename has correct extension
        if (!str_ends_with($filename, '.' . $format)) {
            $filename .= '.' . $format;
        }

        // Filter data by headers
        $filtered = $this->filter($data, $headers);

        $writer = SimpleExcelWriter::streamDownload($filename);

        // Add header row (use labels)
        if (!empty($headers)) {
            $headerLabels = collect($headers)->pluck('label')->toArray();
            $writer->addHeader($headerLabels);
        }

        // Add data rows
        foreach ($filtered as $row) {
            $writer->addRow(array_values($row));
        }

        // Add failed allocations section if debug mode is enabled
        if ($debug && !empty($failedPlayers)) {
            $writer = $this->addFailedAllocationPlayers($writer, $failedPlayers);
        }

        return $writer->toBrowser();
    }

    /**
     * Generate a file on disk (for email attachments, etc.)
     *
     * @param array $data
     * @param array $headers [['code' => 'field', 'label' => 'Display']]
     * @param string $format 'xlsx' or 'csv'
     * @param string|null $filename
     * @param bool $debug Include failed allocations section
     * @param array $failedPlayers Failed optimization players
     * @return array [$filePath, $fileName]
     */
    public function generateFile(
        array $data,
        array $headers,
        string $format = 'csv',
        ?string $filename = null,
        bool $debug = false,
        array $failedPlayers = []
    ): array {
        $filename = $filename ?? $this->generateFilename($format);

        // Ensure filename has correct extension
        if (!str_ends_with($filename, '.' . $format)) {
            $filename .= '.' . $format;
        }

        $filePath = storage_path('app/temp/' . $filename);

        // Ensure temp directory exists
        if (!file_exists(dirname($filePath))) {
            mkdir(dirname($filePath), 0755, true);
        }

        // Filter data by headers
        $filtered = $this->filter($data, $headers);

        $writer = SimpleExcelWriter::create($filePath);

        // Add header row (use labels)
        if (!empty($headers)) {
            $headerLabels = collect($headers)->pluck('label')->toArray();
            $writer->addHeader($headerLabels);
        }

        // Add data rows
        foreach ($filtered as $row) {
            $writer->addRow(array_values($row));
        }

        // Add failed allocations section if debug mode is enabled
        if ($debug && !empty($failedPlayers)) {
            $writer = $this->addFailedAllocationPlayers($writer, $failedPlayers);
        }

        $writer->close();

        return [$filePath, $filename];
    }

    /**
     * Export ticker pivot format (special handling without headers)
     * The data is already in the correct format with ticker tags as columns
     * SimpleExcelWriter will automatically use array keys as column headers
     *
     * @param array $data Ticker-formatted data
     * @param string $format 'xlsx' or 'csv'
     * @param string|null $filename
     * @return mixed Stream download response
     */
    public function exportTickerPivot(
        array $data,
        string $format = 'xlsx',
        ?string $filename = null
    ) {
        $filename = $filename ?? $this->generateTickerFilename($format);

        // Ensure filename has correct extension
        if (!str_ends_with($filename, '.' . $format)) {
            $filename .= '.' . $format;
        }

        $writer = SimpleExcelWriter::streamDownload($filename);

        // Write rows directly - SimpleExcelWriter uses array keys as headers
        collect($data)->each(fn($row) => $writer->addRow($row));

        return $writer->toBrowser();
    }

    /**
     * Generate default filename with timestamp
     *
     * @param string $extension
     * @return string
     */
    private function generateFilename(string $extension): string
    {
        return 'allocations_' . now()->format('Y_m_d_H_i_s') . '.' . $extension;
    }

    /**
     * Generate ticker-specific filename with timestamp
     *
     * @param string $extension
     * @return string
     */
    private function generateTickerFilename(string $extension): string
    {
        return 'tickers_player_allocations_' . now()->format('Y_m_d_H_i_s') . '.' . $extension;
    }

    /**
     * Add failed allocation players section to the export
     * Appends a "Failed optimizations" section with player details and error status
     *
     * @param SimpleExcelWriter $writer
     * @param array $failedPlayers [['id' => 'player_id', 'type' => 'player_type', 'status' => 'error message']]
     * @return SimpleExcelWriter
     */
    private function addFailedAllocationPlayers(SimpleExcelWriter $writer, array $failedPlayers): SimpleExcelWriter
    {
        // Add blank row separator
        $writer->addRow([]);

        // Add section title
        $writer->addRow(['Failed optimizations']);

        // Add column headers for failed players section
        $writer->addHeader(['id', 'player', 'name', 'status']);

        $mirrorTradingService = new MirrorTradingService();

        // Group failed players by type to batch fetch player names
        $players = collect($failedPlayers)
            ->groupBy('type')
            ->flatMap(function ($players, $type) use ($mirrorTradingService) {
                $ids = $players->pluck('id')->toArray();

                try {
                    $playersWithName = $mirrorTradingService->getPlayersFields($type, $ids);

                    return collect($playersWithName)->map(fn($player) => [
                        'id' => $player['id'],
                        'name' => $player['name'],
                        'type' => $type,
                    ]);
                } catch (\Exception $e) {
                    // If fetching names fails, return without names
                    logger()->warning("Failed to fetch player names for failed allocations: " . $e->getMessage());
                    return $players->map(fn($player) => [
                        'id' => $player['id'],
                        'name' => 'Unknown',
                        'type' => $type,
                    ]);
                }
            })
            ->map(function ($player) use ($failedPlayers) {
                // Find the status for this player
                $status = collect($failedPlayers)
                    ->firstWhere(fn($fp) => $fp['id'] === $player['id'] && $fp['type'] === $player['type'])['status'] ?? 'Unknown error';

                return [
                    $player['id'],
                    $player['type'],
                    $player['name'],
                    $status,
                ];
            });

        // Add failed player rows
        $players->each(fn($row) => $writer->addRow($row));

        return $writer;
    }
}
