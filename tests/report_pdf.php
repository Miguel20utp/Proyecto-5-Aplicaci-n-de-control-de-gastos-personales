<?php
declare(strict_types=1);

use App\Services\ReportPdf;

require dirname(__DIR__) . '/vendor/autoload.php';

function decodedPdfText(string $pdf): string
{
    preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $matches);
    $content = '';
    foreach ($matches[1] as $stream) {
        $decoded = @gzuncompress($stream);
        $content .= $decoded === false ? $stream : $decoded;
    }
    return $content;
}

function pageCount(string $pdf): int
{
    preg_match_all('/\/Type \/Page\b/', $pdf, $matches);
    return count($matches[0]);
}

$filters = ['desde' => '2026-01-01', 'hasta' => '2026-01-31', 'tipo' => 'gasto', 'categoria_id' => '7', 'descripcion' => 'café'];
$summary = ['ingresos' => 0.0, 'gastos' => 25.5, 'saldo' => -25.5, 'cantidad' => 1];
$rows = [[
    'fecha' => '2026-01-10', 'tipo' => 'gasto', 'categoria' => 'Comida y bebidas',
    'descripcion' => 'Café, acción y canción: áéíóú ñ ¿qué tal?', 'monto' => '25.50',
]];
$pdf = ReportPdf::generate('José Muñoz', $filters, 'Comida y bebidas', $summary, $rows);
if (!str_starts_with($pdf, '%PDF-') || pageCount($pdf) !== 1) throw new RuntimeException('No se generó un PDF válido de una página.');
$text = decodedPdfText($pdf);
foreach (['José Muñoz', '01/01/2026', '31/01/2026', 'Gasto', 'Comida y bebidas', 'café', '25,50', 'Descripción'] as $expected) {
    $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $expected);
    if ($encoded === false || !str_contains($text, $encoded)) throw new RuntimeException("El PDF no contiene el dato esperado: {$expected}");
}

$emptyPdf = ReportPdf::generate('Usuario de prueba', $filters, 'Comida y bebidas', ['ingresos' => 0.0, 'gastos' => 0.0, 'saldo' => 0.0, 'cantidad' => 0], []);
if (!str_starts_with($emptyPdf, '%PDF-') || !str_contains(decodedPdfText($emptyPdf), 'No hay movimientos para los filtros seleccionados.')) {
    throw new RuntimeException('El PDF sin movimientos no muestra el mensaje correspondiente.');
}

$manyRows = array_fill(0, 90, $rows[0]);
$manyPdf = ReportPdf::generate('Usuario de prueba', $filters, 'Comida y bebidas', ['ingresos' => 0.0, 'gastos' => 2295.0, 'saldo' => -2295.0, 'cantidad' => 90], $manyRows);
if (!str_starts_with($manyPdf, '%PDF-') || pageCount($manyPdf) < 2) throw new RuntimeException('El PDF no continuó correctamente en varias páginas.');

echo "PDF: formato, filtros, acentos, resultado vacío y varias páginas: OK\n";
