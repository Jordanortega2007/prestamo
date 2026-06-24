<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../middleware.php';
requireAdmin();
$stats = db_fetchOne("SELECT
  (SELECT COUNT(*) FROM solicitudes) as total,
  (SELECT COUNT(*) FROM solicitudes WHERE estado='pendiente_de_revision') as pendientes,
  (SELECT COUNT(*) FROM solicitudes WHERE estado='en_revision') as en_revision,
  (SELECT COUNT(*) FROM solicitudes WHERE estado='documentacion_requerida') as docs_req,
  (SELECT COUNT(*) FROM solicitudes WHERE estado='aprobado') as aprobados,
  (SELECT COUNT(*) FROM solicitudes WHERE estado='rechazado') as rechazados,
  (SELECT COUNT(*) FROM solicitudes WHERE estado='desembolsado') as desembolsados,
  (SELECT COUNT(*) FROM usuarios WHERE rol='cliente') as clientes,
  (SELECT COUNT(*) FROM auditoria WHERE created_at >= NOW() - INTERVAL 7 DAY) as actividad,
  (SELECT COALESCE(SUM(monto),0) FROM solicitudes) as monto_total,
  (SELECT COALESCE(SUM(monto),0) FROM solicitudes WHERE estado='desembolsado') as monto_desembolsado,
  (SELECT ROUND(AVG(TIMESTAMPDIFF(HOUR, created_at, fecha_revision)),1) FROM solicitudes WHERE fecha_revision IS NOT NULL) as tiempo_promedio_horas");
$totalResueltas = ($stats['aprobados']??0) + ($stats['rechazados']??0);
$tasaAprobacion = $totalResueltas > 0 ? round(($stats['aprobados']/$totalResueltas)*100, 1) : 0;
$activas = ($stats['pendientes']??0) + ($stats['en_revision']??0) + ($stats['docs_req']??0);
$solicitudes = db_fetchAll("SELECT s.*, u.nombre as cliente_nombre FROM solicitudes s JOIN usuarios u ON s.usuario_id=u.id WHERE s.estado IN ('pendiente_de_revision','en_revision','documentacion_requerida') ORDER BY s.created_at DESC LIMIT 10");
$titulo = '- Admin Panel';
include __DIR__ . '/../header.php';
?>
<div class="container-fluid">
  <div class="row">
    <div class="col-lg-2 px-0">
      <div class="sidebar">
        <div class="px-3 mb-3"><h6 class="text-white-50 text-uppercase small fw-bold">Admin Panel</h6></div>
        <nav class="nav flex-column">
          <a class="nav-link active" href="index.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
          <a class="nav-link" href="solicitudes.php"><i class="bi bi-file-earmark-text"></i> Solicitudes</a>
          <a class="nav-link" href="usuarios.php"><i class="bi bi-people"></i> Usuarios</a>
          <a class="nav-link" href="faq.php"><i class="bi bi-question-circle"></i> FAQ</a>
          <a class="nav-link" href="reportes.php"><i class="bi bi-graph-up"></i> Reportes</a>
          <a class="nav-link" href="../tests/ejecutar.php"><i class="bi bi-bug-fill"></i> QA Tests</a>
          <a class="nav-link" href="../dashboard.php"><i class="bi bi-arrow-left"></i> Salir</a>
        </nav>
      </div>
    </div>
    <div class="col-lg-10 px-4">
      <h4 class="fw-bold mb-4"><i class="bi bi-shield-fill"></i> Panel de Administración</h4>
      <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card-dashboard"><div class="card-body">
          <div class="stat-label">Pendientes</div>
          <div class="stat-value" style="color:var(--warning);"><?= $stats['pendientes']??0 ?></div>
          <div class="stat-label mt-2">Monto total solicitado</div>
          <div class="fw-bold small"><?= formatCOP($stats['monto_total']??0) ?></div>
        </div></div></div>
        <div class="col-md-3"><div class="card-dashboard"><div class="card-body">
          <div class="stat-label">En revisión</div>
          <div class="stat-value" style="color:#0984e3;"><?= $stats['en_revision']??0 ?></div>
          <div class="stat-label mt-2">Docs requeridos</div>
          <div class="fw-bold small" style="color:#e17055;"><?= $stats['docs_req']??0 ?></div>
        </div></div></div>
        <div class="col-md-3"><div class="card-dashboard"><div class="card-body">
          <div class="stat-label">Aprobados</div>
          <div class="stat-value" style="color:var(--success);"><?= $stats['aprobados']??0 ?></div>
          <div class="stat-label mt-2">Rechazados</div>
          <div class="fw-bold small" style="color:var(--danger);"><?= $stats['rechazados']??0 ?></div>
        </div></div></div>
        <div class="col-md-3"><div class="card-dashboard"><div class="card-body">
          <div class="stat-label">Tasa de aprobación</div>
          <div class="stat-value" style="color:var(--info);"><?= $tasaAprobacion ?>%</div>
          <div class="stat-label mt-2">Tiempo promedio respuesta</div>
          <div class="fw-bold small"><?= $stats['tiempo_promedio_horas'] ? round($stats['tiempo_promedio_horas'],1) . ' horas' : '—' ?></div>
        </div></div></div>
      </div>
      <div class="row g-3 mb-4">
        <div class="col-md-4"><div class="card-dashboard"><div class="card-body">
          <div class="stat-label">Total clientes</div>
          <div class="stat-value"><?= $stats['clientes']??0 ?></div>
        </div></div></div>
        <div class="col-md-4"><div class="card-dashboard"><div class="card-body">
          <div class="stat-label">Desembolsados</div>
          <div class="stat-value" style="color:var(--success);"><?= $stats['desembolsados']??0 ?></div>
          <div class="fw-bold small"><?= formatCOP($stats['monto_desembolsado']??0) ?></div>
        </div></div></div>
        <div class="col-md-4"><div class="card-dashboard"><div class="card-body">
          <div class="stat-label">Actividad (7 días)</div>
          <div class="stat-value"><?= $stats['actividad']??0 ?> eventos</div>
          <div class="stat-label mt-2">Solicitudes activas</div>
          <div class="fw-bold small"><?= $activas ?></div>
        </div></div></div>
      </div>
      <div class="card-dashboard"><div class="card-body">
        <h5 class="fw-bold mb-3"><i class="bi bi-clock-history"></i> Solicitudes pendientes de revisión</h5>
        <?php if (empty($solicitudes)): ?>
        <p class="text-muted text-center py-4">No hay solicitudes pendientes.</p>
        <?php else: ?>
        <div class="table-responsive">
          <table class="table table-loan">
            <thead><tr><th>#</th><th>Cliente</th><th>Monto</th><th>Plazo</th><th>Estado</th><th>Fecha</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($solicitudes as $s): ?>
              <tr>
                <td><strong>#S-<?= str_pad($s['id'],4,'0',STR_PAD_LEFT) ?></strong></td>
                <td><?= htmlspecialchars($s['cliente_nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= formatCOP($s['monto']) ?></td>
                <td><?= $s['plazo'] ?> meses</td>
                <td><?= estadoBadge($s['estado']) ?></td>
                <td><?= date('d/m/Y', strtotime($s['created_at'])) ?></td>
                <td><a href="solicitudes.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-loan-primary">Revisar</a></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div></div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../footer.php'; ?>
