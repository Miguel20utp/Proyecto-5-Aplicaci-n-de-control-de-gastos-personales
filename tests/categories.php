<?php
declare(strict_types=1);

// Integration test. Requires a disposable MySQL database created from database/schema.sql.
use App\Config\Database;
use App\Config\Environment;
use App\Models\Category;
use App\Models\Movement;
use App\Models\User;

require dirname(__DIR__) . '/vendor/autoload.php';
Environment::load(dirname(__DIR__) . '/.env');
$db = Database::connection();
$users = new User($db);
$emailA = 'category-a-' . bin2hex(random_bytes(6)) . '@example.test';
$emailB = 'category-b-' . bin2hex(random_bytes(6)) . '@example.test';
$userA = $users->create('Usuario categorías A', $emailA, 'ClaveSegura-2026');
$userB = $users->create('Usuario categorías B', $emailB, 'ClaveSegura-2026');
$model = new Category($db);
$movements = new Movement($db);
try {
    $category = $model->create($userA, '  Salario  ', 'ingreso', '#198754');
    $row = $model->findForUser($category, $userA);
    if ($category < 1 || ($row['tipo'] ?? null) !== 'ingreso') throw new RuntimeException('Falló la creación/consulta.');
    if ($row['nombre'] !== 'Salario') throw new RuntimeException('No recortó espacios laterales del nombre.');
    if ($model->findForUser($category, $userB) !== null || $model->hasMovements($category, $userB)) throw new RuntimeException('Otro usuario consultó la categoría o su uso.');
    if ($model->updateForUser($category, $userB, 'Alterada', 'gasto', null) !== 'not_found') throw new RuntimeException('Otro usuario pudo modificar la categoría.');
    if ($model->deleteForUser($category, $userB) !== 'not_found') throw new RuntimeException('Otro usuario pudo eliminar la categoría.');

    foreach (['salario', ' Salario '] as $duplicateName) {
        try {
            $model->create($userA, $duplicateName, 'ingreso', null);
            throw new RuntimeException('Aceptó nombre duplicado por mayúsculas o espacios.');
        } catch (PDOException $exception) {
            $errorInfo = $exception->errorInfo;
            $isCategoryNameUniqueViolation = $exception->getCode() === '23000'
                && ($errorInfo[1] ?? null) === 1062
                && str_contains((string) ($errorInfo[2] ?? ''), 'uq_categorias_usuario_nombre_tipo');
            if (!$isCategoryNameUniqueViolation) throw $exception;
        }
    }
    $model->updateForUser($category, $userA, 'Salario mensual', 'ingreso', '#22aa66');
    if (($model->findForUser($category, $userA)['nombre'] ?? '') !== 'Salario mensual') throw new RuntimeException('Falló la actualización.');
    if ($model->deleteForUser($category, $userA) !== 'deleted' || $model->findForUser($category, $userA) !== null) throw new RuntimeException('Falló la eliminación.');
    if ($model->deleteForUser($category, $userA) !== 'not_found') throw new RuntimeException('Resultado inesperado para categoría inexistente.');

    $inUse = $model->create($userA, 'Comida', 'gasto', null);
    if ($movements->create($userA, $inUse, 'gasto', '12.50', 'Prueba categoría', date('Y-m-d')) < 1) throw new RuntimeException('Falló la creación del movimiento asociado.');
    if (!$model->hasMovements($inUse, $userA) || $model->hasMovements($inUse, $userB)) throw new RuntimeException('Detección o aislamiento de movimientos incorrectos.');
    if ($model->deleteForUser($inUse, $userA) !== 'has_movements' || $model->findForUser($inUse, $userA) === null) throw new RuntimeException('Eliminó una categoría utilizada.');
    if ($model->updateForUser($inUse, $userA, 'Comida', 'ingreso', null) !== 'has_movements') throw new RuntimeException('Permitió cambiar el tipo de una categoría utilizada.');
    if ($movements->create($userA, $inUse, 'ingreso', '1.00', null, date('Y-m-d')) !== 0) throw new RuntimeException('Aceptó movimiento con tipo incompatible.');

    echo "CRUD, aislamiento, nombres y protección de categorías en uso: OK\n";
} finally {
    // Eliminar primero movimientos evita conflictos con la FK categoria RESTRICT.
    $db->prepare('DELETE FROM movimientos WHERE usuario_id IN (:a, :b)')->execute(['a' => $userA, 'b' => $userB]);
    $db->prepare('DELETE FROM usuarios WHERE id IN (:a, :b)')->execute(['a' => $userA, 'b' => $userB]);
}
