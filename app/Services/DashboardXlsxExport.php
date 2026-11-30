<?php
declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;

final class DashboardXlsxExport
{
    private const CYAN = '0891B2';
    private const PALE_CYAN = 'E6F7FA';
    private const CURRENCY_FORMAT = '"$" #,##0.00;[Red]"$" -#,##0.00';
    private const DATE_FORMAT = 'dd/mm/yyyy';

    public static function generate(array $statistics): string
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator('Control de Gastos Personales')
            ->setTitle('Estadísticas del dashboard')
            ->setSubject('Resumen de ingresos, gastos y saldo');

        self::summarySheet($spreadsheet->getActiveSheet(), $statistics);
        self::monthlySheet($spreadsheet->createSheet(), $statistics['comparacion_mensual']);
        self::categoriesSheet($spreadsheet->createSheet(), $statistics['gastos_por_categoria']);
        self::evolutionSheet($spreadsheet->createSheet(), $statistics['evolucion_saldo']);

        $temporaryFile = tempnam(sys_get_temp_dir(), 'dashboard-xlsx-');
        if ($temporaryFile === false) {
            $spreadsheet->disconnectWorksheets();
            throw new RuntimeException('No fue posible crear el archivo temporal XLSX.');
        }

        try {
            (new Xlsx($spreadsheet))->save($temporaryFile);
            $content = file_get_contents($temporaryFile);
            if ($content === false) throw new RuntimeException('No fue posible leer el archivo XLSX generado.');
            return $content;
        } finally {
            @unlink($temporaryFile);
            $spreadsheet->disconnectWorksheets();
        }
    }

    private static function summarySheet(Worksheet $sheet, array $statistics): void
    {
        $sheet->setTitle('Resumen general');
        self::prepareSheet($sheet);
        self::setTitles($sheet, 2, 'Resumen general');

        $period = $statistics['periodo'];
        $sheet->setCellValue('A4', 'Período consultado');
        self::setText($sheet, 'B4', self::periodDescription($period));
        $sheet->setCellValue('A5', 'Fecha y hora de generación');
        $sheet->setCellValue('B5', ExcelDate::PHPToExcel(new DateTimeImmutable()));
        $sheet->getStyle('B5')->getNumberFormat()->setFormatCode('dd/mm/yyyy hh:mm');

        $sheet->setCellValue('A7', 'Indicador');
        $sheet->setCellValue('B7', 'Valor');
        $summary = $statistics['resumen'];
        $rows = [
            ['Ingresos totales', (float) $summary['ingresos']],
            ['Gastos totales', (float) $summary['gastos']],
            ['Saldo', (float) $summary['saldo']],
            ['Cantidad de movimientos', (int) $summary['cantidad']],
        ];
        foreach ($rows as $offset => [$label, $value]) {
            $row = 8 + $offset;
            $sheet->setCellValue("A{$row}", $label);
            $sheet->setCellValue("B{$row}", $value);
            if ($row < 11) $sheet->getStyle("B{$row}")->getNumberFormat()->setFormatCode(self::CURRENCY_FORMAT);
        }

        self::styleTable($sheet, 'A7:B11', 'A7:B7', 11, 2, 8);
        $sheet->getStyle('A4:B5')->applyFromArray(self::infoStyle());
        $sheet->getColumnDimension('A')->setWidth(32);
        $sheet->getColumnDimension('B')->setWidth(42);
        $sheet->getStyle('B4')->getAlignment()->setWrapText(true);
        $sheet->getStyle('B8:B11')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->freezePane('A7');
    }

    private static function monthlySheet(Worksheet $sheet, array $rows): void
    {
        $sheet->setTitle('Comparación mensual');
        self::prepareSheet($sheet);
        self::setTitles($sheet, 3, 'Comparación mensual');
        self::setHeaders($sheet, ['Período', 'Ingresos', 'Gastos']);
        $rowNumber = 5;
        foreach ($rows as $row) {
            self::setText($sheet, "A{$rowNumber}", (string) $row['periodo']);
            $sheet->setCellValue("B{$rowNumber}", (float) $row['ingresos']);
            $sheet->setCellValue("C{$rowNumber}", (float) $row['gastos']);
            $sheet->getStyle("B{$rowNumber}:C{$rowNumber}")->getNumberFormat()->setFormatCode(self::CURRENCY_FORMAT);
            $rowNumber++;
        }
        self::finishTable($sheet, 3, $rowNumber, count($rows));
        self::setColumnWidths($sheet, [20, 22, 22]);
        $sheet->getStyle("B5:C" . max(5, $rowNumber - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    }

    private static function categoriesSheet(Worksheet $sheet, array $rows): void
    {
        $sheet->setTitle('Gastos por categoría');
        self::prepareSheet($sheet);
        self::setTitles($sheet, 2, 'Gastos por categoría');
        self::setHeaders($sheet, ['Categoría', 'Total']);
        $rowNumber = 5;
        foreach ($rows as $row) {
            self::setText($sheet, "A{$rowNumber}", (string) $row['categoria']);
            $sheet->setCellValue("B{$rowNumber}", (float) $row['total']);
            $sheet->getStyle("B{$rowNumber}")->getNumberFormat()->setFormatCode(self::CURRENCY_FORMAT);
            $rowNumber++;
        }
        self::finishTable($sheet, 2, $rowNumber, count($rows));
        self::setColumnWidths($sheet, [36, 22]);
        $sheet->getStyle("B5:B" . max(5, $rowNumber - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    }

    private static function evolutionSheet(Worksheet $sheet, array $rows): void
    {
        $sheet->setTitle('Evolución del saldo');
        self::prepareSheet($sheet);
        self::setTitles($sheet, 2, 'Evolución del saldo');
        self::setHeaders($sheet, ['Fecha', 'Saldo']);
        $rowNumber = 5;
        foreach ($rows as $row) {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $row['fecha']);
            if ($date === false) throw new RuntimeException('La evolución contiene una fecha inválida.');
            $sheet->setCellValue("A{$rowNumber}", ExcelDate::PHPToExcel($date));
            $sheet->getStyle("A{$rowNumber}")->getNumberFormat()->setFormatCode(self::DATE_FORMAT);
            $sheet->setCellValue("B{$rowNumber}", (float) $row['saldo']);
            $sheet->getStyle("B{$rowNumber}")->getNumberFormat()->setFormatCode(self::CURRENCY_FORMAT);
            $rowNumber++;
        }
        self::finishTable($sheet, 2, $rowNumber, count($rows));
        self::setColumnWidths($sheet, [20, 24]);
        $sheet->getStyle("B5:B" . max(5, $rowNumber - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    }

    private static function prepareSheet(Worksheet $sheet): void
    {
        $sheet->setShowGridlines(false);
        $sheet->getDefaultRowDimension()->setRowHeight(21);
        $sheet->getPageSetup()->setOrientation('landscape');
    }

    private static function setTitles(Worksheet $sheet, int $lastColumn, string $subtitle): void
    {
        $last = Coordinate::stringFromColumnIndex($lastColumn);
        $sheet->mergeCells("A1:{$last}1");
        $sheet->mergeCells("A2:{$last}2");
        self::setText($sheet, 'A1', 'Control de Gastos Personales');
        self::setText($sheet, 'A2', $subtitle);
        $sheet->getRowDimension(1)->setRowHeight(32);
        $sheet->getRowDimension(2)->setRowHeight(26);
        $sheet->getStyle("A1:{$last}1")->applyFromArray([
            'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::CYAN]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle("A2:{$last}2")->applyFromArray([
            'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => self::CYAN]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(3)->setRowHeight(10);
    }

    private static function setHeaders(Worksheet $sheet, array $headers): void
    {
        foreach ($headers as $index => $header) {
            $column = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->setCellValue("{$column}4", $header);
        }
        $sheet->getRowDimension(4)->setRowHeight(25);
    }

    private static function finishTable(Worksheet $sheet, int $lastColumn, int $nextRow, int $dataCount): void
    {
        $last = Coordinate::stringFromColumnIndex($lastColumn);
        if ($dataCount === 0) {
            $sheet->mergeCells("A5:{$last}5");
            self::setText($sheet, 'A5', 'Sin datos para el período seleccionado');
            $sheet->getStyle("A5:{$last}5")->applyFromArray([
                'font' => ['italic' => true, 'color' => ['rgb' => '64748B']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::PALE_CYAN]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $nextRow = 6;
        }
        $lastRow = max(5, $nextRow - 1);
        self::styleTable($sheet, "A4:{$last}{$lastRow}", "A4:{$last}4", $lastRow, $lastColumn, 5);
        if ($dataCount > 0) $sheet->setAutoFilter("A4:{$last}{$lastRow}");
        $sheet->freezePane('A5');
    }

    private static function styleTable(Worksheet $sheet, string $range, string $headerRange, int $lastRow, int $lastColumn, int $firstDataRow): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D6E2E8']]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::CYAN]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        for ($row = $firstDataRow + 1; $row <= $lastRow; $row += 2) {
            $last = Coordinate::stringFromColumnIndex($lastColumn);
            $sheet->getStyle("A{$row}:{$last}{$row}")
                ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::PALE_CYAN);
        }
    }

    private static function infoStyle(): array
    {
        return [
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D6E2E8']]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ];
    }

    private static function setColumnWidths(Worksheet $sheet, array $widths): void
    {
        foreach ($widths as $index => $width) {
            $column = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->getColumnDimension($column)->setWidth($width);
        }
    }

    private static function setText(Worksheet $sheet, string $cell, string $value): void
    {
        $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_STRING);
    }

    private static function periodDescription(array $period): string
    {
        $labels = [
            'todo' => 'Todo el historial',
            'mes_actual' => 'Mes actual',
            'mes_anterior' => 'Mes anterior',
            'anio_actual' => 'Año actual',
            'personalizado' => 'Rango personalizado',
        ];
        $description = $labels[$period['tipo']] ?? (string) $period['tipo'];
        if ($period['desde'] !== null && $period['hasta'] !== null) {
            $from = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $period['desde']);
            $to = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $period['hasta']);
            if ($from === false || $to === false) throw new RuntimeException('El período contiene fechas inválidas.');
            $description .= ' (' . $from->format('d/m/Y') . ' al ' . $to->format('d/m/Y') . ')';
        }
        return $description;
    }
}
