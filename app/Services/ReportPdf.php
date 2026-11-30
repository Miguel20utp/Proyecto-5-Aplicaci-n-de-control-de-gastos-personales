<?php
declare(strict_types=1);

namespace App\Services;

use FPDF;

final class ReportPdf extends FPDF
{
    private const LINE_HEIGHT = 4.5;
    private const COLUMN_WIDTHS = [22.0, 22.0, 34.0, 78.0, 34.0];

    public function Header(): void
    {
        if ($this->PageNo() === 1) {
            $this->SetXY(10, 10);
            $this->SetFont('Arial', 'B', 14);
            $this->SetTextColor(8, 145, 178);
            $this->Cell(0, 8, self::pdfText('Control de Gastos Personales'), 0, 1, 'L');
            $this->SetDrawColor(8, 145, 178);
            $this->SetLineWidth(0.5);
            $this->Line(10, 22, 200, 22);
        }
        $this->SetTextColor(35, 35, 35);
        $this->SetXY(10, 29);
    }

    public function Footer(): void
    {
        $this->SetY(-12);
        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(110, 110, 110);
        $this->Cell(0, 6, self::pdfText('Página ' . $this->PageNo()), 0, 0, 'C');
    }

    public static function generate(string $userName, array $filters, ?string $categoryName, array $summary, array $movements): string
    {
        $pdf = new self('P', 'mm', 'A4');
        $pdf->SetMargins(10, 31, 10);
        $pdf->SetAutoPageBreak(true, 16);
        $pdf->AddPage();

        $pdf->SetFont('Arial', 'B', 16);
        $pdf->Cell(0, 10, self::pdfText('Reporte de movimientos'), 0, 1);
        $pdf->SetFont('Arial', '', 9);
        $pdf->MultiCell(0, 5, self::pdfText('Usuario: ' . $userName));
        $pdf->Cell(0, 5, self::pdfText('Generado: ' . date('d/m/Y H:i:s')), 0, 1);
        $pdf->Ln(4);

        $pdf->SetFont('Arial', 'B', 11);
        $pdf->SetTextColor(8, 145, 178);
        $pdf->Cell(0, 7, self::pdfText('Filtros aplicados'), 0, 1);
        $pdf->SetDrawColor(185, 220, 228);
        $pdf->SetLineWidth(0.3);
        $pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
        $pdf->SetTextColor(35, 35, 35);
        $pdf->SetFont('Arial', '', 9);
        $filterLines = [
            'Fecha inicial: ' . ($filters['desde'] !== '' ? self::displayDate($filters['desde']) : 'No especificada'),
            'Fecha final: ' . ($filters['hasta'] !== '' ? self::displayDate($filters['hasta']) : 'No especificada'),
            'Tipo: ' . ($filters['tipo'] !== '' ? ($filters['tipo'] === 'ingreso' ? 'Ingreso' : 'Gasto') : 'Todos'),
            'Categoría: ' . ($categoryName ?? 'Todas'),
            'Descripción: ' . ($filters['descripcion'] !== '' ? $filters['descripcion'] : 'Todas'),
        ];
        foreach ($filterLines as $line) {
            $pdf->MultiCell(0, 5, self::pdfText($line));
        }

        $pdf->Ln(2);
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(0, 6, self::pdfText('Resumen'), 0, 1);
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(47.5, 7, self::pdfText('Ingresos: ' . self::money((float) $summary['ingresos'])), 1, 0);
        $pdf->Cell(47.5, 7, self::pdfText('Gastos: ' . self::money((float) $summary['gastos'])), 1, 0);
        $pdf->Cell(47.5, 7, self::pdfText('Saldo: ' . self::money((float) $summary['saldo'])), 1, 0);
        $pdf->Cell(47.5, 7, self::pdfText('Movimientos: ' . (string) $summary['cantidad']), 1, 1);
        $pdf->Ln(4);

        if (!$movements) {
            $pdf->SetFont('Arial', 'I', 10);
            $pdf->MultiCell(0, 7, self::pdfText('No hay movimientos para los filtros seleccionados.'));
        } else {
            $pdf->drawTableHeader();
            foreach ($movements as $movement) {
                $cells = [
                    self::displayDate((string) $movement['fecha']),
                    $movement['tipo'] === 'ingreso' ? 'Ingreso' : 'Gasto',
                    (string) $movement['categoria'],
                    (string) ($movement['descripcion'] ?? '—'),
                    self::money((float) $movement['monto']),
                ];
                $height = 0.0;
                foreach ($cells as $index => $text) {
                    $height = max($height, self::LINE_HEIGHT * $pdf->lineCount(self::COLUMN_WIDTHS[$index], self::pdfText($text)));
                }
                if ($pdf->GetY() + $height > 281) {
                    $pdf->AddPage();
                    $pdf->drawTableHeader();
                }
                $pdf->drawRow($cells, $height);
            }
        }

        return $pdf->Output('S');
    }

