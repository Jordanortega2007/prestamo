<?php
require_once 'config.php';
require_once 'middleware.php';
requireAuth();
$uid = $_SESSION['usuario_id'];
$sid = intval($_GET['id'] ?? 0);
if ($sid <= 0) redirect('mis-prestamos.php');

$esAdmin = $_SESSION['rol'] === 'admin';
if ($esAdmin) {
    $sol = db_fetchOne("SELECT s.*, u.nombre as admin_nombre FROM solicitudes s LEFT JOIN usuarios u ON s.admin_id=u.id WHERE s.id=?", [$sid], 'i');
} else {
    $sol = db_fetchOne("SELECT s.*, u.nombre as admin_nombre FROM solicitudes s LEFT JOIN usuarios u ON s.admin_id=u.id WHERE s.id=? AND s.usuario_id=?", [$sid, $uid], 'ii');
}
if (!$sol) {
    $_SESSION['error'] = 'Solicitud no encontrada.';
    redirect('mis-prestamos.php');
}
$historial = obtenerHistorial($sid);
$titulo = '- Solicitud #S-' . str_pad($sid, 4, '0', STR_PAD_LEFT);
include 'header.php';

$mensajeEstado = [
    'pendiente_de_revision' => ['warning', 'Su solicitud está pendiente de revisión por nuestro equipo financiero.'],
    'en_revision' => ['info', 'Su solicitud está siendo evaluada. Verificamos sus datos y capacidad de pago.'],
    'documentacion_requerida' => ['warning', 'Debe enviar los documentos solicitados por el administrador para continuar con el proceso.'],
    'aprobado' => ['success', 'Su préstamo ha sido aprobado. En breve recibirá instrucciones para el desembolso.'],
    'rechazado' => ['danger', 'Su solicitud no fue aprobada. Revise las observaciones del administrador para más detalles.'],
    'desembolsado' => ['success', 'Su préstamo ha sido desembolsado exitosamente.'],
];
$msg = $mensajeEstado[$sol['estado']] ?? ['info', 'Estado actualizado.'];
$capacidad = $sol['ingresos'] > 0 ? ($sol['cuota_mensual'] / $sol['ingresos']) * 100 : 0;
?>
<style>
@media print {
  .navbar, .chat-bubble, .btn, .footer, .no-print { display: none !important; }
  .card-dashboard { box-shadow: none !important; border: 1px solid #ddd !important; break-inside: avoid; }
}
</style>
<div class="container">
  <div class="mb-3 no-print">
    <a href="<?= $esAdmin?'admin/solicitudes.php':'mis-prestamos.php' ?>" class="text-muted small"><i class="bi bi-arrow-left"></i> Volver</a>
  </div>
  <div class="row g-4">
    <div class="col-lg-8">
      <div class="card-dashboard"><div class="card-body">
        <div class="d-flex justify-content-between align-items-start mb-4">
          <h5 class="fw-bold mb-0">Solicitud #S-<?= str_pad($sid,4,'0',STR_PAD_LEFT) ?></h5>
          <div class="d-flex gap-2 align-items-center">
            <?= estadoBadge($sol['estado']) ?>
            <?php if ($esAdmin): ?>
            <a href="admin/pdf.php?id=<?= $sid ?>" class="btn btn-sm btn-loan-outline no-print" target="_blank" title="Descargar PDF"><i class="bi bi-file-pdf"></i></a>
            <?php endif; ?>
            <button onclick="window.print()" class="btn btn-sm btn-loan-outline no-print" title="Imprimir"><i class="bi bi-printer"></i></button>
          </div>
        </div>
        <div class="alert alert-<?= $msg[0] ?> alert-loan"><i class="bi bi-info-circle-fill"></i> <?= $msg[1] ?></div>
        <div class="row g-3">
          <div class="col-6"><div class="info-label">Nombre</div><div class="info-value"><?= htmlspecialchars($sol['nombre']??'', ENT_QUOTES, 'UTF-8') ?></div></div>
          <div class="col-6"><div class="info-label">Documento</div><div class="info-value"><?= htmlspecialchars($sol['documento']??'', ENT_QUOTES, 'UTF-8') ?></div></div>
          <div class="col-6"><div class="info-label">Email</div><div class="info-value"><?= htmlspecialchars($sol['email']??'', ENT_QUOTES, 'UTF-8') ?></div></div>
          <div class="col-6"><div class="info-label">Teléfono</div><div class="info-value"><?= htmlspecialchars($sol['telefono']??'—', ENT_QUOTES, 'UTF-8') ?></div></div>
          <div class="col-6"><div class="info-label">Ciudad</div><div class="info-value"><?= htmlspecialchars($sol['ciudad']??'—', ENT_QUOTES, 'UTF-8') ?></div></div>
          <div class="col-6"><div class="info-label">Edad</div><div class="info-value"><?= intval($sol['edad']?:calcularEdad($sol['fecha_nacimiento'])) ?> años</div></div>
          <div class="col-6"><div class="info-label">Ingresos mensuales</div><div class="info-value"><?= formatCOP($sol['ingresos']?:0) ?>/mes</div></div>
          <div class="col-6"><div class="info-label">Motivo</div><div class="info-value"><?= htmlspecialchars($sol['motivo']??'—', ENT_QUOTES, 'UTF-8') ?></div></div>
          <hr>
          <div class="col-3"><div class="info-label">Monto solicitado</div><div class="info-value"><?= formatCOP($sol['monto']) ?></div></div>
          <div class="col-3"><div class="info-label">Plazo</div><div class="info-value"><?= $sol['plazo'] ?> meses</div></div>
          <div class="col-3"><div class="info-label">Cuota mensual</div><div class="info-value"><?= formatCOP($sol['cuota_mensual']) ?>/mes</div></div>
          <div class="col-3"><div class="info-label">Tasa de interés</div><div class="info-value"><?= number_format($sol['tasa_interes'],1) ?>% EA</div></div>
          <div class="col-6"><div class="info-label">Capacidad de endeudamiento</div>
            <div class="info-value <?= $capacidad > 40 ? 'text-danger' : 'text-success' ?>">
              <?= number_format($capacidad, 1) ?>% de tus ingresos
              <?php if ($capacidad > 40): ?><small class="d-block text-danger">Supera el límite del 40%</small><?php endif; ?>
            </div>
          </div>
          <div class="col-6"><div class="info-label">Documentos</div><div class="info-value">
            <?php if ($sol['documentos_completos']): ?>
            <span class="badge badge-loan badge-aprobado">Completos</span>
            <?php else: ?>
            <span class="badge badge-loan badge-pendiente">Pendientes</span>
            <?php endif; ?>
          </div></div>
          <?php if (!empty($sol['observaciones_admin'])): ?>
          <div class="col-12"><div class="info-label">Observaciones del administrador</div>
            <div class="alert alert-secondary small mt-1"><?= nl2br(htmlspecialchars($sol['observaciones_admin'], ENT_QUOTES, 'UTF-8')) ?></div></div>
          <?php endif; ?>
        </div>
      </div></div>
    </div>
    <div class="col-lg-4">
      <div class="card-dashboard"><div class="card-body">
        <h6 class="fw-bold mb-3"><i class="bi bi-clock-history"></i> Línea de tiempo</h6>
        <ul class="timeline">
          <?php if (empty($historial)): ?>
          <li class="timeline-item"><div class="timeline-marker bg-warning"></div>
            <div class="timeline-content"><strong>Solicitud creada</strong>
              <small class="text-muted d-block"><?= date('d/m/Y H:i', strtotime($sol['created_at'])) ?></small></div></li>
          <?php else: ?>
          <?php
            $colorMap = [
                'pendiente_de_revision' => 'bg-warning',
                'en_revision' => 'bg-info',
                'documentacion_requerida' => 'bg-warning',
                'aprobado' => 'bg-success',
                'rechazado' => 'bg-danger',
                'desembolsado' => 'bg-success',
            ];
          ?>
          <?php foreach ($historial as $h): ?>
          <li class="timeline-item"><div class="timeline-marker <?= $colorMap[$h['estado_nuevo']] ?? 'bg-secondary' ?>"></div>
            <div class="timeline-content">
              <strong><?= ucfirst(str_replace('_', ' ', $h['estado_nuevo'])) ?></strong>
              <small class="text-muted d-block"><?= date('d/m/Y H:i', strtotime($h['created_at'])) ?></small>
              <?php if ($h['usuario_nombre'] && $h['usuario_nombre'] !== 'Sistema'): ?>
              <small class="d-block">por <?= htmlspecialchars($h['usuario_nombre'], ENT_QUOTES, 'UTF-8') ?></small>
              <?php endif; ?>
            </div>
          </li>
          <?php endforeach; ?>
          <?php endif; ?>
        </ul>
      </div></div>
      <div class="card-dashboard mt-3"><div class="card-body">
        <h6 class="fw-bold mb-3"><i class="bi bi-question-circle"></i> ¿Necesitas ayuda?</h6>
        <p class="small text-muted">Si tienes dudas sobre tu solicitud, consulta nuestras <a href="faq.php">preguntas frecuentes</a> o contacta a soporte.</p>
      </div></div>
    </div>
  </div>
</div>
<?php include 'footer.php'; ?>
