<?php

namespace App\Services;

use ZipArchive;

/**
 * Generate multi-sheet XLSX with styled group headers.
 *
 * Data structure:
 * [
 *   [
 *     'name' => 'KABUPATEN/KOTA A',   // sheet name (max 31 chars)
 *     'groups' => [
 *       [
 *         'name' => 'KECAMATAN X',           // kecamatan header
 *         'groups' => [
 *           [
 *             'name' => 'DAPUR 1',           // dapur header
 *             'rows' => [
 *               ['values' => [...], 'style' => 'online'],   // 'online'|'offline'|'maintenance'|null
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
        $workbookSheets = '';
        $contentTypesOverrides = '';
        $workbookRels = '';
        $sheetId = 1;

        foreach ($sheetGroups as $sheetGroup) {
            $sheetName = self::sanitizeSheetName($sheetGroup['name']);
            $sheetRid = 'rId' . ($sheetId + 1); // rId1 is workbook

            $sheetXml = self::buildSheetXml($sheetGroup);
            $sheetFile = 'xl/worksheets/sheet' . $sheetId . '.xml';

            $workbookSheets .= '<sheet name="' . htmlspecialchars($sheetName, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '" sheetId="' . $sheetId . '" r:id="' . $sheetRid . '"/>';
            $contentTypesOverrides .= '<Override PartName="/xl/worksheets/' . $sheetFile . '" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $workbookRels .= '<Relationship Id="' . $sheetRid . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/' . $sheetFile . '"/>';

            $sheetId++;
        }

        $stylesXml = self::buildStylesXml();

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
            . '<workbookPr showObjects="all"/>'
            . '<sheets count="' . count($sheetGroups) . '">' . $workbookSheets . '</sheets>'
            . '<calcPr calcId="124519" fullCalcOnLoad="1"/>'
            . '</workbook>';

        $zip = new ZipArchive;
        $tempFile = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rels);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
        $zip->addFromString('xl/workbook.xml', $workbook);
        $zip->addFromString('xl/styles.xml', $stylesXml);

        // Add individual sheet files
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

        // Column headers
        $columns = ['Nama', 'Dapur', 'Area', 'No. Kamera', 'Status', 'Stream Key', 'Terakhir Dicek'];
        $rows[] = self::headerRow($rowIndex++, $columns, 'header');

        foreach ($sheetGroup['groups'] as $kecamatanGroup) {
            // Kecamatan header row (merged)
            $rows[] = self::groupRow($rowIndex++, $kecamatanGroup['name'], count($columns), 'kecamatan');

            foreach ($kecamatanGroup['groups'] as $dapurGroup) {
                // Dapur header row (merged)
                $rows[] = self::groupRow($rowIndex++, $dapurGroup['name'], count($columns), 'dapur');

                foreach ($dapurGroup['rows'] as $cctvRow) {
                    $style = $cctvRow['style'] ?? null;
                    $rows[] = self::dataRow($rowIndex++, $cctvRow['values'], $style);
                }
            }
        }

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetData>'
            . implode('', $rows)
            . '</sheetData>'
            . '</worksheet>';

        return $sheetXml;
    }

    private static function headerRow(int $rowIndex, array $values, string $style = 'header'): string
    {
        $cells = '';
        foreach (array_values($values) as $i => $value) {
            $col = self::columnLetter($i + 1);
            $ref = $col . $rowIndex;
            $escaped = htmlspecialchars(self::escapeFormula($value), ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $cells .= '<c r="' . $ref . '" s="' . self::styleId($style) . '" t="inlineStr"><is><t xml:space="preserve">' . $escaped . '</t></is></c>';
        }
        return '<row r="' . $rowIndex . '">' . $cells . '</row>';
    }

    private static function groupRow(int $rowIndex, string $label, int $colCount, string $style): string
    {
        // First cell contains the label, rest are empty but styled
        $cells = '';
        $escaped = htmlspecialchars(self::escapeFormula($label), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $cells .= '<c r="A' . $rowIndex . '" s="' . self::styleId($style) . '" t="inlineStr"><is><t xml:space="preserve">' . $escaped . '</t></is></c>';

        for ($i = 1; $i < $colCount; $i++) {
            $col = self::columnLetter($i + 1);
            $ref = $col . $rowIndex;
            $cells .= '<c r="' . $ref . '" s="' . self::styleId($style) . '" t="inlineStr"><is><t></t></is></c>';
        }

        $rowXml = '<row r="' . $rowIndex . '">' . $cells . '</row>';

        // Add merge cell
        $lastCol = self::columnLetter($colCount);
        $mergeXml = '<mergeCells count="1"><mergeCell ref="A' . $rowIndex . ':' . $lastCol . $rowIndex . '"/></mergeCells>';

        return $rowXml . $mergeXml;
    }

    private static function dataRow(int $rowIndex, array $values, ?string $style = null): string
    {
        $cells = '';
        foreach (array_values($values) as $i => $value) {
            $col = self::columnLetter($i + 1);
            $ref = $col . $rowIndex;
            $escaped = htmlspecialchars(self::escapeFormula($value), ENT_XML1 | ENT_QUOTES, 'UTF-8');

            $styleId = self::styleId($style === null ? 'default' : $style);
            $cells .= '<c r="' . $ref . '" s="' . $styleId . '" t="inlineStr"><is><t xml:space="preserve">' . $escaped . '</t></is></c>';
        }
        return '<row r="' . $rowIndex . '">' . $cells . '</row>';
    }

    private static function styleId(string $style): string
    {
        $map = [
            'default'   => '0',
            'header'    => '1',
            'kecamatan' => '2',
            'dapur'     => '3',
            'online'    => '4',
            'offline'   => '5',
            'maintenance' => '6',
        ];

        return $map[$style] ?? '0';
    }

    private static function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts>'
            . '<font><sz val="10"/><color rgb="FF000000"/><name val="Arial"/></font>'                                          // 0: default
            . '<font><sz val="10"/><b/><color rgb="FFFFFFFF"/><name val="Arial"/></font>'                                       // 1: header white bold
            . '<font><sz val="10"/><b/><color rgb="FFFFFFFF"/><name val="Arial"/></font>'                                       // 2: kecamatan header
            . '<font><sz val="10"/><b/><color rgb="FFB20000"/><name val="Arial"/></font>'                                       // 3: dapur header (dark red)
            . '<font><sz val="10"/><color rgb="FF155724"/><name val="Arial"/></font>'                                           // 4: status online
            . '<font><sz val="10"/><color rgb="FF721C24"/><name val="Arial"/></font>'                                           // 5: status offline
            . '<font><sz val="10"/><color rgb="FF856404"/><name val="Arial"/></font>'                                           // 6: status maintenance
            . '</fonts>'
            . '<fills>'
            . '<fill><patternFill patternType="none"/></fill>'                                                               // 0: none
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1A1A1A"/></patternFill></fill>'                         // 1: kabupaten header dark
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE50000"/></patternFill></fill>'                             // 2: kecamatan header red
            . '<fill><patternFill patternType="solid"><fgColor="FFF8F8F8"/></patternFill></fill>'                             // 3: dapur header light gray
            . '</fills>'
            . '<borders><border/></borders>'                                                                                  // 0: none
            . '<cellStyleXfs count="1"><xf cellStyleXfId="0" borderId="0" fillId="0" fontId="0"/></cellStyleXfs>'
            . '<cellXfs count="7">'
            . '<xf cellStyleXfId="0" borderId="0" fillId="0" fontId="0"/>'                                                   // 0: default
            . '<xf cellStyleXfId="0" borderId="0" fillId="1" fontId="1" applyFill="1" applyFont="1"/>'                       // 1: kabupaten header
            . '<xf cellStyleXfId="0" borderId="0" fillId="2" fontId="2" applyFill="1" applyFont="1"/>'                       // 2: kecamatan header
            . '<xf cellStyleXfId="0" borderId="0" fillId="3" fontId="3" applyFill="1" applyFont="1"/>'                       // 3: dapur header
            . '<xf cellStyleXfId="0" borderId="0" fillId="0" fontId="4" applyFont="1"/>'                                     // 4: status online
            . '<xf cellStyleXfId="0" borderId="0" fillId="0" fontId="5" applyFont="1"/>'                                     // 5: status offline
            . '<xf cellStyleXfId="0" borderId="0" fillId="0" fontId="6" applyFont="1"/>'                                     // 6: status maintenance
            . '</cellXfs>'
            . '</styleSheet>';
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
        $name = preg_replace('/[\[\]\:\\\?\*\/]/', '', $name);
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