    private function drawTableHeader(): void
    {
        $this->SetFont('Arial', 'B', 8);
        $this->SetFillColor(8, 145, 178);
        $this->SetTextColor(255, 255, 255);
        foreach (['Fecha', 'Tipo', 'Categoría', 'Descripción', 'Valor'] as $index => $label) {
            $this->Cell(self::COLUMN_WIDTHS[$index], 8, self::pdfText($label), 1, 0, $index === 4 ? 'R' : 'L', true);
        }
        $this->Ln();
        $this->SetTextColor(35, 35, 35);
        $this->SetFont('Arial', '', 8);
    }

    private function drawRow(array $cells, float $height): void
    {
        $x = 10.0;
        $y = $this->GetY();
        foreach ($cells as $index => $text) {
            $width = self::COLUMN_WIDTHS[$index];
            $this->Rect($x, $y, $width, $height);
            $this->SetXY($x + 1, $y + 1);
            $this->MultiCell($width - 2, self::LINE_HEIGHT, self::pdfText($text), 0, $index === 4 ? 'R' : 'L');
            $x += $width;
        }
        $this->SetXY(10, $y + $height);
    }

    private function lineCount(float $width, string $text): int
    {
        $fontWidth = $this->CurrentFont['cw'];
        $maxWidth = ($width - 2 * $this->cMargin) * 1000 / $this->FontSize;
        $text = str_replace("\r", '', $text);
        $length = strlen($text);
        if ($length > 0 && $text[$length - 1] === "\n") $length--;
        $lines = 1;
        $lineWidth = 0;
        $lastSpace = -1;
        for ($i = 0; $i < $length; $i++) {
            $char = $text[$i];
            if ($char === "\n") {
                $lines++;
                $lineWidth = 0;
                $lastSpace = -1;
                continue;
            }
            if ($char === ' ') $lastSpace = $i;
            $lineWidth += $fontWidth[$char] ?? 500;
            if ($lineWidth > $maxWidth) {
                if ($lastSpace < 0) {
                    if ($i === 0) $i++;
                } else {
                    $i = $lastSpace;
                }
                $lines++;
                $lineWidth = 0;
                $lastSpace = -1;
            }
        }
        return $lines;
    }

    private static function displayDate(string $date): string
    {
        return date('d/m/Y', strtotime($date));
    }

    private static function money(float $amount): string
    {
        return '$ ' . number_format($amount, 2, ',', '.');
    }

    private static function pdfText(string $text): string
    {
        if (function_exists('iconv')) {
            $converted = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
            if ($converted !== false) return $converted;
        }
        if (function_exists('mb_convert_encoding')) return mb_convert_encoding($text, 'Windows-1252', 'UTF-8');
        return preg_replace('/[^\x00-\x7F]/', '?', $text) ?? $text;
    }
}
