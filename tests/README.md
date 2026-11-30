# Pruebas y validación manual

## Requisitos

- PHP 8.2 o superior y Composer 2.
- Extensiones PHP requeridas por las dependencias, incluida `pdo_mysql` para las pruebas de integración.
- PhpSpreadsheet necesita `mbstring` y `fileinfo` además de extensiones como `zip` y XML. Si están instaladas pero no se cargan en PHP CLI, habilítalas para cada comando con `-d`.
- Las pruebas de integración requieren una base MySQL **desechable** creada con `database/schema.sql`. Configura `.env` para esa base antes de ejecutarlas.

Si `mbstring` y `fileinfo` ya están habilitadas para PHP CLI, instala las dependencias y ejecuta las pruebas unitarias de exportación así:

```bash
composer install
php tests/dashboard_export.php
php tests/dashboard_xlsx.php
php tests/report_pdf.php
```

Si PHP CLI no carga esas extensiones pero están disponibles en su directorio `ext`, se pueden activar solo para los comandos que las necesitan:

```bash
php -d extension=mbstring -d extension=fileinfo composer.phar install
php tests/dashboard_export.php
php -d extension=mbstring -d extension=fileinfo tests/dashboard_xlsx.php
php tests/report_pdf.php
```

Adapta la ruta a `composer.phar` a la instalación local. También puedes activar las extensiones en el `php.ini` que usa CLI y luego volver a ejecutar `composer install` y las pruebas normalmente. Para el servidor integrado, si las extensiones no están habilitadas en la configuración de PHP:

```bash
php -d extension=mbstring -d extension=fileinfo -S 127.0.0.1:8000 -t public
```

## Pruebas de exportación sin base de datos

- `tests/dashboard_export.php`: períodos predefinidos y personalizados, entradas inválidas, salida CSV/JSON, UTF-8, protección de fórmulas y períodos vacíos.
- `tests/dashboard_xlsx.php`: genera y vuelve a abrir el XLSX; verifica las cuatro hojas, valores, formato monetario, fechas, categorías y hojas sin datos. No consulta la base de datos.
- `tests/report_pdf.php`: genera y revisa el PDF, caracteres acentuados, filtros suministrados, resultado vacío y varias páginas. No consulta la base de datos.

Estas pruebas validan los generadores y la resolución de períodos; no simulan una petición HTTP autenticada a las rutas de descarga.

## Pruebas de integración con base de datos

Los siguientes scripts usan la conexión configurada en `.env`:

```bash
php tests/authentication.php
php tests/categories.php
php tests/movements.php
php tests/dashboard.php
php tests/reports.php
php tests/settings.php
```

Comprueban autenticación del modelo; CRUD y aislamiento de categorías; movimientos, compatibilidad de categoría y filtros; períodos, cálculos y aislamiento del dashboard; filtros y resúmenes de reportes; y perfil, contraseña, tema y utilidades CSRF.

**No ejecutes estas pruebas contra una base con datos que quieras conservar.** Crean usuarios, categorías y movimientos, y los eliminan al terminar. No las ejecutes contra `control_gastos`; usa una base desechable. No ejecutan migraciones.

`tests/reports.php` verifica filtros y consultas del modelo, y reproduce la protección de celdas CSV en memoria. No hace una petición HTTP al endpoint `/reportes/exportar`.

## Lista de comprobación manual

Inicia MySQL, configura `.env` e inicia el servidor local con los requisitos de extensiones descritos arriba. Comprueba en el navegador:

1. Sin sesión, abre `/` y confirma la redirección a `/login`; abre una ruta inexistente y confirma la respuesta 404.
2. Registra una cuenta, inicia sesión y cierra sesión. Comprueba que una contraseña incorrecta no permite entrar.
3. Envía formularios de autenticación y CRUD sin `_csrf` o con un token alterado; deben responder 419 y no cambiar datos.
4. Crea categorías de ingreso y gasto; comprueba edición, colores y la protección de categorías con movimientos asociados.
5. Registra ingresos y gastos con distintas fechas. Comprueba edición, eliminación y filtros por fecha, tipo y categoría.
6. Crea una segunda cuenta y confirma que no ve ni cambia categorías o movimientos de la primera.
7. En el dashboard, recorre historial completo, mes actual, mes anterior, año actual y rango personalizado; prueba fechas inválidas e invertidas. Descarga CSV, JSON y XLSX y compara el período y los valores con las tarjetas y gráficas.
8. En reportes, combina filtros, compara resumen y movimientos, y descarga CSV y PDF. Comprueba caracteres acentuados y resultado sin movimientos.
9. Cambia el perfil, la contraseña y el tema; confirma que las preferencias persisten al volver a iniciar sesión.
10. Revisa que los textos de entrada se muestren como texto y no como HTML ejecutable.

Las pruebas automatizadas de modelos no sustituyen estos recorridos HTTP. Para Apache o Nginx, verifica también que el document root sea `public/` y que su runtime PHP tenga las extensiones requeridas.
