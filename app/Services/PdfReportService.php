<?php

namespace App\Services;

class PdfReportService
{
    /**
     * Generate a clean, valid multi-page PDF 1.4 document with Helvetica fonts.
     *
     * @param string $title
     * @param string $subtitle
     * @param array<int, array{heading: string, lines: array<int, string>}> $sections
     */
    public static function generate(string $title, string $subtitle, array $sections): string
    {
        $pageWidth = 595.28;  // A4 pt
        $pageHeight = 841.89;
        $marginX = 40;
        $yStart = 790;
        $yMin = 50;

        $pagesContent = [];
        $currentStream = '';
        $y = $yStart;

        $addPage = function () use (&$pagesContent, &$currentStream, &$y, $yStart) {
            if ($currentStream !== '') {
                $pagesContent[] = $currentStream;
            }
            $currentStream = '';
            $y = $yStart;
        };

        $drawText = function (float $x, float $yPos, string $text, string $font = 'F2', int $size = 10) use (&$currentStream) {
            $clean = static::escapePdfText($text);
            $currentStream .= sprintf("BT /%s %d Tf %.2f %.2f Td (%s) Tj ET\n", $font, $size, $x, $yPos, $clean);
        };

        $drawLine = function (float $yPos) use (&$currentStream, $marginX, $pageWidth) {
            $currentStream .= sprintf("0.8 w %.2f %.2f m %.2f %.2f l S\n", $marginX, $yPos, $pageWidth - $marginX, $yPos);
        };

        // Header
        $drawText($marginX, $y, $title, 'F2', 14);
        $y -= 18;
        $drawText($marginX, $y, $subtitle, 'F1', 9);
        $y -= 10;
        $drawLine($y);
        $y -= 18;

        foreach ($sections as $section) {
            if ($y < $yMin + 40) {
                $addPage();
            }
            $drawText($marginX, $y, $section['heading'], 'F2', 11);
            $y -= 16;

            foreach ($section['lines'] as $line) {
                foreach (static::wrapLine($line, 92) as $wrapped) {
                    if ($y < $yMin) {
                        $addPage();
                    }
                    $drawText($marginX, $y, $wrapped, 'F3', 8);
                    $y -= 12;
                }
            }
            $y -= 10;
        }

        if ($currentStream !== '') {
            $pagesContent[] = $currentStream;
        }
        if (empty($pagesContent)) {
            $pagesContent[] = "BT /F1 10 Tf 40 780 Td (Tidak ada data) Tj ET\n";
        }

        // Assemble PDF objects
        $objects = [];
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>";
        $objects[5] = "<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>";

        $pageIds = [];
        $nextId = 6;
        foreach ($pagesContent as $stream) {
            $contentId = $nextId++;
            $pageId = $nextId++;
            $objects[$contentId] = "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream";
            $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Resources << /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R >> >> /Contents {$contentId} 0 R >>";
            $pageIds[] = "{$pageId} 0 R";
        }

        $objects[2] = "<< /Type /Pages /Kids [" . implode(' ', $pageIds) . "] /Count " . count($pageIds) . " >>";
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefPos = strlen($pdf);
        $totalObjs = count($objects) + 1;
        $pdf .= "xref\n0 {$totalObjs}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < $totalObjs; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$totalObjs} /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";

        return $pdf;
    }

    protected static function escapePdfText(string $text): string
    {
        $ascii = iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $text);
        if ($ascii === false) {
            $ascii = preg_replace('/[^\x20-\x7E]/', '?', $text);
        }
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
    }

    protected static function wrapLine(string $line, int $width): array
    {
        if (mb_strlen($line) <= $width) {
            return [$line];
        }
        return explode("\n", wordwrap($line, $width, "\n", true));
    }
}

