
<!doctype html>
<html lang="es" data-bs-theme="<?= ($theme ?? 'claro') === 'oscuro' ? 'dark' : 'light' ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Control personal de gastos">
  <title><?= htmlspecialchars(($title ?? 'Inicio') . ' | ' . (getenv('APP_NAME') ?: 'Gastos Personales'), ENT_QUOTES, 'UTF-8') ?></title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="/assets/css/app.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark site-nav shadow-sm">
  <div class="container">

    <a class="navbar-brand d-flex align-items-center gap-2" href="/">
      <img
        src="/assets/img/gastos-personales.png"
        alt="Logo de Gastos Personales"
        class="site-logo"
      >
      <span class="fw-bold">Gastos Personales</span>
    </a>

    <button
      class="navbar-toggler"
      type="button"
      data-bs-toggle="collapse"
      data-bs-target="#mainNavbar"
      aria-controls="mainNavbar"
      aria-expanded="false"
      aria-label="Abrir menú de navegación"
    >
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="mainNavbar">
      <div class="navbar-nav ms-auto align-items-lg-center gap-lg-3">

        <?php if (!empty($_SESSION['user']['id'])): ?>

          <a class="nav-link" href="/">Dashboard</a>
          <a class="nav-link" href="/movimientos">Movimientos</a>
          <a class="nav-link" href="/categorias">Categorías</a>
          <a class="nav-link" href="/reportes">Reportes</a>
          <a class="nav-link" href="/configuracion">Configuración</a>

          <span class="navbar-text text-white">
            <?= htmlspecialchars($_SESSION['user']['nombre'], ENT_QUOTES, 'UTF-8') ?>
          </span>

          <form method="post" action="/logout" class="m-0">
            <input
              type="hidden"
              name="_csrf"
              value="<?= htmlspecialchars(\App\Services\Session::csrfToken(), ENT_QUOTES, 'UTF-8') ?>"
            >
            <button class="btn btn-outline-light btn-sm" type="submit">
              Cerrar sesión
            </button>
          </form>

        <?php else: ?>

          <a class="btn btn-outline-light btn-sm" href="/login">
            Iniciar sesión
          </a>

        <?php endif; ?>

      </div>
    </div>
  </div>
</nav>

<main class="container py-5">
  <?= $content ?>
</main>

<footer class="container py-4 text-center text-secondary small">
  Una forma más clara de cuidar tu dinero.
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
