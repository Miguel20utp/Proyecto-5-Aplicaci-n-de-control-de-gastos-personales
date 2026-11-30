<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Middleware\AuthMiddleware;
use App\Models\Dashboard;
use App\Services\DashboardExport;
use App\Services\DashboardXlsxExport;
use App\Services\Session;
use DateTimeImmutable;

final class DashboardController extends Controller
{
    public function index(): void
    {
        AuthMiddleware::requireUser();
        [$period, $from, $to, $errors] = self::resolvePeriod($_GET, new DateTimeImmutable('today'));
        if ($errors) {
            http_response_code(422);
            $period = 'todo'; $from = null; $to = null;
        }
        $userId = (int) $_SESSION['user']['id'];
        $data = self::statistics($userId, $from, $to);
        $this->view('dashboard/index', [
            'title' => 'Dashboard', 'user' => $_SESSION['user'], 'csrf' => Session::csrfToken(),
            'success' => Session::flash('success'), 'filters' => ['periodo' => $period, 'desde' => $period === 'personalizado' ? self::scalar($_GET['desde'] ?? '') : '', 'hasta' => $period === 'personalizado' ? self::scalar($_GET['hasta'] ?? '') : ''],
            'errors' => $errors, 'summary' => $data['summary'],
            'monthly' => $data['comparacion_mensual'], 'categories' => $data['gastos_por_categoria'],
            'evolution' => $data['evolucion_saldo'], 'recent' => (new Dashboard(Database::connection()))->recentMovements($userId, $from, $to),
        ]);
    }

    public function exportCsv(): void
    {
        $this->export('csv');
    }

    public function exportJson(): void
    {
        $this->export('json');
    }

    public function exportXlsx(): void
    {
        $this->export('xlsx');
    }

    private function export(string $format): void
    {
        AuthMiddleware::requireUser();
        [$period, $from, $to, $errors] = self::resolvePeriod($_GET, new DateTimeImmutable('today'));
        if ($errors) {
            http_response_code(422);
            header('Content-Type: text/plain; charset=UTF-8');
            echo implode("\n", $errors);
            return;
        }

        $data = self::statistics((int) $_SESSION['user']['id'], $from, $to);
        $export = [
            'periodo' => ['tipo' => $period, 'desde' => $from, 'hasta' => $to],
            'resumen' => $data['summary'],
            'comparacion_mensual' => $data['comparacion_mensual'],
            'gastos_por_categoria' => $data['gastos_por_categoria'],
            'evolucion_saldo' => $data['evolucion_saldo'],
        ];

        if ($format === 'csv') {
            $content = DashboardExport::toCsv($export);
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="estadisticas-dashboard.csv"');
        } elseif ($format === 'json') {
            $content = DashboardExport::toJson($export);
            header('Content-Type: application/json; charset=UTF-8');
            header('Content-Disposition: attachment; filename="estadisticas-dashboard.json"');
        } else {
            $content = DashboardXlsxExport::generate($export);
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="estadisticas-dashboard.xlsx"');
        }
        header('Content-Length: ' . strlen($content));
        header('X-Content-Type-Options: nosniff');
        echo $content;
    }

    /** @return array{summary: array, comparacion_mensual: array, gastos_por_categoria: array, evolucion_saldo: array} */
    private static function statistics(int $userId, ?string $from, ?string $to): array
    {
        $model = new Dashboard(Database::connection());
        $monthly = array_map(static fn(array $row): array => [
            'periodo' => (string) $row['periodo'],
            'ingresos' => (float) $row['ingresos'],
            'gastos' => (float) $row['gastos'],
        ], $model->monthlyComparison($userId, $from, $to));
        $categories = array_map(static fn(array $row): array => [
            'id' => (int) $row['id'],
            'categoria' => (string) $row['categoria'],
            'color' => $row['color'] === null ? null : (string) $row['color'],
            'total' => (float) $row['total'],
        ], $model->expensesByCategory($userId, $from, $to));
        $evolution = array_map(static fn(array $row): array => [
            'fecha' => (string) $row['fecha'],
            'saldo' => (float) $row['saldo'],
        ], $model->balanceEvolution($userId, $from, $to));

        return [
            'summary' => $model->summary($userId, $from, $to),
            'comparacion_mensual' => $monthly,
            'gastos_por_categoria' => $categories,
            'evolucion_saldo' => $evolution,
        ];
    }

    /** @return array{string, ?string, ?string, list<string>} */
    public static function resolvePeriod(array $query, ?DateTimeImmutable $today = null): array
    {
        $today ??= new DateTimeImmutable('today');
        $period = self::scalar($query['periodo'] ?? 'todo');
        $from = null;
        $to = null;
        $errors = [];
        switch ($period) {
            case 'todo':
                break;
            case 'mes_actual':
                $from = $today->modify('first day of this month')->format('Y-m-d');
                $to = $today->modify('last day of this month')->format('Y-m-d');
                break;
            case 'mes_anterior':
                $previous = $today->modify('first day of last month');
                $from = $previous->format('Y-m-d');
                $to = $previous->modify('last day of this month')->format('Y-m-d');
                break;
            case 'anio_actual':
                $from = $today->format('Y-01-01');
                $to = $today->format('Y-12-31');
                break;
            case 'personalizado':
                $from = trim(self::scalar($query['desde'] ?? ''));
                $to = trim(self::scalar($query['hasta'] ?? ''));
                if (!self::validDate($from) || !self::validDate($to)) $errors[] = 'Indica una fecha inicial y final vÃ¡lidas.';
                elseif ($from > $to) $errors[] = 'La fecha inicial no puede ser posterior a la final.';
                break;
            default:
                $errors[] = 'Selecciona un perÃ­odo vÃ¡lido.';
        }
        return [$period, $from, $to, $errors];
    }

    private static function scalar(mixed $value): string { return is_scalar($value) ? (string) $value : ''; }
    private static function validDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}
