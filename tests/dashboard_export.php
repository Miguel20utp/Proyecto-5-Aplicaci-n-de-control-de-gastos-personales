<?php
declare(strict_types=1);

use App\Controllers\DashboardController;
use App\Services\DashboardExport;

require dirname(__DIR__) . '/vendor/autoload.php';

$today = new DateTimeImmutable('2026-11-02');
foreach ([
    ['todo', null, null],
    ['mes_actual', '2026-11-01', '2026-11-30'],
    ['mes_anterior', '2026-10-01', '2026-10-31'],
    ['anio_actual', '2026-01-01', '2026-12-31'],
] as [$period, $from, $to]) {
    [$resolved, $resolvedFrom, $resolvedTo, $errors] = DashboardController::resolvePeriod(['periodo' => $period], $today);
    if ([$resolved, $resolvedFrom, $resolvedTo] !== [$period, $from, $to] || $errors !== []) {
        throw new RuntimeException("Período exportable incorrecto: {$period}");
    }
}
[$period, $from, $to, $errors] = DashboardController::resolvePeriod(['periodo' => 'personalizado', 'desde' => '2026-02-01', 'hasta' => '2026-02-28'], $today);
if ([$period, $from, $to] !== ['personalizado', '2026-02-01', '2026-02-28'] || $errors !== []) throw new RuntimeException('El rango personalizado no se resolvió correctamente.');
foreach ([
    ['periodo' => 'invalido'],
    ['periodo' => 'personalizado', 'desde' => '2026-02-30', 'hasta' => '2026-03-01'],
    ['periodo' => 'personalizado', 'desde' => '2026-03-01', 'hasta' => '2026-02-01'],
] as $invalid) {
    [, , , $errors] = DashboardController::resolvePeriod($invalid, $today);
    if (!$errors) throw new RuntimeException('Se aceptó un período inválido.');
}

$data = [
    'periodo' => ['tipo' => 'personalizado', 'desde' => '2026-02-01', 'hasta' => '2026-02-28'],
    'resumen' => ['ingresos' => 1200.0, 'gastos' => 250.5, 'saldo' => 949.5, 'cantidad' => 3],
    'comparacion_mensual' => [['periodo' => '2026-02', 'ingresos' => 1200.0, 'gastos' => 250.5]],
    'gastos_por_categoria' => [['id' => 4, 'categoria' => 'Comida y café', 'color' => '#0891b2', 'total' => 250.5]],
    'evolucion_saldo' => [['fecha' => '2026-02-03', 'saldo' => 949.5]],
];
$json = DashboardExport::toJson($data);
$decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
if ($decoded !== $data || !str_contains($json, 'Comida y café')) throw new RuntimeException('La exportación JSON perdió estructura o UTF-8.');
$csv = DashboardExport::toCsv($data);
if (!str_starts_with($csv, "\xEF\xBB\xBF") || !str_contains($csv, 'Comida y café') || !str_contains($csv, '949,50')) throw new RuntimeException('El CSV no conserva UTF-8 o las estadísticas.');
$formulaCsv = DashboardExport::toCsv(array_replace($data, [
    'gastos_por_categoria' => [['id' => 4, 'categoria' => '=HYPERLINK("x")', 'color' => '#000000', 'total' => 250.5]],
]));
if (!str_contains($formulaCsv, "'=HYPERLINK")) throw new RuntimeException('El CSV no protege celdas que pueden ejecutar fórmulas.');

$empty = [
    'periodo' => ['tipo' => 'todo', 'desde' => null, 'hasta' => null],
    'resumen' => ['ingresos' => 0.0, 'gastos' => 0.0, 'saldo' => 0.0, 'cantidad' => 0],
    'comparacion_mensual' => [], 'gastos_por_categoria' => [], 'evolucion_saldo' => [],
];
if (json_decode(DashboardExport::toJson($empty), true, 512, JSON_THROW_ON_ERROR) !== $empty || !str_contains(DashboardExport::toCsv($empty), 'Comparación mensual')) {
    throw new RuntimeException('La exportación no admite estadísticas vacías.');
}

echo "Dashboard export: CSV, JSON, períodos, rango personalizado, fórmulas y datos vacíos: OK\n";
