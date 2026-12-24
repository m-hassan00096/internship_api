<?php

namespace App\Helpers;

use Symfony\Component\HttpFoundation\StreamedResponse;

class CsvResponse
{
    /**
     * Stream a UTF-8 CSV file download with formula-injection protection.
     *
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, string|int|float|null>>  $rows
     */
    public static function download(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(static function () use ($headers, $rows): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM ensures Excel opens Arabic characters cleanly.
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, array_map([self::class, 'sanitizeCell'], $headers));

            foreach ($rows as $row) {
                fputcsv($handle, array_map([self::class, 'sanitizeCell'], $row));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private static function sanitizeCell(string|int|float|null $value): string
    {
        if ($value === null) {
            return '';
        }

        $stringValue = (string) $value;

        if ($stringValue !== '' && in_array($stringValue[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$stringValue;
        }

        return $stringValue;
    }
}
