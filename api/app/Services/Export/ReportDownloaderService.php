<?php

namespace App\Services\Export;

use Spatie\SimpleExcel\SimpleExcelWriter;

class ReportDownloaderService
{
    /**
     * Export report to browser download
     *
     * @param array $data The data to export
     * @param array $headers Header configuration [['code' => 'data-column-name', 'label' => 'replace-column-name']]
     *                       If empty, will use data keys as headers
     * @param string $filename Filename without extension (prefix for the report)
     * @param string $format File format/extension ('xlsx' or 'csv')
     * @return mixed Stream download response
     */
    public function download(
        array $data,
        array $headers,
        string $filename,
        string $format = 'xlsx'
    ) {
        $writer = $this->processReport($data, $headers, $filename, $format, 'download');
        return $writer->toBrowser();
    }

    public function processReport(
        $data,
        $headers,
        $filename,
        $format,
        $action
    ) {
        $filename = $this->generateFilename($filename, $format);

        // If headers is empty, generate from data keys
        if (empty($headers) && !empty($data)) {
            $headers = $this->generateHeadersFromData($data);
        }

        // Filter data by headers and map column names
        $filtered = $this->filterAndMapData($data, $headers);
        if ($action === 'download') {
            $writer = SimpleExcelWriter::streamDownload($filename);
        }

        if ($action === 'save-to-file') {
            $filePath = storage_path('app/temp/' . $filename);
            // Ensure temp directory exists
            if (!file_exists(dirname($filePath))) {
                mkdir(dirname($filePath), 0755, true);
            }
            $writer = SimpleExcelWriter::create($filePath);
        }

        // Add header row using labels
        if (!empty($headers)) {
            $headerLabels = collect($headers)->pluck('label')->toArray();
            $writer->addHeader($headerLabels);
        }

        // Add data rows
        foreach ($filtered as $row) {
            $writer->addRow(array_values($row));
        }

        if ($action === 'save-to-file') {
            $writer->close();
            return [$filePath, $filename];
        }

        return $writer;
    }

    public function save(
        array $data,
        array $headers,
        ?string $filename,
        string $format = 'csv',
    ) {
        return $this->processReport($data, $headers, $filename, $format, 'save-to-file');

    }

    /**
     * Filter data by headers and map column names to labels
     *
     * @param array $data The raw data
     * @param array $headers Header configuration [['code' => 'field', 'label' => 'Display']]
     * @return array Filtered and mapped data
     */
    public function filterAndMapData(array $data, array $headers): array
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
     * Generate headers from data keys
     * Uses the first row's keys as both code and label
     *
     * @param array $data The data array
     * @return array Header configuration
     */
    private function generateHeadersFromData(array $data): array
    {
        $firstRow = reset($data);

        if (!is_array($firstRow)) {
            return [];
        }

        return collect(array_keys($firstRow))
            ->map(fn($key) => [
                'code' => $key,
                'label' => $key
            ])
            ->toArray();
    }

    /**
     * Generate filename with timestamp
     *
     * @param string $prefix Filename prefix
     * @param string $extension File extension
     * @return string Generated filename
     */
    private function generateFilename(string $prefix, string $extension): string
    {
        // Remove extension from prefix if provided
        $prefix = preg_replace('/\.(xlsx|csv)$/i', '', $prefix);

        // Remove extension from extension parameter if it starts with a dot
        $extension = ltrim($extension, '.');

        return $prefix . '_' . now()->format('Y_m_d_H_i_s') . '.' . $extension;
    }
}
