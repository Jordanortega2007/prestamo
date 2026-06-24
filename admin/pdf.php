<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../middleware.php';
requireAdmin();

$sid = intval($_GET['id'] ?? 0);
if ($sid <= 0) { header('HTTP/1.0 404 Not Found'); echo 'ID inválido'; exit; }

$sol = db_fetchOne("SELECT s.*, u.nombre as cli_nombre, u.email as cli_email FROM solicitudes s JOIN usuarios u ON s.usuario_id=u.id WHERE s.id=?", [$sid], 'i');
if (!$sol) { header('HTTP/1.0 404 Not Found'); echo 'No encontrada'; exit; }

$historial = obtenerHistorial($sid);
$capacidad = $sol['ingresos'] > 0 ? ($sol['cuota_mensual'] / $sol['ingresos']) * 100 : 0;
$adminNombre = $_SESSION['nombre'] ?? 'Administrador';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><title>PDF Solicitud #S-<?= str_pad($sid,4,'0',STR_PAD_LEFT) ?></title>
<style>
  @page { margin: 2cm; }
  body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 12px; color: #333; line-height: 1.5; }
  h1 { color: #1a1a2e; font-size: 22px; margin-bottom: 5px; }
  h2 { color: #1a1a2e; font-size: 14px; border-bottom: 2px solid #e94560; padding-bottom: 5px; margin-top: 20px; }
  table { width: 100%; border-collapse: collapse; margin: 10px 0; }
  th, td { padding: 6px 10px; text-align: left; border-bottom: 1px solid #eee; }
  th { background: #f8f9fa; font-weight: 600; width: 35%; }
  .badge { display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 11px; font-weight: 700; }
  .badge-success { background: #d4edda; color: #155724; }
  .badge-danger { background: #f8d7da; color: #721c24; }
  .badge-warning { background: #fff3cd; color: #856404; }
  .badge-info { background: #d1ecf1; color: #0c5460; }
  .header { text-align: center; padding: 20px 0; border-bottom: 3px solid #1a1a2e; margin-bottom: 20px; }
  .header h1 { margin: 0; } .header h1 span { color: #e94560; }
  .header p { color: #666; font-size: 11px; margin: 5px 0 0; }
  .footer { text-align: center; margin-top: 30px; padding-top: 15px; border-top: 1px solid #ddd; font-size: 10px; color: #999; }
  .observaciones { background: #f8f9fa; padding: 12px; border-radius: 6px; margin: 10px 0; }
</style>
</head>
<body>
<div class="header">
  <h1>Fin<span style="color:#e94560;">Loan</span></h1>
  <p>Créditos Fáciles — Préstamos en Línea · Bogotá, Colombia</p>
  <p><strong>Documento de solicitud de préstamo</strong> — Generado el <?= date('d/m/Y H:i') ?></p>
</div>

<h2>Información de la solicitud</h2>
<table>
  <tr><th>Número de solicitud</th><td>#S-<?= str_pad($sid,4,'0',STR_PAD_LEFT) ?></td></tr>
  <tr><th>Estado actual</th><td><span class="badge badge-<?= $sol['estado']==='aprobado'||$sol['estado']==='desembolsado'?'success':($sol['estado']==='rechazado'?'danger':'warning') ?>"><?= ucfirst(str_replace('_', ' ', $sol['estado'])) ?></span></td></tr>
  <tr><th>Fecha de solicitud</th><td><?= date('d/m/Y H:i', strtotime($sol['created_at'])) ?></td></tr>
  <tr><th>IP de solicitud</th><td><?= htmlspecialchars($sol['ip_solicitud']??'—', ENT_QUOTES, 'UTF-8') ?></td></tr>
</table>

<h2>Datos del cliente</h2>
<table>
  <tr><th>Nombre completo</th><td><?= htmlspecialchars($sol['cli_nombre']??$sol['nombre']??'', ENT_QUOTES, 'UTF-8') ?></td></tr>
  <tr><th>Documento de identidad</th><td><?= htmlspecialchars($sol['documento']??'', ENT_QUOTES, 'UTF-8') ?></td></tr>
  <tr><th>Email</th><td><?= htmlspecialchars($sol['cli_email']??$sol['email']??'', ENT_QUOTES, 'UTF-8') ?></td></tr>
  <tr><th>Teléfono</th><td><?= htmlspecialchars($sol['telefono']??'—', ENT_QUOTES, 'UTF-8') ?></td></tr>
  <tr><th>Ciudad</th><td><?= htmlspecialchars($sol['ciudad']??'—', ENT_QUOTES, 'UTF-8') ?></td></tr>
  <tr><th>Edad</th><td><?= intval($sol['edad']?:calcularEdad($sol['fecha_nacimiento'])) ?> años</td></tr>
  <tr><th>Ingresos mensuales</th><td><?= formatCOP($sol['ingresos']?:0) ?></td></tr>
</table>

<h2>Datos financieros</h2>
<table>
  <tr><th>Monto solicitado</th><td><?= formatCOP($sol['monto']) ?></td></tr>
  <tr><th>Plazo</th><td><?= $sol['plazo'] ?> meses</td></tr>
  <tr><th>Tasa de interés</th><td><?= number_format($sol['tasa_interes'], 1) ?>% EA</td></tr>
  <tr><th>Cuota mensual</th><td><?= formatCOP($sol['cuota_mensual']) ?>/mes</td></tr>
  <tr><th>Capacidad de endeudamiento</th><td><?= number_format($capacidad, 1) ?>% <?= $capacidad > 40 ? '(Supera el límite del 40%)' : '' ?></td></tr>
  <tr><th>Motivo del préstamo</th><td><?= htmlspecialchars($sol['motivo']??'—', ENT_QUOTES, 'UTF-8') ?></td></tr>
  <tr><th>Documentos</th><td><?= $sol['documentos_completos'] ? 'Completos' : 'Pendientes' ?></td></tr>
</table>

<h2>Historial de estados</h2>
<table>
  <tr><th>Fecha</th><th>Estado</th><th>Responsable</th></tr>
  <?php if (empty($historial)): ?>
  <tr><td><?= date('d/m/Y H:i', strtotime($sol['created_at'])) ?></td><td>Creada</td><td>Cliente</td></tr>
  <?php else: ?>
  <?php foreach ($historial as $h): ?>
  <tr><td><?= date('d/m/Y H:i', strtotime($h['created_at'])) ?></td><td><?= ucfirst(str_replace('_', ' ', $h['estado_nuevo'])) ?></td><td><?= htmlspecialchars($h['usuario_nombre'] ?: 'Sistema', ENT_QUOTES, 'UTF-8') ?></td></tr>
  <?php endforeach; ?>
  <?php endif; ?>
</table>

<?php if (!empty($sol['observaciones_admin'])): ?>
<h2>Observaciones del administrador</h2>
<div class="observaciones"><?= nl2br(htmlspecialchars($sol['observaciones_admin'], ENT_QUOTES, 'UTF-8')) ?></div>
<?php endif; ?>

<h2>Firma digital</h2>
<table>
  <tr><th>Revisado por</th><td><?= htmlspecialchars($adminNombre, ENT_QUOTES, 'UTF-8') ?></td></tr>
  <tr><th>Fecha de revisión</th><td><?= $sol['fecha_revision'] ? date('d/m/Y H:i', strtotime($sol['fecha_revision'])) : 'Pendiente' ?></td></tr>
  <tr><th>Documento generado</th><td><?= date('d/m/Y H:i:s') ?></td></tr>
</table>

<div class="footer">
  <p>FinLoan — Créditos Fáciles · NIT 901.123.456-7 · Bogotá, Colombia</p>
  <p>Este documento es un resumen informativo generado automáticamente por el sistema.</p>
  <p>© <?= date('Y') ?> FinLoan. Todos los derechos reservados.</p>
</div>

<script>window.onload = function() { window.print(); }</script>
</body>
</html>
