<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\StreamedResponse;

class CsvExporter
{
    /**
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, mixed>>  $rows
     * @param  array{
     *     title?: string|null,
     *     meta?: array<string, mixed>,
     *     totals_label?: string,
     *     totals?: array<int, mixed>|callable|null,
     *     footer?: string|null,
     *     delimiter?: string
     * }  $options
     */
    public function stream(string $filename, array $headers, iterable $rows, array $options = []): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows, $options) {
            $output = fopen('php://output', 'w');

            if ($output === false) {
                return;
            }

            $delimiter = $options['delimiter'] ?? ';';
            $columnCount = count($headers);

            fwrite($output, "\xEF\xBB\xBF");

            $title = trim((string) ($options['title'] ?? ''));

            if ($title !== '') {
                $this->writeRow($output, [$title], $delimiter);
            }

            foreach (($options['meta'] ?? []) as $label => $value) {
                if ($value === null || trim((string) $value) === '') {
                    continue;
                }

                $this->writeRow($output, [$label, (string) $value], $delimiter);
            }

            if ($title !== '' || ($options['meta'] ?? []) !== []) {
                fwrite($output, "\r\n");
            }

            $this->writeRow($output, $headers, $delimiter);

            foreach ($rows as $row) {
                $this->writeRow($output, $row, $delimiter);
            }

            $totals = $options['totals'] ?? null;

            if (is_callable($totals)) {
                $totals = $totals();
            }

            if (is_array($totals) && $totals !== []) {
                fwrite($output, "\r\n");

                $label = (string) ($options['totals_label'] ?? 'TOTAL');

                if (! isset($totals[0]) || trim((string) $totals[0]) === '') {
                    $totals = array_merge([$label], array_values($totals));
                }

                $this->writeRow($output, array_pad(array_slice($totals, 0, $columnCount), $columnCount, ''), $delimiter);
            }

            $footer = trim((string) ($options['footer'] ?? ''));

            if ($footer !== '') {
                fwrite($output, "\r\n");
                $this->writeRow($output, [$footer], $delimiter);
            }

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function rupiah(mixed $value): string
    {
        if ($value === null || $value === '' || $value === '-') {
            return '-';
        }

        if (! is_numeric($value)) {
            return (string) $value;
        }

        $amount = (int) $value;

        return ($amount < 0 ? 'Rp -' : 'Rp ').number_format(abs($amount), 0, ',', '.');
    }

    public function sanitize(mixed $value): mixed
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (! is_string($value)) {
            return $value;
        }

        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            $value = "'".$value;
        }

        // Satu baris per data agar file CSV tetap rapi saat dibuka di Excel.
        return trim(str_replace(["\r\n", "\r", "\n"], ' ', $value));
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function writeRow($output, array $row, string $delimiter): void
    {
        $encoded = array_map(function ($value) use ($delimiter) {
            $value = (string) ($this->sanitize($value) ?? '');

            if (str_contains($value, $delimiter) || str_contains($value, '"') || str_contains($value, "\n") || str_contains($value, "\r")) {
                return '"'.str_replace('"', '""', $value).'"';
            }

            return $value;
        }, $row);

        fwrite($output, implode($delimiter, $encoded)."\r\n");
    }
}
