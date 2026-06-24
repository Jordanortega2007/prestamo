<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../middleware.php';
require_once __DIR__ . '/../lib/mail.php';
require_once __DIR__ . '/../lib/redis.php';
requireAdmin();
$uid = $_SESSION['usuario_id'];
$accion = $_GET['action'] ?? '';
$sid = intval($_GET['id'] ?? 0);

// CAMBIAR ESTADO
if ($sid && $accion && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $sol = db_fetchOne("SELECT s.*, u.nombre as cli_nombre, u.email as cli_email FROM solicitudes s JOIN usuarios u ON s.usuario_id=u.id WHERE s.id=?", [$sid], 'i');
    if (!$sol) { $_SESSION['error'] = 'Solicitud no encontrada.'; redirect('admin/solicitudes.php'); }

    $estadosValidos = ['en_revision', 'documentacion_requerida', 'aprobado', 'rechazado', 'desembolsado'];
    if (!in_array($accion, $estadosValidos)) { $_SESSION['error'] = 'Acción no válida.'; redirect('admin/solicitudes.php'); }

    if ($accion === 'aprobado' && $sol['estado'] === 'aprobado') { $_SESSION['error'] = 'Ya fue aprobada.'; redirect('admin/solicitudes.php?id=' . $sid); }
    if ($accion === 'rechazado' && $sol['estado'] === 'rechazado') { $_SESSION['error'] = 'Ya fue rechazada.'; redirect('admin/solicitudes.php?id=' . $sid); }
    if ($accion === 'desembolsado' && $sol['estado'] !== 'aprobado') { $_SESSION['error'] = 'Solo se puede desembolsar una solicitud aprobada.'; redirect('admin/solicitudes.php?id=' . $sid); }

    $observaciones = trim($_POST['observaciones'] ?? '');
    $detalleAccion = '';

    if ($accion === 'aprobado') {
        if (!$sol['documentos_completos']) {
            $_SESSION['error'] = 'No se puede aprobar sin documentos completos.';
            redirect("admin/solicitudes.php?id=$sid");
        }
        $datos_ok = $_POST['datos_verificados'] ?? '';
        if ($datos_ok !== '1') {
            $_SESSION['error'] = 'Debes confirmar la verificación de datos personales.';
            redirect("admin/solicitudes.php?id=$sid");
        }
        $cuota = floatval($sol['cuota_mensual']);
        $ingresos = floatval($sol['ingresos']);
        if ($ingresos > 0 && ($cuota / $ingresos) > 0.4) {
            $_SESSION['error'] = 'No se puede aprobar: la cuota (' . formatCOP($cuota) . ') excede el 40% de los ingresos (' . formatCOP($ingresos) . ').';
            redirect("admin/solicitudes.php?id=$sid");
        }
        $detalleAccion = "Préstamo #S-" . str_pad($sid,4,'0',STR_PAD_LEFT) . " aprobado";
        notificar($sol['usuario_id'], 'Préstamo aprobado', "Tu préstamo #S-" . str_pad($sid,4,'0',STR_PAD_LEFT) . " ha sido aprobado.", 'exito');
        queueMail('loan_status', ['email' => $sol['cli_email'], 'nombre' => $sol['cli_nombre'], 'solicitud_id' => $sid, 'estado' => 'aprobado', 'observaciones' => $observaciones]);
    } elseif ($accion === 'rechazado') {
        if (empty($observaciones)) {
            $_SESSION['error'] = 'Debes indicar el motivo del rechazo.';
            redirect("admin/solicitudes.php?id=$sid");
        }
        $detalleAccion = "Préstamo #S-" . str_pad($sid,4,'0',STR_PAD_LEFT) . " rechazado. Motivo: $observaciones";
        notificar($sol['usuario_id'], 'Préstamo rechazado', "Tu préstamo #S-" . str_pad($sid,4,'0',STR_PAD_LEFT) . " ha sido rechazado. Motivo: $observaciones", 'error');
        queueMail('loan_status', ['email' => $sol['cli_email'], 'nombre' => $sol['cli_nombre'], 'solicitud_id' => $sid, 'estado' => 'rechazado', 'observaciones' => $observaciones]);
    } elseif ($accion === 'documentacion_requerida') {
        if (empty($observaciones)) {
            $_SESSION['error'] = 'Debes especificar qué documentos se requieren.';
            redirect("admin/solicitudes.php?id=$sid");
        }
        $detalleAccion = "Se solicitaron documentos adicionales para #S-" . str_pad($sid,4,'0',STR_PAD_LEFT);
        notificar($sol['usuario_id'], 'Documentación requerida', "Se requieren documentos adicionales para tu solicitud #S-" . str_pad($sid,4,'0',STR_PAD_LEFT) . ". Revisa las observaciones.", 'advertencia');
        queueMail('document_request', ['email' => $sol['cli_email'], 'nombre' => $sol['cli_nombre'], 'solicitud_id' => $sid, 'observaciones' => $observaciones]);
    } elseif ($accion === 'en_revision') {
        $detalleAccion = "Solicitud #S-" . str_pad($sid,4,'0',STR_PAD_LEFT) . " pasó a revisión";
        notificar($sol['usuario_id'], 'Solicitud en revisión', "Tu solicitud #S-" . str_pad($sid,4,'0',STR_PAD_LEFT) . " está siendo revisada.", 'info');
        queueMail('loan_status', ['email' => $sol['cli_email'], 'nombre' => $sol['cli_nombre'], 'solicitud_id' => $sid, 'estado' => 'en_revision']);
    } elseif ($accion === 'desembolsado') {
        $detalleAccion = "Préstamo #S-" . str_pad($sid,4,'0',STR_PAD_LEFT) . " desembolsado";
        notificar($sol['usuario_id'], 'Préstamo desembolsado', "Tu préstamo #S-" . str_pad($sid,4,'0',STR_PAD_LEFT) . " ha sido desembolsado.", 'exito');
        queueMail('loan_status', ['email' => $sol['cli_email'], 'nombre' => $sol['cli_nombre'], 'solicitud_id' => $sid, 'estado' => 'desembolsado']);
    }

    $estadoAnterior = $sol['estado'];
    $approvedBy = ($accion === 'aprobado') ? $uid : null;
    $reviewedBy = $uid;
    $decisionDate = ($accion === 'aprobado' || $accion === 'rechazado') ? date('Y-m-d H:i:s') : null;
    db_query("UPDATE solicitudes SET estado=?, observaciones_admin=?, admin_comments=?, admin_id=?, fecha_revision=NOW(), review_date=NOW(), decision_date=?, approved_by=?, reviewed_by=? WHERE id=?",
        [$accion, $observaciones, $observaciones, $uid, $decisionDate, $approvedBy, $reviewedBy, $sid], 'sssssiii');
    auditoria_registrar(ucfirst($accion), $detalleAccion);
    registrarHistorial($sid, $accion, $estadoAnterior, $observaciones);
    $_SESSION['success'] = 'Estado actualizado correctamente.';
    redirect('admin/solicitudes.php');
}

