<section class="hero-card p-4 p-md-5">

  <header class="mb-4">
    <span class="badge text-bg-success-subtle mb-2">Consultas y exportación</span>
    <h1 class="h2 fw-bold mb-1">Reportes</h1>
    <p class="text-secondary mb-0">Filtra tus movimientos y descarga el reporte en CSV o PDF.</p>
  </header>

  <?php if ($errors): ?>
    <div class="alert alert-danger">
      <ul class="mb-0">
        <?php foreach ($errors as $message): ?>
          <li><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <article class="feature-card mb-4">
    <h2 class="h5 fw-bold mb-3">Filtrar movimientos</h2>

    <form method="get" action="/reportes" class="row g-3 align-items-end">

      <div class="col-12 col-md-6 col-xl-3">
        <label class="form-label" for="desde">Fecha inicial</label>
        <input class="form-control" type="date" id="desde" name="desde"
          value="<?= htmlspecialchars($filters['desde'], ENT_QUOTES, 'UTF-8') ?>">
      </div>

      <div class="col-12 col-md-6 col-xl-3">
        <label class="form-label" for="hasta">Fecha final</label>
        <input class="form-control" type="date" id="hasta" name="hasta"
          value="<?= htmlspecialchars($filters['hasta'], ENT_QUOTES, 'UTF-8') ?>">
      </div>

      <div class="col-12 col-md-6 col-xl-2">
        <label class="form-label" for="tipo">Tipo</label>
        <select class="form-select" id="tipo" name="tipo">
          <option value="">Todos</option>
          <option value="ingreso" <?= $filters['tipo'] === 'ingreso' ? 'selected' : '' ?>>Ingresos</option>
          <option value="gasto" <?= $filters['tipo'] === 'gasto' ? 'selected' : '' ?>>Gastos</option>
        </select>
      </div>

      <div class="col-12 col-md-6 col-xl-4">
        <label class="form-label" for="categoria_id">Categoría</label>
        <select class="form-select" id="categoria_id" name="categoria_id">
          <option value="">Todas</option>
          <?php foreach ($categories as $category): ?>
            <option value="<?= (int) $category['id'] ?>"
              <?= $filters['categoria_id'] === (string) $category['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($category['nombre'], ENT_QUOTES, 'UTF-8') ?>
              (<?= htmlspecialchars($category['tipo'], ENT_QUOTES, 'UTF-8') ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-12 col-md-8 col-xl-9">
        <label class="form-label" for="descripcion">Descripción</label>
        <input class="form-control" id="descripcion" name="descripcion"
          maxlength="255"
          value="<?= htmlspecialchars($filters['descripcion'], ENT_QUOTES, 'UTF-8') ?>">
      </div>

      <div class="col-12 col-md-4 col-xl-3 d-flex gap-2">
        <button class="btn btn-primary flex-grow-1" type="submit">Filtrar</button>
        <a class="btn btn-outline-secondary" href="/reportes">Limpiar</a>
      </div>

      <div class="col-12 d-flex flex-wrap gap-2">
        <a class="btn btn-success" href="/reportes/exportar?<?= htmlspecialchars(http_build_query($filters), ENT_QUOTES, 'UTF-8') ?>">
          Descargar CSV
        </a>
        <a class="btn btn-outline-danger" href="/reportes/exportar-pdf?<?= htmlspecialchars(http_build_query($filters), ENT_QUOTES, 'UTF-8') ?>">
          Descargar PDF
        </a>
      </div>

    </form>
  </article>

  <div class="row g-3 mb-4">

    <div class="col-12 col-sm-6 col-xl-3">
      <article class="feature-card">
        <span class="d-block small text-secondary">Total ingresos</span>
        <strong class="d-block">$<?= number_format($summary['ingresos'], 2, ',', '.') ?></strong>
        <small class="d-block">Dinero recibido</small>
      </article>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
      <article class="feature-card">
        <span class="d-block small text-secondary">Total gastos</span>
        <strong class="d-block">$<?= number_format($summary['gastos'], 2, ',', '.') ?></strong>
        <small class="d-block">Dinero utilizado</small>
      </article>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
      <article class="feature-card">
        <span class="d-block small text-secondary">Balance del período</span>
        <strong class="d-block <?= $summary['saldo'] >= 0 ? 'text-success' : 'text-danger' ?>">
          $<?= number_format($summary['saldo'], 2, ',', '.') ?>
        </strong>
        <small class="d-block">Resultado del período</small>
      </article>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
      <article class="feature-card">
        <span class="d-block small text-secondary">Movimientos</span>
        <strong class="d-block"><?= number_format($summary['cantidad'], 0, ',', '.') ?></strong>
        <small class="d-block">Registros encontrados</small>
      </article>
    </div>

  </div>

  <article class="feature-card">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h2 class="h5 fw-bold mb-0">Detalle de movimientos</h2>
      <span class="badge text-bg-info"><?= count($movements) ?> registros</span>
    </div>

    <?php if (!$movements): ?>

      <div class="text-center py-5">
        <h3 class="h5">No hay resultados</h3>
        <p class="text-secondary mb-0">No encontramos movimientos con esos filtros.</p>
      </div>

    <?php else: ?>

      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead>
            <tr>
              <th>Fecha</th>
              <th>Tipo</th>
              <th>Categoría</th>
              <th>Descripción</th>
              <th class="text-end">Valor</th>
            </tr>
          </thead>

          <tbody>
            <?php foreach ($movements as $item): ?>
              <tr>
                <td><?= htmlspecialchars(date('d/m/Y', strtotime($item['fecha'])), ENT_QUOTES, 'UTF-8') ?></td>
                <td>
                  <span class="badge <?= $item['tipo'] === 'ingreso' ? 'text-bg-success' : 'text-bg-warning' ?>">
                    <?= $item['tipo'] === 'ingreso' ? 'Ingreso' : 'Gasto' ?>
                  </span>
                </td>
                <td><?= htmlspecialchars($item['categoria'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($item['descripcion'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                <td class="text-end fw-semibold">
                  $<?= number_format((float) $item['monto'], 2, ',', '.') ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

    <?php endif; ?>
  </article>

</section>
