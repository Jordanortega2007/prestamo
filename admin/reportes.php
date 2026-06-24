<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../middleware.php';
requireAdmin();
$rango = intval($_GET['rango'] ?? 30);
$dias = max(1, min(365, $rango));
$solicitudesPorEstado = db_fetchAll("SELECT estado, COUNT(*) as total, COALESCE(SUM(monto),0) as suma FROM solicitudes WHERE created_at >= NOW() - INTERVAL ? DAY GROUP BY estado", [$dias], 'i');
$totalMonto = array_sum(array_column($solicitudesPorEstado, 'suma'));
$actividadReciente = db_fetchAll("SELECT * FROM auditoria WHERE created_at >= NOW() - INTERVAL ? DAY ORDER BY created_at DESC LIMIT 50", [$dias], 'i');
$topClientes = db_fetchAll("SELECT u.nombre, u.email, COUNT(s.id) as solicitudes, COALESCE(SUM(s.monto),0) as total_solicitado FROM usuarios u JOIN solicitudes s ON u.id=s.usuario_id WHERE s.created_at >= NOW() - INTERVAL ? DAY GROUP BY u.id ORDER BY total_solicitado DESC LIMIT 10", [$dias], 'i');
$titulo = '- Admin Reportes';
include __DIR__ . '/../header.php';
?>
<div class="container-fluid">
  <div class="row">
    <div class="col-lg-2 px-0"><div class="sidebar"><?php include __DIR__ . '/sidebar.php'; ?></div></div>
    <div class="col-lg-10 px-4">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold mb-0"><i class="bi bi-graph-up"></i> Reportes</h4>
        <div class="d-flex gap-2 align-items-center">
        <div class="btn-group btn-group-sm">
          <a href="exportar.php?tipo=solicitudes" class="btn btn-loan-outline"><i class="bi bi-download"></i> Solicitudes CSV</a>
          <a href="exportar.php?tipo=auditoria&dias=<?= $dias ?>" class="btn btn-loan-outline"><i class="bi bi-download"></i> Auditoría CSV</a>
          <a href="exportar.php?tipo=usuarios" class="btn btn-loan-outline"><i class="bi bi-download"></i> Usuarios CSV</a>
        </div>
        <form method="GET" class="d-flex gap-2 align-items-center">
          <label class="small">Período:</label>
          <select name="rango" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
            <?php foreach ([7=>'7 días',30=>'30 días',90=>'90 días',365=>'1 año'] as $k=>$v): ?>
            <option value="<?= $k ?>" <?= $dias===$k?'selected':'' ?>><?= $v ?></option>
            <?php endforeach; ?>
          </select>
        </form>
      </div></div>
      <div class="row g-3 mb-4">
        <?php foreach ($solicitudesPorEstado as $e): ?>
        <div class="col-md-4"><div class="card-dashboard"><div class="card-body">
          <div class="stat-label"><?= ucfirst(str_replace('_',' ',$e['estado'])) ?></div>
          <div class="stat-value"><?= $e['total'] ?></div>
          <small class="text-muted"><?= formatCOP($e['suma']) ?></small>
        </div></div></div>
        <?php endforeach; ?>
        <div class="col-md-4"><div class="card-dashboard"><div class="card-body">
          <div class="stat-label">Total solicitado</div>
          <div class="stat-value" style="color:var(--success);"><?= formatCOP($totalMonto) ?></div>
        </div></div></div>
      </div>
      <div class="row g-4">
        <div class="col-lg-7"><div class="card-dashboard"><div class="card-body">
          <h5 class="fw-bold mb-3"><i class="bi bi-activity"></i> Auditoría reciente</h5>
          <?php if (empty($actividadReciente)): ?>
          <p class="text-muted">Sin actividad en este período.</p>
          <?php else: ?>
          <div style="max-height:400px;overflow-y:auto;">
            <table class="table table-loan table-sm">
              <thead><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Detalle</th></tr></thead>
              <tbody>
                <?php foreach ($actividadReciente as $a): ?>
                <tr>
                  <td class="small"><?= date('d/m H:i', strtotime($a['created_at'])) ?></td>
                  <td class="small"><?= htmlspecialchars($a['usuario_nombre']??'', ENT_QUOTES, 'UTF-8') ?></td>
                  <td><span class="badge bg-secondary"><?= htmlspecialchars($a['accion'], ENT_QUOTES, 'UTF-8') ?></span></td>
                  <td class="small text-muted"><?= htmlspecialchars(mb_substr($a['detalle']??'',0,80), ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php endif; ?>
        </div></div></div>
        <div class="col-lg-5"><div class="card-dashboard"><div class="card-body">
          <h5 class="fw-bold mb-3"><i class="bi bi-trophy"></i> Top solicitantes</h5>
          <?php if (empty($topClientes)): ?>
          <p class="text-muted">Sin datos en este período.</p>
          <?php else: ?>
          <table class="table table-loan table-sm">
            <thead><tr><th>Cliente</th><th>Solicitudes</th><th>Total</th></tr></thead>
            <tbody>
              <?php foreach ($topClientes as $c): ?>
              <tr><td class="small"><?= htmlspecialchars($c['nombre']??'', ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= $c['solicitudes'] ?></td><td class="small"><?= formatCOP($c['total_solicitado']) ?></td></tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <?php endif; ?>
        </div></div></div>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../footer.php'; ?>
