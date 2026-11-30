<?php
declare(strict_types=1);

namespace App\Services;

use JsonException;
use RuntimeException;

final class DashboardExport
{
    /** @throws JsonException */
    public static function toJson(array $statistics): string
    {
        return json_encode($statistics, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR) . "\n";
    }

    public static function toCsv(array $statistics): string
    {
        $stream = fopen('php://temp', 'w+b');
        if ($stream === false) throw new RuntimeException('No fue posible preparar el archivo CSV.');

        fwrite($stream, "\xEF\xBB\xBF");
        $write = static function (array $fields) use ($stream): void {
            fputcsv($stream, $fields, ';');
        };
        $period = $statistics['periodo'];
        $summary = $statistics['resumen'];

        $write(['Período consultado', self::safeCell(self::periodLabel($period['tipo']))]);
        $write(['Fecha inicial', $period['desde'] === null ? '' : self::safeCell((string) $period['desde'])]);
        $write(['Fecha final', $period['hasta'] === null ? '' : self::safeCell((string) $period['hasta'])]);
        $write([]);
        $write(['Resumen']);
        $write(['Ingresos totales', self::decimal((float) $summary['ingresos'])]);
        $write(['Gastos totales', self::decimal((float) $summary['gastos'])]);
        $write(['Saldo', self::decimal((float) $summary['saldo'])]);
        $write(['Cantidad de movimientos', (string) (int) $summary['cantidad']]);
        $write([]);

        $write(['Comparación mensual']);
        $write(['Período', 'Ingresos', 'Gastos']);
        foreach ($statistics['comparacion_mensual'] as $row) {
            $write([self::safeCell((string) $row['periodo']), self::decimal((float) $row['ingresos']), self::decimal((float) $row['gastos'])]);
        }
        $write([]);

        $write(['Gastos por categoría']);
        $write(['Categoría', 'Total', 'Color']);
        foreach ($statistics['gastos_por_categoria'] as $row) {
            $write([self::safeCell((string) $row['categoria']), self::decimal((float) $row['total']), self::safeCell((string) ($row['color'] ?? ''))]);
        }
        $write([]);

        $write(['Evolución del saldo']);
        $write(['Fecha', 'Saldo']);
        foreach ($statistics['evolucion_saldo'] as $row) {
            $write([self::safeCell((string) $row['fecha']), self::decimal((float) $row['saldo'])]);
        }

        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);
        if ($csv === false) throw new RuntimeException('No fue posible leer el archivo CSV generado.');
        return $csv;
    }

    private static function safeCell(string $value): string
    {
        return preg_match('/^[\x00-\x20]*[=+\-@]/u', $value) === 1 ? "'" . $value : $value;
    }

    private static function decimal(float $value): string
    {
        return number_format($value, 2, ',', '');
    }

    private static function periodLabel(string $period): string
    {
        return match ($period) {
            'todo' => 'Todo el historial',
            'mes_actual' => 'Mes actual',
            'mes_anterior' => 'Mes anterior',
            'anio_actual' => 'Año actual',
            'personalizado' => 'Rango personalizado',
            default => $period,
        };
    }
}
