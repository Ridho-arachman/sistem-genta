<?php

namespace App\Services;

use ZipArchive;

/**
 * Generate multi-sheet XLSX with simple grouping.
 *
 * Data structure:
 * [
 *   [
 *     'name' => 'KABUPATEN/KOTA A',   // sheet name (max 31 chars)
 *     'groups' => [
 *       [
 *         'name' => 'KECAMATAN X',           // kecamatan header row
 *         'groups' => [
 *           [
 *             'name' => 'DAPUR 1',           // dapur header row
 *             'rows' => [
 *               ['Nama', 'Area', 'No. Kamera', 'Status', 'Stream Key', 'Terakhir Dicek'],
 *               ...
 *             ]
 *           ],
 *           ...
 *         ]
 *       ],
 *       ...
 *     ]
 *   ],
 *   ...
 * ]
 */
class MultiSheetXlsxExport
{
    public static function generate(array $sheetGroups, string $filename = 'export.xlsx'): string
    {
        $sheetsXml = '';
        $workbookSheets = '';
        $contentTypesOverrides = '';
        $workbookRels = '';
        $sheetId = 1;

        foreach ($sheetGroups as $sheetGroup) {
            $sheetName = self::sanitizeSheetName($sheetGroup['name']);
            $sheetRid = 'rId' . ($sheetId + 1);

            $sheetXml = self::buildSheetXml($sheetGroup);
            $sheetFile = 'xl/worksheets/sheet' . $sheetId . '.xml';

            $workbookSheets .= '<sheet name="' . htmlspecialchars($sheetName, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '" sheetId="' . $sheetId . '" r:id="' . $sheetRid . '"/>';
            $contentTypesOverrides .= '<Override PartName="/xl/worksheets/' . $sheetFile . '" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $workbookRels .= '<Relationship Id="' . $sheetRid . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/' . $sheetFile . '"/>';

            $sheetId++;
        }

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . $contentTypesOverrides
            . '</Types>';

        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';

        $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . $workbookRels
            . '</Relationships>';

        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $workbookSheets . '</sheets>'
            . '</workbook>';

        $zip = new ZipArchive;
        $tempFile = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rels);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
        $zip->addFromString('xl/workbook.xml', $workbook);

        $sheetId = 1;
        foreach ($sheetGroups as $sheetGroup) {
            $sheetFile = 'xl/worksheets/sheet' . $sheetId . '.xml';
            $zip->addFromString($sheetFile, self::buildSheetXml($sheetGroup));
            $sheetId++;
        }

        $zip->close();

        $content = file_get_contents($tempFile) ?: '';
        unlink($tempFile);

        return $content;
    }

    private static function buildSheetXml(array $sheetGroup): string
    {
        $rows = [];
        $rowIndex = 1;

        foreach ($sheetGroup['groups'] as $kecamatanGroup) {
            // Kecamatan header row
            $rows[] = self::groupRow($rowIndex++, $kecamatanGroup['name']);

            foreach ($kecamatanGroup['groups'] as $dapurGroup) {
                // Dapur header row
                $rows[] = self::groupRow($rowIndex++, $dapurGroup['name']);

                foreach ($dapurGroup['rows'] as $cctvRow) {
                    $rows[] = self::dataRow($rowIndex++, $cctvRow['values']);
                }
            }
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetData>'
            . implode('', $rows)
            . '</sheetData>'
            . '</worksheet>';
    }

    private static function groupRow(int $rowIndex, string $label): string
    {
        $escaped = htmlspecialchars(self::escapeFormula($label), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $cells = '<c r="A' . $rowIndex . '" t="inlineStr"><is><t xml:space="preserve">' . $escaped . '</t></is></c>';
        return '<row r="' . $rowIndex . '">' . $cells . '</row>';
    }

    private static function dataRow(int $rowIndex, array $values): string
    {
        $cells = '';
        foreach (array_values($values) as $i => $value) {
            $col = self::columnLetter($i + 1);
            $ref = $col . $rowIndex;
            $escaped = htmlspecialchars(self::escapeFormula($value), ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $cells .= '<c r="' . $ref . '" t="inlineStr"><is><t xml:space="preserve">' . $escaped . '</t></is></c>';
        }
        return '<row r="' . $rowIndex . '">' . $cells . '</row>';
    }

    private static function columnLetter(int $index): string
    {
        $letter = '';
        while ($index > 0) {
            $index--;
            $letter = chr(65 + ($index % 26)) . $letter;
            $index = intdiv($index, 26);
        }
        return $letter;
    }

    private static function sanitizeSheetName(string $name): string
    {
        $name = trim($name);
        $name = preg_replace('/[\[\]\\:\?\*\/]/', '', $name);
        return substr($name, 0, 31);
    }

    private static function escapeFormula(string $value): string
    {
        if (is_numeric($value)) {
            return $value;
        }
        return preg_match('/^[=+\-@]/', $value) === 1 ? "'" . $value : $value;
    }
}
