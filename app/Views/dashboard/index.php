
<section class="hero-card dashboard-card p-3 p-md-4 p-lg-5">

  <!-- Encabezado -->
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
      <span class="badge dashboard-badge mb-2">Tu resumen financiero</span>
      <h1 class="h2 fw-bold mb-1">Dashboard</h1>
      <p class="text-secondary mb-0">
        Hola, <?= htmlspecialchars($user['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>.
        Aquí está el estado de tus movimientos.
      </p>
    </div>

    <a href="/movimientos/nuevo" class="btn btn-primary px-4 py-2">
      + Registrar movimiento
    </a>
  </div>

  <!-- Mensajes -->
  <?php if ($success): ?>
    <div class="alert alert-success" role="status">
      <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
    </div>
  <?php endif; ?>

  <?php if ($errors): ?>
    <div class="alert alert-danger" role="alert">
      <ul class="mb-0">
        <?php foreach ($errors as $message): ?>
          <li><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <!-- Filtros -->
  <article class="dashboard-panel mb-4">
    <div class="d-flex align-items-center gap-2 mb-3">
      <span class="dashboard-section-icon">⌕</span>
      <h2 class="h6 fw-bold mb-0">Filtrar movimientos</h2>
    </div>

    <form method="get" action="/" class="row g-3 align-items-end">
      <div class="col-sm-6 col-lg-3">
        <label for="periodo" class="form-label">Período</label>
        <select id="periodo" name="periodo" class="form-select">
          <option value="todo" <?= $filters['periodo'] === 'todo' ? 'selected' : '' ?>>Todo el historial</option>
          <option value="mes_actual" <?= $filters['periodo'] === 'mes_actual' ? 'selected' : '' ?>>Mes actual</option>
          <option value="mes_anterior" <?= $filters['periodo'] === 'mes_anterior' ? 'selected' : '' ?>>Mes anterior</option>
          <option value="anio_actual" <?= $filters['periodo'] === 'anio_actual' ? 'selected' : '' ?>>Año actual</option>
          <option value="personalizado" <?= $filters['periodo'] === 'personalizado' ? 'selected' : '' ?>>Rango personalizado</option>
        </select>
      </div>

      <div class="col-sm-6 col-lg-3">
        <label for="desde" class="form-label">Desde</label>
        <input class="form-control" type="date" id="desde" name="desde"
          value="<?= htmlspecialchars($filters['desde'], ENT_QUOTES, 'UTF-8') ?>">
      </div>

      <div class="col-sm-6 col-lg-3">
        <label for="hasta" class="form-label">Hasta</label>
        <input class="form-control" type="date" id="hasta" name="hasta"
          value="<?= htmlspecialchars($filters['hasta'], ENT_QUOTES, 'UTF-8') ?>">
      </div>

      <div class="col-sm-6 col-lg-3 d-flex gap-2">
        <button class="btn btn-primary flex-grow-1" type="submit">Aplicar</button>
        <a class="btn btn-outline-secondary" href="/">Restablecer</a>
      </div>

      <div class="col-12 d-flex flex-wrap gap-2">
        <?php $exportQuery = http_build_query($filters); ?>
        <a class="btn btn-success" href="/dashboard/exportar/csv?<?= htmlspecialchars($exportQuery, ENT_QUOTES, 'UTF-8') ?>">
          Descargar estadísticas CSV
        </a>
        <a class="btn btn-outline-primary" href="/dashboard/exportar/json?<?= htmlspecialchars($exportQuery, ENT_QUOTES, 'UTF-8') ?>">
          Descargar estadísticas JSON
        </a>
        <a class="btn btn-outline-info" href="/dashboard/exportar/xlsx?<?= htmlspecialchars($exportQuery, ENT_QUOTES, 'UTF-8') ?>">
          Descargar Excel (.xlsx)
        </a>
      </div>
    </form>
  </article>

  <!-- Resumen financiero -->
  <div class="row g-3 mb-4">

    <div class="col-6 col-xl-3">
      <article class="dashboard-stat stat-balance">
        <span class="stat-label">Saldo del período</span>
        <span class="stat-icon">◈</span>
        <p class="stat-value <?= $summary['saldo'] >= 0 ? 'text-primary' : 'text-danger' ?>">
          $<?= number_format($summary['saldo'], 2, ',', '.') ?>
        </p>
        <span class="stat-caption">Balance disponible</span>
      </article>
    </div>

    <div class="col-6 col-xl-3">
      <article class="dashboard-stat stat-income">
        <span class="stat-label">Ingresos</span>
        <span class="stat-icon">↗</span>
        <p class="stat-value text-success">
          $<?= number_format($summary['ingresos'], 2, ',', '.') ?>
        </p>
        <span class="stat-caption">Dinero recibido</span>
      </article>
    </div>

    <div class="col-6 col-xl-3">
      <article class="dashboard-stat stat-expense">
        <span class="stat-label">Gastos</span>
        <span class="stat-icon">↘</span>
        <p class="stat-value text-danger">
          $<?= number_format($summary['gastos'], 2, ',', '.') ?>
        </p>
        <span class="stat-caption">Dinero utilizado</span>
      </article>
    </div>

    <div class="col-6 col-xl-3">
      <article class="dashboard-stat stat-count">
        <span class="stat-label">Movimientos</span>
        <span class="stat-icon">▤</span>
        <p class="stat-value">
          <?= number_format($summary['cantidad'], 0, ',', '.') ?>
        </p>
        <span class="stat-caption">Registros realizados</span>
      </article>
    </div>

  </div>

  <!-- Gráficos -->
  <div class="row g-4 mb-4">

    <div class="col-lg-7">
      <article class="dashboard-panel h-100">
        <h2 class="h5 fw-bold mb-1">Ingresos y gastos por mes</h2>
        <p class="text-secondary small mb-3">Comparación de tus movimientos</p>
        <div class="chart-wrap">
          <canvas id="comparisonChart" aria-label="Gráfica de ingresos y gastos por mes"></canvas>
        </div>
      </article>
    </div>

    <div class="col-lg-5">
      <article class="dashboard-panel h-100">
        <h2 class="h5 fw-bold mb-1">Gastos por categoría</h2>
        <p class="text-secondary small mb-3">Distribución de tus gastos</p>
        <div class="chart-wrap">
          <canvas id="categoryChart" aria-label="Distribución de gastos por categoría"></canvas>
        </div>
        <?php if (!$categories): ?>
          <p class="text-secondary small mb-0">No hay gastos en este período.</p>
        <?php endif; ?>
      </article>
    </div>

    <div class="col-12">
      <article class="dashboard-panel">
        <h2 class="h5 fw-bold mb-1">Evolución del saldo</h2>
        <p class="text-secondary small mb-3">Comportamiento de tu balance acumulado</p>
        <div class="chart-wrap chart-wrap-wide">
          <canvas id="balanceChart" aria-label="Evolución del saldo acumulado"></canvas>
        </div>
        <?php if (!$evolution): ?>
          <p class="text-secondary small mb-0">No hay movimientos para mostrar la evolución.</p>
        <?php endif; ?>
      </article>
    </div>

  </div>

  <!-- Movimientos recientes -->
  <article class="dashboard-panel">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div>
        <h2 class="h5 fw-bold mb-1">Movimientos recientes</h2>
        <p class="text-secondary small mb-0">Tus últimos registros financieros</p>
      </div>
      <a href="/movimientos" class="dashboard-link">Ver todos →</a>
    </div>

    <?php if (!$recent): ?>
      <p class="text-secondary mb-0">Todavía no hay movimientos en este período.</p>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table dashboard-table align-middle mb-0">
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
            <?php foreach ($recent as $item): ?>
              <tr>
                <td><?= htmlspecialchars(date('d/m/Y', strtotime($item['fecha'])), ENT_QUOTES, 'UTF-8') ?></td>
                <td>
                  <span class="badge <?= $item['tipo'] === 'ingreso' ? 'text-bg-success' : 'text-bg-danger' ?>">
                    <?= $item['tipo'] === 'ingreso' ? 'Ingreso' : 'Gasto' ?>
                  </span>
                </td>
                <td><?= htmlspecialchars($item['categoria'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($item['descripcion'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                <td class="text-end fw-semibold <?= $item['tipo'] === 'ingreso' ? 'text-success' : 'text-danger' ?>">
                  <?= $item['tipo'] === 'gasto' ? '−' : '+' ?>$<?= number_format((float) $item['monto'], 2, ',', '.') ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </article>

</section>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>

<script>
(() => {
  if (typeof Chart === 'undefined') return;

  const monthly = <?= json_encode($monthly, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  const categories = <?= json_encode($categories, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  const evolution = <?= json_encode($evolution, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

  const money = value => '$' + Number(value).toLocaleString('es-CO', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  });

  const base = {
    responsive: true,
    maintainAspectRatio: false
  };

  const cyanPalette = [
    '#0891b2',
    '#06b6d4',
    '#0e7490',
    '#67e8f9',
    '#155e75',
    '#22d3ee',
    '#164e63'
  ];

  new Chart(document.getElementById('comparisonChart'), {
    type: 'bar',
    data: {
      labels: monthly.map(x => x.periodo),
      datasets: [
        {
          label: 'Ingresos',
          data: monthly.map(x => Number(x.ingresos)),
          backgroundColor: '#0891b2',
          borderRadius: 6
        },
        {
          label: 'Gastos',
          data: monthly.map(x => Number(x.gastos)),
          backgroundColor: '#f97373',
          borderRadius: 6
        }
      ]
    },
    options: {
      ...base,
      scales: {
        y: {
          beginAtZero: true,
          ticks: { callback: money }
        }
      }
    }
  });

  new Chart(document.getElementById('categoryChart'), {
    type: 'doughnut',
    data: {
      labels: categories.map(x => x.categoria),
      datasets: [{
        data: categories.map(x => Number(x.total)),
        backgroundColor: categories.map((x, i) =>
          /^#[0-9a-f]{6}$/i.test(x.color || '')
            ? x.color
            : cyanPalette[i % cyanPalette.length]
        ),
        borderWidth: 2,
        borderColor: '#ffffff'
      }]
    },
    options: {
      ...base,
      plugins: {
        legend: { position: 'bottom' }
      }
    }
  });

  new Chart(document.getElementById('balanceChart'), {
    type: 'line',
    data: {
      labels: evolution.map(x => x.fecha),
      datasets: [{
        label: 'Saldo acumulado',
        data: evolution.map(x => Number(x.saldo)),
        borderColor: '#0891b2',
        backgroundColor: '#06b6d422',
        pointBackgroundColor: '#0891b2',
        pointRadius: 4,
        fill: true,
        tension: 0.3
      }]
    },
    options: {
      ...base,
      scales: {
        y: {
          ticks: { callback: money }
        }
      }
    }
  });

})();
</script>
