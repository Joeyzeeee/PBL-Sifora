<?php

namespace App\Support;

/** Small, dependency-free PDF renderer for text-only SIFORA documents. */
final class SimplePdf
{
    /** @param array<string, mixed> $data */
    public static function renderInvoice(array $data): string
    {
        return OfficialPdf::invoice($data);
    }

    /** @param array<string, mixed> $data */
    public static function renderPermit(array $data): string
    {
        return OfficialPdf::permit($data);
    }

    /** @param array<string, mixed> $data */
    public static function renderApplicationForm(array $data): string
    {
        return OfficialPdf::applicationForm($data);
    }

    /** @param array<string, mixed> $data */
    public static function renderResponsibilityStatement(array $data): string
    {
        return OfficialPdf::responsibilityStatement($data);
    }

    /** @param array<string, mixed> $data */
    public static function renderScheduleAttachment(array $data): string
    {
        return OfficialPdf::scheduleAttachment($data);
    }

    /** @param list<string> $lines */
    public static function render(string $title, array $lines): string
    {
        $content = "0.12 0.22 0.4 rg\nBT /F1 18 Tf 48 788 Td (".self::escape($title).") Tj ET\n";
        $content .= "0.16 0.37 0.7 RG 48 774 m 547 774 l S\n0.15 0.2 0.3 rg\n";
        $y = 748;

        foreach ($lines as $line) {
            foreach (self::wrap($line) as $wrapped) {
                if ($y < 55) {
                    break 2;
                }
                $content .= "BT /F1 11 Tf 48 {$y} Td (".self::escape($wrapped).") Tj ET\n";
                $y -= $wrapped === '' ? 12 : 19;
            }
        }

        $content .= "0.45 0.51 0.6 rg BT /F1 9 Tf 48 38 Td (SIFORA - Politeknik Negeri Malang) Tj ET\n";
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Length '.strlen($content)." >>\nstream\n{$content}endstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n{$object}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf('%010d 00000 n ', $offset)."\n";
        }

        return $pdf."trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }

    /** @return list<string> */
    private static function wrap(string $line): array
    {
        if ($line === '') {
            return [''];
        }

        return explode("\n", wordwrap($line, 84, "\n", true));
    }

    private static function escape(string $value): string
    {
        $latin = iconv('UTF-8', 'Windows-1252//TRANSLIT', $value) ?: $value;

        return str_replace(["\\", '(', ')', "\r", "\n"], ["\\\\", '\\(', '\\)', '', ' '], $latin);
    }
}