// MARCAR DOCUMENTOS COMO COMPLETOS
if ($accion === 'documentos' && $sid) {
    $sol = db_fetchOne("SELECT estado FROM solicitudes WHERE id=?", [$sid], 'i');
    db_query("UPDATE solicitudes SET documentos_completos=TRUE WHERE id=?", [$sid], 'i');
    auditoria_registrar('Documentos marcados como completos', "Solicitud #S-$sid");
    registrarHistorial($sid, $sol['estado'], $sol['estado'], 'Documentos marcados como completos');
    $_SESSION['success'] = 'Documentos marcados como completos.';
    redirect("admin/solicitudes.php?id=$sid");
}

// GUARDAR OBSERVACIONES
if ($accion === 'observaciones' && $sid && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $observaciones = trim($_POST['observaciones'] ?? '');
    db_query("UPDATE solicitudes SET observaciones_admin=? WHERE id=?", [$observaciones, $sid], 'si');
    auditoria_registrar('Observaciones actualizadas', "Solicitud #S-$sid");
    $_SESSION['success'] = 'Observaciones guardadas.';
    redirect("admin/solicitudes.php?id=$sid");
}

$detalle = null;
$idDetalle = intval($_GET['id'] ?? 0);
if ($idDetalle > 0) {
    $detalle = db_fetchOne("SELECT s.*, u.nombre as cli_nombre, u.email as cli_email, u.telefono as cli_telefono, u.created_at as cli_registro FROM solicitudes s JOIN usuarios u ON s.usuario_id=u.id WHERE s.id=?", [$idDetalle], 'i');
}

