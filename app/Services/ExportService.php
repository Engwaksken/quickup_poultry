<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Generic "list" exporter shared by every resource controller (branches, members,
 * birds, donations, expenses, investments, fees, sales, users). Each controller just
 * hands it a title, column headers, and an array of row-arrays.
 */
class ExportService
{
    public function pdfList(string $title, array $headers, iterable $rows, string $filename, string $orientation = 'portrait')
    {
        $pdf = Pdf::loadView('exports.list_pdf', [
            'title' => $title,
            'headers' => $headers,
            'rows' => $rows,
        ])->setPaper('A4', $orientation);

        return $pdf->download($filename);
    }

    /** Route-friendly entry point: $format is "pdf" or "csv". */
    public function list(string $format, string $title, array $headers, iterable $rows, string $basename, string $orientation = 'portrait')
    {
        if ($format === 'csv') {
            return $this->csvList($basename.'.csv', $headers, $rows);
        }

        // Money is passed as floats so it stays numeric in CSV; format it for print.
        $rows = collect($rows)->map(fn ($row) => array_map(fn ($cell) => is_float($cell) ? number_format($cell) : $cell, $row));

        return $this->pdfList($title, $headers, $rows, $basename.'.pdf', $orientation);
    }

    public function csvList(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return $this->csv($filename, (function () use ($headers, $rows) {
            yield $headers;
            yield from $rows;
        })());
    }

    /** Stream rows as a CSV file. Pass [] for a blank line. */
    public function csv(string $filename, iterable $lines): StreamedResponse
    {
        return new StreamedResponse(function () use ($lines) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // lets Excel read accented names correctly

            foreach ($lines as $line) {
                $line ? fputcsv($out, $line, ',', '"', '') : fwrite($out, "\n");
            }

            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }
}
