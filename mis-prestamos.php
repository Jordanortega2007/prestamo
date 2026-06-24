<?php
require_once 'config.php';
require_once 'middleware.php';
requireRole('cliente');
$uid = $_SESSION['usuario_id'];
$filtro = $_GET['filtro'] ?? 'todos';
$where = 'usuario_id=?';
$params = [$uid];
$types = 'i';
if ($filtro === 'pendiente') { $where .= " AND estado='pendiente_de_revision'"; }
elseif ($filtro === 'aprobado') { $where .= " AND estado='aprobado'"; }
elseif ($filtro === 'rechazado') { $where .= " AND estado='rechazado'"; }
elseif ($filtro === 'desembolsado') { $where .= " AND estado='desembolsado'"; }
$solicitudes = db_fetchAll("SELECT * FROM solicitudes WHERE $where ORDER BY created_at DESC", $params, $types);
$titulo = '- Mis Préstamos';
include 'header.php';
?>
<div class="container">
  <h4 class="fw-bold mb-4"><i class="bi bi-wallet-fill"></i> Mis Préstamos</h4>
  <ul class="nav nav-tabs mb-4">
    <li class="nav-item"><a class="nav-link <?= $filtro==='todos'?'active':'' ?>" href="mis-prestamos.php">Todos</a></li>
    <li class="nav-item"><a class="nav-link <?= $filtro==='pendiente'?'active':'' ?>" href="mis-prestamos.php?filtro=pendiente">Pendientes de revisión</a></li>
    <li class="nav-item"><a class="nav-link <?= $filtro==='aprobado'?'active':'' ?>" href="mis-prestamos.php?filtro=aprobado">Aprobados</a></li>
    <li class="nav-item"><a class="nav-link <?= $filtro==='rechazado'?'active':'' ?>" href="mis-prestamos.php?filtro=rechazado">Rechazados</a></li>
    <li class="nav-item"><a class="nav-link <?= $filtro==='desembolsado'?'active':'' ?>" href="mis-prestamos.php?filtro=desembolsado">Desembolsados</a></li>
  </ul>
  <?php if (empty($solicitudes)): ?>
  <div class="card-dashboard"><div class="card-body text-center py-5">
    <div style="font-size:3rem;color:#ccc;"><i class="bi bi-inbox"></i></div>
    <p class="text-muted mt-3">No hay solicitudes en esta categoría.</p>
    <a href="solicitar.php" class="btn btn-loan btn-loan-primary"><i class="bi bi-plus-circle"></i> Solicitar préstamo</a>
  </div></div>
  <?php else: ?>
  <div class="card-dashboard"><div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-loan mb-0">
        <thead><tr><th>Solicitud</th><th>Monto</th><th>Plazo</th><th>Cuota</th><th>Estado</th><th>Fecha</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($solicitudes as $s): ?>
          <tr>
            <td><strong>#S-<?= str_pad($s['id'],4,'0',STR_PAD_LEFT) ?></strong></td>
            <td><?= formatCOP($s['monto']) ?></td>
            <td><?= $s['plazo'] ?> meses</td>
            <td><?= formatCOP($s['cuota_mensual']) ?>/mes</td>
            <td><?= estadoBadge($s['estado']) ?></td>
            <td><?= date('d/m/Y', strtotime($s['created_at'])) ?></td>
            <td><a href="detalle-prestamo.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-loan-primary">Detalle</a></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div></div>
  <?php endif; ?>
</div>
<?php include 'footer.php'; ?>
