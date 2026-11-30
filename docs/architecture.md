# Arquitectura

La aplicación está implementada en PHP 8.2 o superior con arquitectura MVC, PDO y autoload PSR-4 de Composer (`App\` desde `app/`). Usa MySQL o MariaDB para persistir cuentas, categorías, movimientos y preferencias.

## Estructura y responsabilidades

- `public/index.php` es el front controller. Carga Composer y `.env`, configura el manejo de errores, registra las rutas y despacha la petición.
- `app/Services/Router.php` resuelve rutas estáticas según método HTTP y ruta.
- `app/Controllers/` implementa las acciones web: exige autenticación cuando corresponde, valida entradas, coordina modelos y servicios y renderiza vistas o respuestas de descarga.
- `app/Models/` contiene consultas PDO. `Dashboard` obtiene resumen, comparación mensual, gastos por categoría y evolución del saldo; `Report` obtiene movimientos y resumen aplicando filtros.
- `app/Middleware/AuthMiddleware.php` exige que exista un usuario autenticado antes de acceder a las secciones privadas.
- `app/Services/Session.php` configura la sesión, cookies, protección CSRF y mensajes flash.
- `app/Services/DashboardExport.php` genera CSV y JSON de las estadísticas del dashboard.
- `app/Services/DashboardXlsxExport.php` genera libros XLSX con PhpSpreadsheet.
- `app/Services/ReportPdf.php` genera los reportes PDF con FPDF.
- `app/Views/` contiene las páginas PHP y el layout común.
- `app/Config/` carga variables de entorno y administra la conexión PDO.
- `database/schema.sql` define las tablas y relaciones.

## Rutas principales

Las rutas se declaran en `public/index.php`; los parámetros de filtros viajan como query string.

| Método | Ruta | Acción |
| --- | --- | --- |
| GET/POST | `/register` | Registro de cuenta |
| GET/POST | `/login` | Inicio de sesión |
| POST | `/logout` | Cierre de sesión con CSRF |
| GET | `/` | Dashboard, filtros por período y estadísticas |
| GET | `/dashboard/exportar/csv` | Estadísticas del dashboard en CSV |
| GET | `/dashboard/exportar/json` | Estadísticas del dashboard en JSON |
| GET | `/dashboard/exportar/xlsx` | Estadísticas del dashboard en Excel XLSX |
| GET/POST | `/categorias`, `/categorias/nueva`, `/categorias/editar`, `/categorias/actualizar`, `/categorias/eliminar` | Gestión de categorías |
| GET/POST | `/movimientos`, `/movimientos/nuevo`, `/movimientos/editar`, `/movimientos/actualizar`, `/movimientos/eliminar` | Gestión de movimientos |
| GET | `/reportes` | Reportes de movimientos y filtros |
| GET | `/reportes/exportar` | Movimientos filtrados en CSV |
| GET | `/reportes/exportar-pdf` | Reporte filtrado en PDF |
| GET/POST | `/configuracion`, `/configuracion/perfil`, `/configuracion/contrasena`, `/configuracion/tema` | Perfil y preferencias |

## Seguridad y aislamiento de datos

Las acciones privadas de los controladores llaman a `AuthMiddleware::requireUser()`. Para consultas y cambios asociados a una cuenta, se pasa el ID del usuario de sesión al modelo; las consultas de movimientos y categorías limitan los resultados a ese propietario. Los filtros de categoría también validan que la categoría pertenezca al usuario.

Las rutas de exportación del dashboard y de reportes exigen autenticación y generan archivos con los datos consultados para el ID de usuario autenticado. Los formularios que modifican información usan POST y validan un token CSRF. Las vistas escapan texto con `htmlspecialchars`; CSV protege celdas que podrían interpretarse como fórmulas y XLSX almacena las etiquetas como texto.

## Exportaciones y dependencias

- FPDF (`setasign/fpdf`) produce el PDF de reportes. Convierte el texto UTF-8 a una codificación compatible con sus fuentes estándar.
- PhpSpreadsheet (`phpoffice/phpspreadsheet`) escribe archivos XLSX. El libro de estadísticas contiene las hojas **Resumen general**, **Comparación mensual**, **Gastos por categoría** y **Evolución del saldo**.
- `DashboardExport` conserva la estructura JSON y genera CSV UTF-8 de las estadísticas, usando las consultas existentes del modelo `Dashboard`.

PhpSpreadsheet requiere extensiones PHP como `mbstring`, `fileinfo`, `zip` y XML. Consulta `README.md` y `tests/README.md` para los requisitos de instalación y los comandos de ejecución.