$filtroEstado = $_GET['estado'] ?? 'pendiente_de_revision';
if (!in_array($filtroEstado, ['pendiente_de_revision','en_revision','documentacion_requerida','aprobado','rechazado','desembolsado'])) {
    $filtroEstado = 'pendiente_de_revision';
}
$sqlWhere = "s.estado=?";
$sqlParams = [$filtroEstado];
$sqlTypes = 's';
$solicitudes = db_fetchAll("SELECT s.*, u.nombre as cliente_nombre FROM solicitudes s JOIN usuarios u ON s.usuario_id=u.id WHERE $sqlWhere ORDER BY s.created_at DESC", $sqlParams, $sqlTypes);

$titulo = '- Admin Solicitudes';
include __DIR__ . '/../header.php';
?>
<div class="container-fluid">
  <div class="row">
    <div class="col-lg-2 px-0">
      <div class="sidebar"><?php include __DIR__ . '/sidebar.php'; ?></div>
    </div>
    <div class="col-lg-10 px-4">
      <?php foreach (['success','error'] as $msg):
        if (isset($_SESSION[$msg])): ?>
      <div class="alert alert-<?= $msg==='success'?'success':'danger' ?> alert-loan">
        <i class="bi bi-<?= $msg==='success'?'check':'exclamation' ?>-circle-fill"></i>
        <?= $_SESSION[$msg]; unset($_SESSION[$msg]); ?>
      </div>
      <?php endif; endforeach; ?>

      <?php if ($detalle): ?>
      <div class="mb-3"><a href="solicitudes.php" class="text-muted small"><i class="bi bi-arrow-left"></i> Volver</a></div>
      <div class="row g-4">
        <div class="col-lg-8">
          <div class="card-dashboard"><div class="card-body">
            <div class="d-flex justify-content-between align-items-start mb-4">
              <h5 class="fw-bold mb-0">Solicitud #S-<?= str_pad($idDetalle,4,'0',STR_PAD_LEFT) ?></h5>
              <div class="d-flex gap-2 align-items-center">
                <?= estadoBadge($detalle['estado']) ?>
                <a href="exportar.php?tipo=solicitudes" class="btn btn-sm btn-loan-outline" title="Exportar"><i class="bi bi-download"></i></a>
                <a href="pdf.php?id=<?= $idDetalle ?>" class="btn btn-sm btn-loan-outline" title="Descargar PDF" target="_blank"><i class="bi bi-file-pdf"></i></a>
                <button onclick="window.print()" class="btn btn-sm btn-loan-outline" title="Imprimir"><i class="bi bi-printer"></i></button>
              </div>
            </div>
            <div class="row g-3">
              <div class="col-6"><div class="info-label">Cliente</div><div class="info-value"><?= htmlspecialchars($detalle['cli_nombre']??'', ENT_QUOTES, 'UTF-8') ?></div></div>
              <div class="col-6"><div class="info-label">Email</div><div class="info-value"><?= htmlspecialchars($detalle['cli_email']??'', ENT_QUOTES, 'UTF-8') ?></div></div>
              <div class="col-4"><div class="info-label">Documento</div><div class="info-value"><?= htmlspecialchars($detalle['documento']??'', ENT_QUOTES, 'UTF-8') ?></div></div>
              <div class="col-4"><div class="info-label">Teléfono</div><div class="info-value"><?= htmlspecialchars($detalle['telefono']??'—', ENT_QUOTES, 'UTF-8') ?></div></div>
              <div class="col-4"><div class="info-label">Ciudad</div><div class="info-value"><?= htmlspecialchars($detalle['ciudad']??'—', ENT_QUOTES, 'UTF-8') ?></div></div>
              <div class="col-4"><div class="info-label">Edad</div><div class="info-value"><?= intval($detalle['edad']?:calcularEdad($detalle['fecha_nacimiento'])) ?> años</div></div>
              <div class="col-4"><div class="info-label">Score crediticio</div><div class="info-value"><?= intval($detalle['score_crediticio']?:700) ?> pts</div></div>
              <div class="col-4"><div class="info-label">Cliente desde</div><div class="info-value"><?= date('d/m/Y', strtotime($detalle['cli_registro'])) ?></div></div>
              <div class="col-6"><div class="info-label">Ingresos</div><div class="info-value"><?= formatCOP($detalle['ingresos']?:0) ?>/mes</div></div>
              <div class="col-6"><div class="info-label">Verificación</div><div class="info-value">
                <?php if ($detalle['documentos_completos']): ?>
                <span class="badge badge-loan badge-aprobado">Verificada</span>
                <?php else: ?>
                <span class="badge badge-loan badge-pendiente">Pendiente</span>
                <?php endif; ?>
              </div></div>
              <hr>
              <div class="col-3"><div class="info-label">Monto</div><div class="info-value"><?= formatCOP($detalle['monto']) ?></div></div>
              <div class="col-3"><div class="info-label">Plazo</div><div class="info-value"><?= $detalle['plazo'] ?> meses</div></div>
              <div class="col-3"><div class="info-label">Cuota mensual</div><div class="info-value"><?= formatCOP($detalle['cuota_mensual']) ?>/mes</div></div>
              <div class="col-3"><div class="info-label">Tasa interés</div><div class="info-value"><?= number_format($detalle['tasa_interes'],1) ?>% EA</div></div>
              <div class="col-4"><div class="info-label">Capacidad deuda</div>
                <div class="info-value <?= (($detalle['cuota_mensual']/$detalle['ingresos'])*100) > 40 ? 'text-danger' : 'text-success' ?>">
                  <?= number_format(($detalle['cuota_mensual']/$detalle['ingresos'])*100,1) ?>%
                  <?php if (($detalle['cuota_mensual']/$detalle['ingresos'])*100 > 40): ?>
                  <small class="d-block text-danger">Supera el 40%</small>
                  <?php endif; ?>
                </div>
              </div>
              <div class="col-4"><div class="info-label">Documentos</div><div class="info-value">
                <?php if ($detalle['documentos_completos']): ?>
                <span class="badge badge-loan badge-aprobado">Completos</span>
                <?php else: ?>
                <span class="badge badge-loan badge-pendiente">Faltantes</span>
                <a href="solicitudes.php?action=documentos&id=<?= $idDetalle ?>" class="btn btn-sm btn-loan-outline ms-2">Marcar completos</a>
                <?php endif; ?>
              </div></div>
              <div class="col-4"><div class="info-label">Motivo</div><div class="info-value"><?= htmlspecialchars($detalle['motivo']??'—', ENT_QUOTES, 'UTF-8') ?></div></div>
            </div>

            <?php if (!empty($detalle['observaciones_admin'])): ?>
            <div class="mt-4 p-3 bg-light rounded">
              <strong class="small">Observaciones registradas:</strong>
              <p class="small mb-0 mt-1"><?= nl2br(htmlspecialchars($detalle['observaciones_admin'], ENT_QUOTES, 'UTF-8')) ?></p>
            </div>
            <?php endif; ?>

            <!-- Formulario observaciones -->
            <div class="mt-3">
              <form method="POST" action="solicitudes.php?action=observaciones&id=<?= $idDetalle ?>" class="d-flex gap-2">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <textarea name="observaciones" class="form-control form-control-sm" rows="1" placeholder="Agregar observación..."><?= htmlspecialchars($detalle['observaciones_admin']??'', ENT_QUOTES, 'UTF-8') ?></textarea>
                <button type="submit" class="btn btn-sm btn-loan-primary flex-shrink-0">Guardar</button>
              </form>
            </div>

            <!-- BOTONES DE ACCIÓN POR ESTADO -->
            <?php if ($detalle['estado'] === 'pendiente_de_revision'): ?>
            <div class="d-flex gap-2 mt-4 flex-wrap">
              <form method="POST" action="solicitudes.php?action=en_revision&id=<?= $idDetalle ?>" class="d-inline">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <button type="submit" class="btn btn-loan btn-loan-primary" onclick="return confirm('¿Pasar esta solicitud a revisión?')"><i class="bi bi-search"></i> Iniciar revisión</button>
              </form>
              <button class="btn btn-loan btn-loan-warning" data-bs-toggle="modal" data-bs-target="#reqDocsModal"><i class="bi bi-file-earmark-plus"></i> Solicitar documentos</button>
              <button class="btn btn-loan btn-loan-danger" data-bs-toggle="modal" data-bs-target="#rechazarModal"><i class="bi bi-x-lg"></i> Rechazar</button>
            </div>
            <?php elseif ($detalle['estado'] === 'en_revision'): ?>
            <div class="d-flex gap-2 mt-4 flex-wrap">
              <button class="btn btn-loan btn-loan-success" data-bs-toggle="modal" data-bs-target="#aprobarModal" <?= !$detalle['documentos_completos']?'disabled':'' ?>><i class="bi bi-check-lg"></i> Aprobar</button>
              <button class="btn btn-loan btn-loan-warning" data-bs-toggle="modal" data-bs-target="#reqDocsModal"><i class="bi bi-file-earmark-plus"></i> Solicitar documentos</button>
              <button class="btn btn-loan btn-loan-danger" data-bs-toggle="modal" data-bs-target="#rechazarModal"><i class="bi bi-x-lg"></i> Rechazar</button>
            </div>
            <?php elseif ($detalle['estado'] === 'documentacion_requerida'): ?>
            <div class="d-flex gap-2 mt-4 flex-wrap">
              <form method="POST" action="solicitudes.php?action=en_revision&id=<?= $idDetalle ?>" class="d-inline">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <button type="submit" class="btn btn-loan btn-loan-primary"><i class="bi bi-search"></i> Revisar documentos</button>
              </form>
              <button class="btn btn-loan btn-loan-success" data-bs-toggle="modal" data-bs-target="#aprobarModal" <?= !$detalle['documentos_completos']?'disabled':'' ?>><i class="bi bi-check-lg"></i> Aprobar</button>
              <button class="btn btn-loan btn-loan-danger" data-bs-toggle="modal" data-bs-target="#rechazarModal"><i class="bi bi-x-lg"></i> Rechazar</button>
            </div>
            <?php elseif ($detalle['estado'] === 'aprobado'): ?>
            <div class="d-flex gap-2 mt-4">
              <form method="POST" action="solicitudes.php?action=desembolsado&id=<?= $idDetalle ?>" class="d-inline">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <button type="submit" class="btn btn-loan btn-loan-success" onclick="return confirm('¿Confirmar desembolso de <?= formatCOP($detalle['monto']) ?> a <?= htmlspecialchars($detalle['cli_nombre'], ENT_QUOTES, 'UTF-8') ?>?')"><i class="bi bi-cash-stack"></i> Marcar como desembolsado</button>
              </form>
              <a href="pdf.php?id=<?= $idDetalle ?>" class="btn btn-loan btn-loan-outline" target="_blank"><i class="bi bi-file-pdf"></i> Generar PDF</a>
            </div>
            <?php endif; ?>
          </div></div>
        </div>

        <!-- Timeline + info lateral -->
        <div class="col-lg-4">
          <div class="card-dashboard"><div class="card-body">
            <h6 class="fw-bold mb-3"><i class="bi bi-clock-history"></i> Línea de tiempo</h6>
            <?php $historial = obtenerHistorial($idDetalle); ?>
            <?php if (empty($historial)): ?>
            <ul class="timeline">
              <li class="timeline-item"><div class="timeline-marker bg-warning"></div>
                <div class="timeline-content"><strong>Solicitud creada</strong><small class="d-block text-muted"><?= date('d/m/Y H:i', strtotime($detalle['created_at'])) ?></small></div></li>
            </ul>
            <?php else: ?>
            <ul class="timeline">
              <?php foreach ($historial as $h): ?>
              <?php
                $colorMap = [
                    'pendiente_de_revision' => 'bg-warning',
                    'en_revision' => 'bg-info',
                    'documentacion_requerida' => 'bg-warning',
                    'aprobado' => 'bg-success',
                    'rechazado' => 'bg-danger',
                    'desembolsado' => 'bg-success',
                ];
                $color = $colorMap[$h['estado_nuevo']] ?? 'bg-secondary';
              ?>
              <li class="timeline-item"><div class="timeline-marker <?= $color ?>"></div>
                <div class="timeline-content">
                  <strong><?= ucfirst(str_replace('_', ' ', $h['estado_nuevo'])) ?></strong>
                  <small class="d-block text-muted"><?= date('d/m/Y H:i', strtotime($h['created_at'])) ?></small>
                  <?php if ($h['usuario_nombre']): ?>
                  <small class="d-block">por <?= htmlspecialchars($h['usuario_nombre'], ENT_QUOTES, 'UTF-8') ?></small>
                  <?php endif; ?>
                  <?php if ($h['observaciones']): ?>
                  <small class="d-block text-muted mt-1"><?= htmlspecialchars(mb_substr($h['observaciones'],0,80), ENT_QUOTES, 'UTF-8') ?></small>
                  <?php endif; ?>
                </div>
              </li>
              <?php endforeach; ?>
            </ul>
            <?php endif; ?>
          </div></div>
          <div class="card-dashboard mt-3"><div class="card-body">
            <h6 class="fw-bold mb-3"><i class="bi bi-link-45deg"></i> Acciones rápidas</h6>
            <a href="pdf.php?id=<?= $idDetalle ?>" class="btn btn-sm btn-loan-outline w-100 mb-2" target="_blank"><i class="bi bi-file-pdf"></i> Descargar PDF</a>
            <a href="../detalle-prestamo.php?id=<?= $idDetalle ?>" class="btn btn-sm btn-loan-outline w-100 mb-2"><i class="bi bi-eye"></i> Ver como cliente</a>
            <a href="?tipo=auditoria&dias=365" class="btn btn-sm btn-loan-outline w-100"><i class="bi bi-clock"></i> Ver historial auditoría</a>
          </div></div>
        </div>
      </div>

      <!-- MODAL APROBAR -->
      <div class="modal fade" id="aprobarModal" tabindex="-1">
        <div class="modal-dialog modal-lg"><div class="modal-content">
          <form method="POST" action="solicitudes.php?action=aprobado&id=<?= $idDetalle ?>">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <div class="modal-header" style="background:var(--success);color:white;"><h5 class="modal-title"><i class="bi bi-shield-check"></i> Verificar y aprobar</h5>
              <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
              <div class="alert alert-success small"><i class="bi bi-info-circle-fill"></i> Verifica que los datos personales coincidan con los documentos aportados.</div>
              <table class="table table-bordered small">
                <tr><th class="w-25">Nombre</th><td><?= htmlspecialchars($detalle['cli_nombre']??'', ENT_QUOTES, 'UTF-8') ?></td></tr>
                <tr><th>Documento</th><td><?= htmlspecialchars($detalle['documento']??'', ENT_QUOTES, 'UTF-8') ?></td></tr>
                <tr><th>Email</th><td><?= htmlspecialchars($detalle['cli_email']??'', ENT_QUOTES, 'UTF-8') ?></td></tr>
                <tr><th>Teléfono</th><td><?= htmlspecialchars($detalle['telefono']??'—', ENT_QUOTES, 'UTF-8') ?></td></tr>
                <tr><th>Edad</th><td><?= intval($detalle['edad']?:calcularEdad($detalle['fecha_nacimiento'])) ?> años</td></tr>
                <tr><th>Ingresos</th><td><?= formatCOP($detalle['ingresos']?:0) ?>/mes</td></tr>
                <tr><th>Monto</th><td><?= formatCOP($detalle['monto']) ?></td></tr>
                <tr><th>Plazo</th><td><?= $detalle['plazo'] ?> meses</td></tr>
                <tr><th>Cuota</th><td><?= formatCOP($detalle['cuota_mensual']) ?>/mes</td></tr>
                <tr><th>Capacidad deuda</th><td class="<?= (($detalle['cuota_mensual']/$detalle['ingresos'])*100) > 40 ? 'text-danger fw-bold' : '' ?>"><?= number_format(($detalle['cuota_mensual']/$detalle['ingresos'])*100, 1) ?>% <?= (($detalle['cuota_mensual']/$detalle['ingresos'])*100) > 40 ? '(Supera el 40%)' : '(Dentro del límite)' ?></td></tr>
              </table>
              <?php if (($detalle['cuota_mensual']/$detalle['ingresos'])*100 > 40): ?>
              <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill"></i> La capacidad de endeudamiento supera el 40%. No se puede aprobar.</div>
              <?php endif; ?>
              <div class="mb-3"><label class="form-label">Observaciones (opcional)</label>
                <textarea name="observaciones" class="form-control" rows="2" placeholder="Notas sobre la aprobación..."></textarea></div>
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="datos_verificados" value="1" id="datosVerificados" required>
                <label class="form-check-label fw-bold" for="datosVerificados">Confirmo que he verificado los datos personales y coinciden con los documentos aportados</label>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
              <button type="submit" class="btn btn-success" <?= (($detalle['cuota_mensual']/$detalle['ingresos'])*100) > 40 ? 'disabled' : '' ?>><i class="bi bi-check-lg"></i> Confirmar aprobación</button>
            </div>
          </form>
        </div></div>
      </div>

      <!-- MODAL RECHAZAR -->
      <div class="modal fade" id="rechazarModal" tabindex="-1">
        <div class="modal-dialog"><div class="modal-content">
          <form method="POST" action="solicitudes.php?action=rechazado&id=<?= $idDetalle ?>">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <div class="modal-header" style="background:var(--danger);color:white;"><h5 class="modal-title"><i class="bi bi-x-circle"></i> Rechazar solicitud</h5>
              <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
              <div class="mb-3"><label class="form-label">Motivo del rechazo <span class="text-danger">*</span></label>
                <textarea name="observaciones" class="form-control" rows="4" placeholder="Indica la razón del rechazo de forma clara y detallada..." required></textarea></div>
              <div class="alert alert-warning small"><i class="bi bi-info-circle-fill"></i> El motivo será notificado al cliente y quedará registrado en la auditoría.</div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
              <button type="submit" class="btn btn-danger">Confirmar rechazo</button>
            </div>
          </form>
        </div></div>
      </div>

      <!-- MODAL SOLICITAR DOCUMENTOS -->
      <div class="modal fade" id="reqDocsModal" tabindex="-1">
        <div class="modal-dialog"><div class="modal-content">
          <form method="POST" action="solicitudes.php?action=documentacion_requerida&id=<?= $idDetalle ?>">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <div class="modal-header" style="background:#e17055;color:white;"><h5 class="modal-title"><i class="bi bi-file-earmark-plus"></i> Solicitar documentación</h5>
              <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
              <div class="mb-3"><label class="form-label">Documentos requeridos <span class="text-danger">*</span></label>
                <textarea name="observaciones" class="form-control" rows="4" placeholder="Describe qué documentos adicionales necesita el cliente y cómo debe enviarlos..." required></textarea></div>
              <div class="alert alert-info small"><i class="bi bi-info-circle-fill"></i> El cliente recibirá una notificación con los documentos solicitados.</div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
              <button type="submit" class="btn btn-warning">Enviar solicitud de documentos</button>
            </div>
          </form>
        </div></div>
      </div>

      <?php else: ?>
      <!-- LISTADO GENERAL -->
      <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold mb-0"><i class="bi bi-file-earmark-text"></i> Solicitudes</h4>
        <a href="exportar.php?tipo=solicitudes" class="btn btn-sm btn-loan-outline"><i class="bi bi-download"></i> Exportar CSV</a>
      </div>
      <ul class="nav nav-tabs mb-4">
        <?php foreach (['pendiente_de_revision'=>'Pendientes de revisión','en_revision'=>'En revisión','documentacion_requerida'=>'Docs requeridos','aprobado'=>'Aprobados','rechazado'=>'Rechazados','desembolsado'=>'Desembolsados'] as $k=>$v): ?>
        <li class="nav-item"><a class="nav-link <?= $filtroEstado===$k?'active':'' ?>" href="solicitudes.php?estado=<?= $k ?>"><?= $v ?></a></li>
        <?php endforeach; ?>
      </ul>
      <div class="card-dashboard"><div class="card-body">
        <?php if (empty($solicitudes)): ?>
        <p class="text-muted text-center py-4">No hay solicitudes en este estado.</p>
        <?php else: ?>
        <div class="table-responsive">
          <table class="table table-loan">
            <thead><tr><th>#</th><th>Cliente</th><th>Monto</th><th>Plazo</th><th>Cuota</th><th>Estado</th><th>Fecha</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($solicitudes as $s): ?>
              <tr>
                <td><strong>#S-<?= str_pad($s['id'],4,'0',STR_PAD_LEFT) ?></strong></td>
                <td><?= htmlspecialchars($s['cliente_nombre']??'', ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= formatCOP($s['monto']) ?></td>
                <td><?= $s['plazo'] ?> meses</td>
                <td><?= formatCOP($s['cuota_mensual']) ?>/mes</td>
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
      <?php endif; ?>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../footer.php'; ?>
