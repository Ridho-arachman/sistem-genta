<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;

/**
 * Generate multi-sheet XLSX with simple grouping and styling.
 *
 * Data structure (recursive):
 * [
 *   [
 *     'name' => 'SHEET NAME',      // max 31 chars
 *     'groups' => [                // child groups — optional
 *       [
 *         'name' => 'GROUP NAME',
 *         'groups' => [ ... ],     // deeper groups — optional
 *         'rows' => [              // leaf data rows — optional
 *           ['values' => [...], 'style' => null],
 *         ],
 *       ],
 *     ],
 *   ],
 * ]
 *
 * A node with 'groups' renders a group header row then recurses; a node with
 * 'rows' renders data rows. Depth 0 header = red (#E50000) white text;
 * depth >= 1 header = light grey (#F8F8F8) black text. Table header row =
 * black (#1A1A1A) white bold text. Every cell gets a thin border.
 *
 * Columns default to the CCTV set (A–E) so existing CCTV export output is
 * unchanged when $columns is omitted.
 */
class MultiSheetXlsxExport
{
    private static array $defaultColumns = [
        'Area',
        'No. Kamera',
        'Status',
        'Stream Key',
        'Terakhir Dicek',
    ];

    public static function generate(array $sheetGroups, string $filename = 'export.xlsx', ?array $columns = null): string
    {
        $columns = $columns ?? self::$defaultColumns;
        $columnCount = count($columns);
        $lastColumn = self::columnLetter($columnCount);

        $spreadsheet = new Spreadsheet;
        $sheetIndex = 0;

        foreach ($sheetGroups as $sheetGroup) {
            $sheetName = self::sanitizeSheetName($sheetGroup['name']);

            if ($sheetIndex === 0) {
                $sheet = $spreadsheet->getActiveSheet();
                $sheet->setTitle($sheetName);
            } else {
                $sheet = $spreadsheet->createSheet();
                $sheet->setTitle($sheetName);
            }

            $row = 1;

            // Column headers (first row)
            foreach ($columns as $colIndex => $colName) {
                $colLetter = self::columnLetter($colIndex + 1);
                $sheet->setCellValue($colLetter.$row, $colName);
            }
            $headerRange = 'A'.$row.':'.$lastColumn.$row;
            self::styleHeader($sheet, $headerRange);
            $row++;

            foreach ($sheetGroup['groups'] as $group) {
                self::renderNode($sheet, $group, $columns, $lastColumn, $row, 0);
            }

            $sheetIndex++;

            // Auto-fit column width for all columns
            foreach (range('A', $lastColumn) as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            // Freeze top row (header) so it stays visible when scrolling
            $sheet->freezePane('A2');
        }

        // Save to temp file
        $writer = new XlsxWriter($spreadsheet);
        $tempFile = tempnam(sys_get_temp_dir(), 'xlsx');
        $writer->save($tempFile);
        $content = file_get_contents($tempFile) ?: '';
        unlink($tempFile);

        return $content;
    }

    private static function styleHeader($sheet, string $range): void
    {
        $sheet->getStyle($range)
            ->getFont()->setBold(true)->setColor(new Color('FFFFFFFF'));
        $sheet->getStyle($range)
            ->getFill()->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('FF1A1A1A');
        $sheet->getStyle($range)
            ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
    }

    private static function renderNode(
        Worksheet $sheet,
        array $node,
        array $columns,
        string $lastColumn,
        int &$row,
        int $depth
    ): void {
        $range = 'A'.$row.':'.$lastColumn.$row;
        $isKecamatan = $depth === 0;

        $sheet->mergeCells($range);
        $sheet->setCellValue('A'.$row, $node['name']);
        $sheet->getStyle('A'.$row)
            ->getFont()->setBold(true)
            ->setColor(new Color($isKecamatan ? 'FFFFFFFF' : 'FF000000'));
        $sheet->getStyle('A'.$row)
            ->getFill()->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB($isKecamatan ? 'FFE50000' : 'FFF8F8F8');
        $sheet->getStyle($range)
            ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $row++;

        if (isset($node['groups'])) {
            foreach ($node['groups'] as $child) {
                self::renderNode($sheet, $child, $columns, $lastColumn, $row, $depth + 1);
            }
        } elseif (isset($node['rows'])) {
            foreach ($node['rows'] as $dataRow) {
                $values = $dataRow['values'] ?? [];
                foreach ($values as $colIndex => $val) {
                    $colLetter = self::columnLetter($colIndex + 1);
                    $sheet->setCellValue($colLetter.$row, $val);
                    $sheet->getStyle($colLetter.$row)
                        ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
                }
                $row++;
            }
        }
    }

    private static function columnLetter(int $index): string
    {
        $letter = '';
        while ($index > 0) {
            $index--;
            $letter = chr(65 + ($index % 26)).$letter;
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
}
