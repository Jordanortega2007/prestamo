<?php
require_once 'config.php';
require_once 'middleware.php';
requireAuth();
$uid = $_SESSION['usuario_id'];
$stats = db_fetchOne("SELECT
  (SELECT COUNT(*) FROM solicitudes WHERE usuario_id=?) as total,
  (SELECT COUNT(*) FROM solicitudes WHERE usuario_id=? AND estado='pendiente_de_revision') as pendientes,
  (SELECT COUNT(*) FROM solicitudes WHERE usuario_id=? AND estado='aprobado') as aprobados,
  (SELECT COUNT(*) FROM solicitudes WHERE usuario_id=? AND estado='rechazado') as rechazados",
  [$uid, $uid, $uid, $uid], 'iiii');
$solicitudes = db_fetchAll("SELECT * FROM solicitudes WHERE usuario_id=? ORDER BY created_at DESC LIMIT 5", [$uid], 'i');
$notificaciones = db_fetchAll("SELECT * FROM notificaciones WHERE usuario_id=? ORDER BY created_at DESC LIMIT 5", [$uid], 'i');
$titulo = '- Dashboard';
$noHeader = true;
include 'header.php';
?>
<div class="container">
  <h4 class="fw-bold mb-4"><i class="bi bi-grid-1x2-fill"></i> Dashboard</h4>
  <div class="row g-3 mb-4">
    <div class="col-md-3"><div class="card-dashboard"><div class="card-body">
      <div class="stat-label">Total solicitudes</div>
      <div class="stat-value"><?= $stats['total']??0 ?></div>
    </div></div></div>
    <div class="col-md-3"><div class="card-dashboard"><div class="card-body">
      <div class="stat-label">Pendientes</div>
      <div class="stat-value" style="color:var(--warning);"><?= $stats['pendientes']??0 ?></div>
    </div></div></div>
    <div class="col-md-3"><div class="card-dashboard"><div class="card-body">
      <div class="stat-label">Aprobados</div>
      <div class="stat-value" style="color:var(--success);"><?= $stats['aprobados']??0 ?></div>
    </div></div></div>
    <div class="col-md-3"><div class="card-dashboard"><div class="card-body">
      <div class="stat-label">Rechazados</div>
      <div class="stat-value" style="color:var(--danger);"><?= $stats['rechazados']??0 ?></div>
    </div></div></div>
  </div>
  <div class="row g-4">
    <div class="col-lg-8">
      <div class="card-dashboard"><div class="card-body">
        <h5 class="fw-bold mb-3"><i class="bi bi-clock-history"></i> Mis Solicitudes</h5>
        <?php if (empty($solicitudes)): ?>
        <div class="text-center py-4">
          <p class="text-muted">No tienes solicitudes aún.</p>
          <a href="solicitar.php" class="btn btn-loan btn-loan-primary"><i class="bi bi-plus-circle"></i> Solicitar préstamo</a>
        </div>
        <?php else: ?>
        <div class="table-responsive">
          <table class="table table-loan">
            <thead><tr><th>#</th><th>Monto</th><th>Plazo</th><th>Estado</th><th>Fecha</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($solicitudes as $s): ?>
              <tr>
                <td><strong>#S-<?= str_pad($s['id'],4,'0',STR_PAD_LEFT) ?></strong></td>
                <td><?= formatCOP($s['monto']) ?></td>
                <td><?= $s['plazo'] ?> meses</td>
                <td><?= estadoBadge($s['estado']) ?></td>
                <td><?= date('d/m/Y', strtotime($s['created_at'])) ?></td>
                <td><a href="detalle-prestamo.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-loan-primary">Ver</a></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <a href="mis-prestamos.php" class="btn btn-sm btn-loan-outline mt-2">Ver todas</a>
        <?php endif; ?>
      </div></div>
    </div>
    <div class="col-lg-4">
      <div class="card-dashboard"><div class="card-body">
        <h5 class="fw-bold mb-3"><i class="bi bi-bell-fill"></i> Notificaciones</h5>
        <?php if (empty($notificaciones)): ?>
        <p class="text-muted small">No hay notificaciones recientes.</p>
        <?php else: ?>
        <?php foreach ($notificaciones as $n): ?>
        <div class="notification-item <?= $n['tipo'] ?>">
          <div class="d-flex justify-content-between">
            <strong class="small"><?= htmlspecialchars($n['titulo'], ENT_QUOTES, 'UTF-8') ?></strong>
            <small class="text-muted"><?= date('d/m H:i', strtotime($n['created_at'])) ?></small>
          </div>
          <p class="small mb-0"><?= htmlspecialchars($n['mensaje'], ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
      </div></div>
    </div>
  </div>
</div>
<?php include 'footer.php'; ?>
