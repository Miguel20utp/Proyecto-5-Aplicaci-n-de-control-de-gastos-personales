# Migración de propietario obligatorio en categorías

Las instalaciones nuevas usan `usuario_id NOT NULL` desde `database/schema.sql`. MySQL no actualiza una tabla existente cuando se vuelve a importar un `CREATE TABLE IF NOT EXISTS`, por lo que las instalaciones anteriores requieren una migración aparte.

Antes de ejecutar `2026_11_30_categories_owner_not_null.sql`, selecciona la base correcta y revisa los registros sin propietario:

```sql
SELECT id, nombre, tipo, creado_en
FROM categorias
WHERE usuario_id IS NULL;
```

Si la consulta devuelve filas, detente. Determina el propietario legítimo con información confiable del proyecto y asígnalo mediante una corrección revisada por la persona responsable de esos datos. Esta migración no asigna propietarios ni elimina filas. Si no se puede demostrar el propietario de una fila, no continúes hasta resolver cómo conservarla de forma válida.

Vuelve a ejecutar la consulta y confirma que devuelve cero filas. Después, en una ventana de mantenimiento y con un respaldo reciente, ejecuta `2026_11_30_categories_owner_not_null.sql`. La operación puede esperar por bloqueos de tabla. Verifica después:

```sql
SHOW COLUMNS FROM categorias LIKE 'usuario_id';
SELECT COUNT(*) AS categorias_sin_propietario
FROM categorias
WHERE usuario_id IS NULL;
```

La migración ya se aplicó y verificó en la base de datos utilizada durante el desarrollo. Cada otra instalación existente debe ejecutar este procedimiento explícitamente: primero completa las comprobaciones previas, confirma que no quedan categorías sin propietario y crea un respaldo reciente; luego aplica la migración y realiza las verificaciones posteriores descritas arriba. Importar de nuevo `database/schema.sql` no sustituye este paso.
