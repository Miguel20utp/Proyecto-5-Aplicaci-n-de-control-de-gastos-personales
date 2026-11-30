<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class Movement
{
    public function __construct(private PDO $db) {}

    public function allForUser(int $userId, array $filters = []): array
    {
        $sql = 'SELECT m.id, m.categoria_id, c.nombre AS categoria, m.tipo, m.monto, m.descripcion, m.fecha FROM movimientos m INNER JOIN categorias c ON c.id = m.categoria_id AND c.usuario_id = m.usuario_id WHERE m.usuario_id = :usuario_id';
        $params = ['usuario_id' => $userId];
        if (($filters['desde'] ?? '') !== '') { $sql .= ' AND m.fecha >= :desde'; $params['desde'] = $filters['desde']; }
        if (($filters['hasta'] ?? '') !== '') { $sql .= ' AND m.fecha <= :hasta'; $params['hasta'] = $filters['hasta']; }
        if (($filters['categoria_id'] ?? '') !== '') { $sql .= ' AND m.categoria_id = :categoria_id'; $params['categoria_id'] = (int) $filters['categoria_id']; }
        if (($filters['tipo'] ?? '') !== '') { $sql .= ' AND m.tipo = :tipo'; $params['tipo'] = $filters['tipo']; }
        $sql .= ' ORDER BY m.fecha DESC, m.id DESC';
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll();
    }

    public function findForUser(int $id, int $userId): ?array
    {
        $statement = $this->db->prepare('SELECT m.id, m.categoria_id, m.tipo, m.monto, m.descripcion, m.fecha FROM movimientos m WHERE m.id = :id AND m.usuario_id = :usuario_id');
        $statement->execute(['id' => $id, 'usuario_id' => $userId]);
        $row = $statement->fetch();
        return is_array($row) ? $row : null;
    }

    public function create(int $userId, int $categoryId, string $type, string $amount, ?string $description, string $date): int
    {
        $this->db->beginTransaction();
        try {
            // Category mutations acquire this same exclusive lock before checking usage.
            $category = $this->db->prepare('SELECT id FROM categorias WHERE id = :id AND usuario_id = :usuario_id AND tipo = :tipo FOR UPDATE');
            $category->execute(['id' => $categoryId, 'usuario_id' => $userId, 'tipo' => $type]);
            if (!$category->fetchColumn()) { $this->db->commit(); return 0; }

            $statement = $this->db->prepare('INSERT INTO movimientos (usuario_id, categoria_id, tipo, monto, descripcion, fecha) VALUES (:usuario_id, :categoria_id, :tipo, :monto, :descripcion, :fecha)');
            $statement->execute(['usuario_id' => $userId, 'categoria_id' => $categoryId, 'tipo' => $type, 'monto' => $amount, 'descripcion' => $description, 'fecha' => $date]);
            $id = (int) $this->db->lastInsertId();
            $this->db->commit();
            return $id;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $exception;
        }
    }

    public function updateForUser(int $id, int $userId, int $categoryId, string $type, string $amount, ?string $description, string $date): bool
    {
        $this->db->beginTransaction();
        try {
            // Read the current category without locking, then lock both category rows
            // in ascending id order. This matches the category-first lock order used
            // by create/delete/type-change operations.
            $current = $this->db->prepare('SELECT categoria_id FROM movimientos WHERE id = :id AND usuario_id = :usuario_id');
            $current->execute(['id' => $id, 'usuario_id' => $userId]);
            $oldCategoryId = $current->fetchColumn();
            if ($oldCategoryId === false) { $this->db->commit(); return false; }

            $categoryIds = array_values(array_unique([(int) $oldCategoryId, $categoryId]));
            sort($categoryIds, SORT_NUMERIC);
            $lockedCategories = [];
            $lockCategory = $this->db->prepare('SELECT id, tipo FROM categorias WHERE id = :id AND usuario_id = :usuario_id FOR UPDATE');
            foreach ($categoryIds as $lockId) {
                $lockCategory->execute(['id' => $lockId, 'usuario_id' => $userId]);
                $row = $lockCategory->fetch();
                if (!is_array($row)) { $this->db->rollBack(); return false; }
                $lockedCategories[$lockId] = $row['tipo'];
            }
            if ($lockedCategories[$categoryId] !== $type) { $this->db->commit(); return false; }

            $movement = $this->db->prepare('SELECT categoria_id FROM movimientos WHERE id = :id AND usuario_id = :usuario_id FOR UPDATE');
            $movement->execute(['id' => $id, 'usuario_id' => $userId]);
            if ((int) $movement->fetchColumn() !== (int) $oldCategoryId) { $this->db->rollBack(); return false; }

            $statement = $this->db->prepare('UPDATE movimientos SET categoria_id = :categoria_id, tipo = :tipo, monto = :monto, descripcion = :descripcion, fecha = :fecha WHERE id = :id AND usuario_id = :usuario_id');
            $statement->execute(['categoria_id' => $categoryId, 'tipo' => $type, 'monto' => $amount, 'descripcion' => $description, 'fecha' => $date, 'id' => $id, 'usuario_id' => $userId]);
            $this->db->commit();
            return true;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $exception;
        }
    }

    public function deleteForUser(int $id, int $userId): bool
    {
        $this->db->beginTransaction();
        try {
            $current = $this->db->prepare('SELECT categoria_id FROM movimientos WHERE id = :id AND usuario_id = :usuario_id');
            $current->execute(['id' => $id, 'usuario_id' => $userId]);
            $categoryId = $current->fetchColumn();
            if ($categoryId === false) { $this->db->commit(); return false; }

            $category = $this->db->prepare('SELECT id FROM categorias WHERE id = :id AND usuario_id = :usuario_id FOR UPDATE');
            $category->execute(['id' => (int) $categoryId, 'usuario_id' => $userId]);
            if ($category->fetchColumn() === false) { $this->db->rollBack(); return false; }

            $movement = $this->db->prepare('SELECT categoria_id FROM movimientos WHERE id = :id AND usuario_id = :usuario_id FOR UPDATE');
            $movement->execute(['id' => $id, 'usuario_id' => $userId]);
            $lockedCategoryId = $movement->fetchColumn();
            if ($lockedCategoryId === false || (int) $lockedCategoryId !== (int) $categoryId) { $this->db->rollBack(); return false; }

            $statement = $this->db->prepare('DELETE FROM movimientos WHERE id = :id AND usuario_id = :usuario_id');
            $statement->execute(['id' => $id, 'usuario_id' => $userId]);
            $deleted = $statement->rowCount() === 1;
            $this->db->commit();
            return $deleted;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $exception;
        }
    }
}
