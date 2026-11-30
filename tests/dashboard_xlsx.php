<?php
declare(strict_types=1);

use App\Services\DashboardXlsxExport;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;

require dirname(__DIR__) . '/vendor/autoload.php';

function loadWorkbookFromBytes(string $bytes): \PhpOffice\PhpSpreadsheet\Spreadsheet
{
    if (!str_starts_with($bytes, 'PK')) throw new RuntimeException('El archivo no tiene una firma XLSX ZIP válida.');
    $path = tempnam(sys_get_temp_dir(), 'dashboard-xlsx-test-');
    if ($path === false) throw new RuntimeException('No se pudo crear el archivo temporal de prueba.');
    try {
        if (file_put_contents($path, $bytes) === false) throw new RuntimeException('No se pudo guardar el XLSX de prueba.');
        return IOFactory::load($path);
    } finally {
        @unlink($path);
    }
}

$statistics = [
    'periodo' => ['tipo' => 'personalizado', 'desde' => '2026-02-01', 'hasta' => '2026-02-28'],
    'resumen' => ['ingresos' => 1200.0, 'gastos' => 250.5, 'saldo' => 949.5, 'cantidad' => 3],
    'comparacion_mensual' => [['periodo' => '2026-02', 'ingresos' => 1200.0, 'gastos' => 250.5]],
    'gastos_por_categoria' => [['id' => 4, 'categoria' => 'Comida y café', 'color' => '#0891b2', 'total' => 250.5]],
    'evolucion_saldo' => [['fecha' => '2026-02-03', 'saldo' => 949.5]],
];
$workbook = loadWorkbookFromBytes(DashboardXlsxExport::generate($statistics));
try {
    $expectedSheets = ['Resumen general', 'Comparación mensual', 'Gastos por categoría', 'Evolución del saldo'];
    if ($workbook->getSheetNames() !== $expectedSheets) throw new RuntimeException('El libro no contiene las cuatro hojas solicitadas.');

    $summary = $workbook->getSheetByName('Resumen general');
    if ($summary->getCell('A1')->getValue() !== 'Control de Gastos Personales'
        || $summary->getCell('B4')->getValue() !== 'Rango personalizado (01/02/2026 al 28/02/2026)'
        || (float) $summary->getCell('B8')->getValue() !== 1200.0
        || (float) $summary->getCell('B9')->getValue() !== 250.5
        || (float) $summary->getCell('B10')->getValue() !== 949.5
        || (int) $summary->getCell('B11')->getValue() !== 3) {
        throw new RuntimeException('Los datos de resumen o el período personalizado no coinciden.');
    }
    if ($summary->getStyle('B8')->getNumberFormat()->getFormatCode() !== '"$" #,##0.00;[Red]"$" -#,##0.00') {
        throw new RuntimeException('El resumen no aplica formato monetario.');
    }

    $monthly = $workbook->getSheetByName('Comparación mensual');
    if ($monthly->getCell('A4')->getValue() !== 'Período' || $monthly->getCell('A5')->getValue() !== '2026-02'
        || (float) $monthly->getCell('B5')->getValue() !== 1200.0 || (float) $monthly->getCell('C5')->getValue() !== 250.5) {
        throw new RuntimeException('Los datos de comparación mensual no coinciden.');
    }

    $categories = $workbook->getSheetByName('Gastos por categoría');
    if ($categories->getCell('A4')->getValue() !== 'Categoría' || $categories->getCell('A5')->getValue() !== 'Comida y café'
        || (float) $categories->getCell('B5')->getValue() !== 250.5 || $categories->getHighestColumn() !== 'B') {
        throw new RuntimeException('Los gastos por categoría contienen datos incorrectos o columnas innecesarias.');
    }

    $evolution = $workbook->getSheetByName('Evolución del saldo');
    if ($evolution->getCell('A4')->getValue() !== 'Fecha' || $evolution->getCell('A5')->getFormattedValue() !== '03/02/2026'
        || (float) $evolution->getCell('B5')->getValue() !== 949.5) {
        throw new RuntimeException('La evolución del saldo no contiene fecha y saldo correctos.');
    }
} finally {
    $workbook->disconnectWorksheets();
}

$empty = [
    'periodo' => ['tipo' => 'todo', 'desde' => null, 'hasta' => null],
    'resumen' => ['ingresos' => 0.0, 'gastos' => 0.0, 'saldo' => 0.0, 'cantidad' => 0],
    'comparacion_mensual' => [], 'gastos_por_categoria' => [], 'evolucion_saldo' => [],
];
$emptyWorkbook = loadWorkbookFromBytes(DashboardXlsxExport::generate($empty));
try {
    foreach (['Comparación mensual', 'Gastos por categoría', 'Evolución del saldo'] as $sheetName) {
        if ($emptyWorkbook->getSheetByName($sheetName)->getCell('A5')->getValue() !== 'Sin datos para el período seleccionado') {
            throw new RuntimeException('Una hoja no informa que no hay datos.');
        }
    }
} finally {
    $emptyWorkbook->disconnectWorksheets();
}

$formulaStatistics = $statistics;
$formulaStatistics['gastos_por_categoria'][0]['categoria'] = '=HYPERLINK("x")';
$formulaWorkbook = loadWorkbookFromBytes(DashboardXlsxExport::generate($formulaStatistics));
try {
    $cell = $formulaWorkbook->getSheetByName('Gastos por categoría')->getCell('A5');
    if ($cell->getDataType() !== DataType::TYPE_STRING || $cell->getValue() !== '=HYPERLINK("x")') {
        throw new RuntimeException('Un nombre de categoría se interpretó como fórmula.');
    }
} finally {
    $formulaWorkbook->disconnectWorksheets();
}

echo "Dashboard XLSX: creación, lectura, hojas, datos, moneda, período y hojas vacías: OK\n";
