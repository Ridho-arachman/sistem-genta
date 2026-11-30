<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

/**
 * Generate multi-sheet XLSX with simple grouping and styling.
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
        $spreadsheet = new Spreadsheet();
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
            $columns = ['Nama', 'Dapur', 'Area', 'No. Kamera', 'Status', 'Stream Key', 'Terakhir Dicek'];
            foreach ($columns as $colIndex => $colName) {
                $colLetter = self::columnLetter($colIndex + 1);
                $sheet->setCellValue($colLetter . $row, $colName);
            }
            // Style header row: black background, white bold text, border
            $sheet->getStyle('A' . $row . ':' . self::columnLetter(7) . $row)
                ->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFFFF'));
            $sheet->getStyle('A' . $row . ':' . self::columnLetter(7) . $row)
                ->getFill()->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setRGB('FF1A1A1A');
            $sheet->getStyle('A' . $row . ':' . self::columnLetter(7) . $row)
                ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            $row++;

            foreach ($sheetGroup['groups'] as $kecamatanGroup) {
                // Kecamatan header row
                $sheet->mergeCells('A' . $row . ':' . self::columnLetter(7) . $row);
                $sheet->setCellValue('A' . $row, $kecamatanGroup['name']);
                $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFFFF'));
                $sheet->getStyle('A' . $row)->getFill()->setFillType(Fill::FILL_SOLID);
                $sheet->getStyle('A' . $row)->getFill()->getStartColor()->setRGB('FFE50000');
                $sheet->getStyle('A' . $row . ':' . self::columnLetter(7) . $row)
                    ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
                $row++;

                foreach ($kecamatanGroup['groups'] as $dapurGroup) {
                    // Dapur header row
                    $sheet->mergeCells('A' . $row . ':' . self::columnLetter(7) . $row);
                    $sheet->setCellValue('A' . $row, $dapurGroup['name']);
                    $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF000000'));
                    $sheet->getStyle('A' . $row)->getFill()->setFillType(Fill::FILL_SOLID);
                    $sheet->getStyle('A' . $row)->getFill()->getStartColor()->setRGB('FFF8F8F8');
                    $sheet->getStyle('A' . $row . ':' . self::columnLetter(7) . $row)
                        ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
                    $row++;

                    foreach ($dapurGroup['rows'] as $cctvRow) {
                        $values = $cctvRow['values'];
                        $style = $cctvRow['style'] ?? null;

                        foreach ($values as $colIndex => $val) {
                            $colLetter = self::columnLetter($colIndex + 1);
                            $sheet->setCellValue($colLetter . $row, $val);
                            // Border for data cells
                            $sheet->getStyle($colLetter . $row)
                                ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
                        }

                        // Color the status cell
                        $statusCol = self::columnLetter(4);
                        $sheet->getStyle($statusCol . $row)->getFont()->setBold(true);
                        if ($style === 'online') {
                            $sheet->getStyle($statusCol . $row)->getFont()->getColor()->setARGB('FF155724');
                        } elseif ($style === 'offline') {
                            $sheet->getStyle($statusCol . $row)->getFont()->getColor()->setARGB('FF721C24');
                        } elseif ($style === 'maintenance') {
                            $sheet->getStyle($statusCol . $row)->getFont()->getColor()->setARGB('FF856404');
                        }

                        $row++;
                    }
                }
            }

            $sheetIndex++;

            // Auto-fit column width for all columns
            foreach (range('A', 'G') as $col) {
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
}
