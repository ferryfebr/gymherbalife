<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\StreamedResponse;

class CsvExporter
{
    /**
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, mixed>>  $rows
     */
    public function stream(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $output = fopen('php://output', 'w');

            if ($output === false) {
                return;
            }

            fwrite($output, "\xEF\xBB\xBF");

            fputcsv(
                $output,
                array_map(fn ($value) => $this->sanitize($value), $headers),
                ',',
                '"',
                '',
                "\r\n"
            );

            foreach ($rows as $row) {
                fputcsv(
                    $output,
                    array_map(fn ($value) => $this->sanitize($value), $row),
                    ',',
                    '"',
                    '',
                    "\r\n"
                );
            }

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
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
}
