<?php
require_once 'config.php';
require_once 'middleware.php';
requireRole('cliente');
$uid = $_SESSION['usuario_id'];
$error = $success = '';
$solicitudes = db_fetchAll("SELECT s.* FROM solicitudes s WHERE s.usuario_id=? AND s.estado='aprobado' ORDER BY s.created_at DESC", [$uid], 'i');
$titulo = '- Pagos';
include 'header.php';
?>
<div class="container">
  <h4 class="fw-bold mb-4"><i class="bi bi-credit-card-fill"></i> Realizar Pago</h4>
  <?php if ($success): ?>
  <div class="alert alert-success alert-loan"><i class="bi bi-check-circle-fill"></i> <?= $success ?></div>
  <?php endif; ?>
  <?php if ($error): ?>
  <div class="alert alert-danger alert-loan"><i class="bi bi-exclamation-triangle-fill"></i> <?= $error ?></div>
  <?php endif; ?>
  <?php if (empty($solicitudes)): ?>
  <div class="card-dashboard"><div class="card-body text-center py-5">
    <div style="font-size:3rem;color:#ccc;"><i class="bi bi-credit-card"></i></div>
    <p class="text-muted mt-3">No tienes préstamos aprobados para realizar pagos.</p>
  </div></div>
  <?php else: ?>
  <?php foreach ($solicitudes as $s): ?>
  <div class="card-dashboard mb-3"><div class="card-body">
    <div class="d-flex justify-content-between align-items-start">
      <div>
        <h6 class="fw-bold mb-1">#S-<?= str_pad($s['id'],4,'0',STR_PAD_LEFT) ?> — <?= formatCOP($s['monto']) ?></h6>
        <small class="text-muted">Cuota mensual: <?= formatCOP($s['cuota_mensual']) ?>/mes</small>
      </div>
      <span class="badge badge-loan badge-aprobado">Aprobado</span>
    </div>
    <form method="POST" action="procesar-pago.php" class="row g-2 mt-3">
      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
      <input type="hidden" name="solicitud_id" value="<?= $s['id'] ?>">
      <div class="col-md-4">
        <input type="number" name="monto_pago" class="form-control" value="<?= $s['cuota_mensual'] ?>" step="100" required>
      </div>
      <div class="col-md-4">
        <select name="metodo_pago" class="form-select" required>
          <option value="">Método de pago</option>
          <option value="transferencia">Transferencia bancaria</option>
          <option value="pse">PSE</option>
          <option value="tarjeta">Tarjeta de crédito/débito</option>
          <option value="efectivo">Efectivo (corresponsal)</option>
        </select>
      </div>
      <div class="col-md-4">
        <button type="submit" class="btn btn-loan btn-loan-primary w-100"><i class="bi bi-send-fill"></i> Pagar <?= formatCOP($s['cuota_mensual']) ?></button>
      </div>
    </form>
  </div></div>
  <?php endforeach; ?>
  <?php endif; ?>
</div>
<?php include 'footer.php'; ?>
