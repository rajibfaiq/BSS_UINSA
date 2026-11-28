<?php

namespace App\Services;

use ZipArchive;

class SpreadsheetService
{
    /**
     * Parse CSV or XLSX file into array of rows (each row is indexed array of string cells).
     */
    public static function parseFile(string $path, string $extension): array
    {
        $ext = strtolower($extension);
        if ($ext === 'csv') {
            return static::parseCsv($path);
        }
        if ($ext === 'xlsx') {
            return static::parseXlsx($path);
        }

        throw new \InvalidArgumentException('Format file harus CSV atau XLSX.');
    }

    protected static function parseCsv(string $path): array
    {
        $rows = [];
        $handle = fopen($path, 'rb');
        if (! $handle) {
            throw new \RuntimeException('Gagal membaca file CSV.');
        }

        // Detect delimiter (comma or semicolon) from first line
        $firstLine = fgets($handle);
        rewind($handle);
        $delimiter = ($firstLine !== false && substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';

        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            if (count($data) === 1 && ($data[0] === null || trim((string) $data[0]) === '')) {
                continue;
            }
            // Strip UTF-8 BOM from first cell
            if (empty($rows) && isset($data[0])) {
                $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $data[0]);
            }
            $rows[] = array_map(fn ($v) => trim((string) $v), $data);
        }
        fclose($handle);

        return $rows;
    }

    protected static function parseXlsx(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('File XLSX tidak valid atau rusak.');
        }

        $sharedStrings = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml !== false) {
            $sx = @simplexml_load_string($ssXml);
            if ($sx !== false) {
                foreach ($sx->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } else {
                        $text = '';
                        foreach ($si->r as $r) {
                            $text .= (string) $r->t;
                        }
                        $sharedStrings[] = $text;
                    }
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            throw new \RuntimeException('Worksheet sheet1.xml tidak ditemukan pada file XLSX.');
        }

        $sheet = @simplexml_load_string($sheetXml);
        if ($sheet === false || ! isset($sheet->sheetData)) {
            throw new \RuntimeException('Struktur XML pada file XLSX tidak valid.');
        }

        $rows = [];
        foreach ($sheet->sheetData->row as $rowNode) {
            $row = [];
            foreach ($rowNode->c as $cell) {
                $ref = (string) $cell['r'];
                $colIndex = static::columnRefToIndex($ref);
                $type = (string) $cell['t'];
                $val = '';

                if ($type === 's') {
                    $idx = (int) $cell->v;
                    $val = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = (string) ($cell->is->t ?? '');
                } else {
                    $val = (string) ($cell->v ?? '');
                }

                while (count($row) < $colIndex) {
                    $row[] = '';
                }
                $row[$colIndex] = trim($val);
            }
            if (array_filter($row, fn ($c) => $c !== '')) {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    protected static function columnRefToIndex(string $ref): int
    {
        $letters = preg_replace('/[^A-Z]/', '', strtoupper($ref));
        $index = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }
        return max(0, $index - 1);
    }

    /**
     * Generate a valid multi-sheet XLSX binary string using ZipArchive + OpenXML.
     *
     * @param array<int, array{title: string, headers: array<int, string>, rows: array<int, array<int, string|int|float>>}> $sheets
     */
    public static function generateXlsx(array $sheets): string
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'bss_xlsx_');
        if ($tmpFile === false) {
            throw new \RuntimeException('Gagal membuat file sementara XLSX.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
            throw new \RuntimeException('Gagal menginisialisasi arsip XLSX.');
        }

        $sheetOverrides = '';
        $workbookSheets = '';
        $workbookRels = '';

        foreach ($sheets as $idx => $sheet) {
            $num = $idx + 1;
            $safeTitle = htmlspecialchars(mb_substr($sheet['title'], 0, 31), ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $sheetOverrides .= '<Override PartName="/xl/worksheets/sheet' . $num . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $workbookSheets .= '<sheet name="' . $safeTitle . '" sheetId="' . $num . '" r:id="rId' . $num . '"/>';
            $workbookRels .= '<Relationship Id="rId' . $num . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $num . '.xml"/>';

            $zip->addFromString("xl/worksheets/sheet{$num}.xml", static::buildSheetXml($sheet['headers'], $sheet['rows']));
        }

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . $sheetOverrides
            . '</Types>';

        $rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';

        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $workbookSheets . '</sheets>'
            . '</workbook>';

        $wbRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $workbookRels
            . '</Relationships>';

        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rootRels);
        $zip->addFromString('xl/workbook.xml', $workbook);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRels);
        $zip->close();

        $binary = file_get_contents($tmpFile);
        @unlink($tmpFile);

        if ($binary === false) {
            throw new \RuntimeException('Gagal membaca output XLSX.');
        }

        return $binary;
    }

    protected static function buildSheetXml(array $headers, array $rows): string
    {
        $allRows = array_merge([$headers], $rows);
        $xmlRows = '';

        foreach ($allRows as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $xmlRows .= '<row r="' . $rowNum . '">';
            foreach (array_values($row) as $cIdx => $val) {
                $col = static::indexToColumn($cIdx) . $rowNum;
                if (is_int($val) || is_float($val)) {
                    $xmlRows .= '<c r="' . $col . '"><v>' . $val . '</v></c>';
                } else {
                    $escaped = htmlspecialchars((string) $val, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $xmlRows .= '<c r="' . $col . '" t="inlineStr"><is><t>' . $escaped . '</t></is></c>';
                }
            }
            $xmlRows .= '</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetData>' . $xmlRows . '</sheetData>'
            . '</worksheet>';
    }

    protected static function indexToColumn(int $index): string
    {
        $col = '';
        $index++;
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $col = chr(65 + $mod) . $col;
            $index = (int) (($index - $mod) / 26);
        }
        return $col;
    }
}

