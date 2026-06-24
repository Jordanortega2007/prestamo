<?php
require_once 'config.php';
require_once 'middleware.php';
require_once 'lib/validacion.php';
require_once 'lib/mail.php';
requireRole('cliente');
$uid = $_SESSION['usuario_id'];
$user = db_fetchOne("SELECT * FROM usuarios WHERE id=?", [$uid], 'i');
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();
    $nombre = trim($_POST['nombre'] ?? '');
    $documento = trim($_POST['documento'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $ciudad = trim($_POST['ciudad'] ?? '');
    $fecha_nacimiento = trim($_POST['fecha_nacimiento'] ?? '');
    $ingresos = trim($_POST['ingresos'] ?? '');
    $monto = trim($_POST['monto'] ?? '');
    $plazo = trim($_POST['plazo'] ?? '');
    $motivo = trim($_POST['motivo'] ?? '');
    $v = new Validador(compact('nombre','documento','email','telefono','ciudad','fecha_nacimiento','ingresos','monto','plazo','motivo'));
    $v->campo('nombre')->requerido('El nombre es obligatorio.');
    $v->campo('documento')->requerido('El documento es obligatorio.')->documento('El documento debe tener entre 5 y 15 dígitos.');
    $v->campo('email')->requerido('El correo es obligatorio.')->email('Correo inválido.');
    $v->campo('telefono')->requerido('El teléfono es obligatorio.')->telefono('Teléfono inválido (7-15 dígitos).');
    $v->campo('ciudad')->requerido('La ciudad es obligatoria.');
    $v->campo('fecha_nacimiento')->requerido('La fecha de nacimiento es obligatoria.')->fechaValida('Fecha inválida.')->mayorEdad('Debes ser mayor de 18 años.');
    $v->campo('ingresos')->requerido('Los ingresos son obligatorios.');
    $v->campo('monto')->requerido('El monto es obligatorio.')->entre(500000, 50000000, 'El monto debe estar entre $500.000 y $50.000.000.');
    $v->campo('plazo')->requerido('El plazo es obligatorio.')->entre(6, 72, 'El plazo debe estar entre 6 y 72 meses.');
    if (!$v->valido()) {
        $error = $v->primerError();
    } elseif (floatval($ingresos) < 500000) {
        $error = 'Los ingresos mínimos deben ser de $500.000 mensuales.';
    } elseif (floatval($ingresos) <= 0) {
        $error = 'Los ingresos deben ser mayores a cero.';
    } else {
        $edad = calcularEdad($fecha_nacimiento);
        if ($edad < 18) {
            $error = 'Debes ser mayor de 18 años para solicitar un préstamo.';
        } elseif ($edad > 70) {
            $error = 'La edad máxima para solicitar un préstamo es 70 años.';
        } else {
            $existeDoc = db_fetchOne("SELECT id FROM usuarios WHERE documento=? AND id!=?", [$documento, $uid], 'si');
            if ($existeDoc) {
                $error = 'Este número de documento ya está registrado en el sistema.';
            } else {
                $tasa = getTasaInteres(floatval($monto), intval($plazo));
                $cuota = calcularCuota(floatval($monto), $tasa, intval($plazo));
                $capacidadPago = ($cuota / floatval($ingresos)) * 100;
                if ($capacidadPago > 40) {
                    $error = 'La cuota mensual (' . formatCOP($cuota) . ') excede el 40% de tus ingresos. Capacidad de endeudamiento: ' . number_format($capacidadPago, 1) . '%. El máximo permitido es 40%.';
                } else {
                    $pendiente = db_fetchOne("SELECT id FROM solicitudes WHERE usuario_id=? AND estado IN ('pendiente_de_revision','en_revision','documentacion_requerida')", [$uid], 'i');
                    if ($pendiente) {
                        $error = 'Ya tienes una solicitud activa. Espera a que sea revisada.';
                    } else {
                        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
                        $id = db_insert("INSERT INTO solicitudes (usuario_id, nombre, documento, email, telefono, ciudad, fecha_nacimiento, edad, ingresos, monto, plazo, motivo, cuota_mensual, tasa_interes, estado, ip_solicitud) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
                            [$uid, $nombre, $documento, $email, $telefono, $ciudad, $fecha_nacimiento, $edad, $ingresos, $monto, $plazo, $motivo, $cuota, $tasa, 'pendiente_de_revision', $ip],
                            'isssssssiddsdsss');
                        if ($id) {
                            auditoria_registrar('Solicitud de préstamo creada', "ID: $id, Monto: " . formatCOP($monto) . ", Plazo: $plazo meses");
                            registrarHistorial($id, 'pendiente_de_revision', '', 'Solicitud creada por el cliente');
                            queueMail('loan_received', ['email' => $email, 'nombre' => $nombre, 'solicitud_id' => $id]);
                            $admins = db_fetchAll("SELECT id FROM usuarios WHERE rol='admin'");
                            foreach ($admins as $admin) {
                                notificar($admin['id'], 'Nueva solicitud de préstamo', "El usuario $nombre ha enviado una nueva solicitud de préstamo (#S-" . str_pad($id,4,'0',STR_PAD_LEFT) . ") por " . formatCOP($monto) . ".", 'info');
                            }
                            $success = 'Su solicitud fue enviada correctamente.';
                        } else {
                            $error = 'Error al enviar la solicitud. Intenta de nuevo.';
                        }
                    }
                }
            }
        }
    }
}
$titulo = '- Solicitar Préstamo';
include 'header.php';
?>
<div class="container">
  <div class="row justify-content-center">
    <div class="col-lg-10">
      <h4 class="fw-bold mb-4"><i class="bi bi-plus-circle-fill"></i> Solicitar Préstamo</h4>
      <?php if ($success): ?>
      <div class="card-dashboard mb-4 border-success">
        <div class="card-body text-center py-5">
          <div style="font-size:4rem;color:var(--success);"><i class="bi bi-check-circle-fill"></i></div>
          <h5 class="fw-bold mt-3 text-success">¡Solicitud enviada!</h5>
          <p class="text-muted"><?= $success ?> Un administrador revisará tu información y te notificará el resultado.</p>
          <a href="mis-prestamos.php" class="btn btn-loan btn-loan-primary mt-2">Ver mis solicitudes</a>
        </div>
      </div>
      <?php endif; ?>
      <?php if ($error): ?>
      <div class="alert alert-danger alert-loan"><i class="bi bi-exclamation-triangle-fill"></i> <?= $error ?></div>
      <?php endif; ?>
      <?php if (!$success): ?>
      <div class="card-dashboard"><div class="card-body">
        <form method="POST" autocomplete="off">
          <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
          <h6 class="fw-bold mb-3"><i class="bi bi-person-fill"></i> Datos personales</h6>
          <div class="row g-3 mb-4">
            <div class="col-md-6"><label class="form-label">Nombre completo <span class="text-danger">*</span></label>
              <input type="text" name="nombre" class="form-control" value="<?= htmlspecialchars($_POST['nombre']??$user['nombre']??'') ?>" required></div>
            <div class="col-md-6"><label class="form-label">Documento de identidad <span class="text-danger">*</span></label>
              <input type="text" name="documento" class="form-control" value="<?= htmlspecialchars($_POST['documento']??$user['documento']??'') ?>" required placeholder="Solo números"></div>
            <div class="col-md-6"><label class="form-label">Correo electrónico <span class="text-danger">*</span></label>
              <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($_POST['email']??$user['email']??'') ?>" required></div>
            <div class="col-md-6"><label class="form-label">Teléfono <span class="text-danger">*</span></label>
              <input type="text" name="telefono" class="form-control" value="<?= htmlspecialchars($_POST['telefono']??$user['telefono']??'') ?>" placeholder="3001234567" required></div>
            <div class="col-md-6"><label class="form-label">Ciudad <span class="text-danger">*</span></label>
              <input type="text" name="ciudad" class="form-control" value="<?= htmlspecialchars($_POST['ciudad']??$user['ciudad']??'') ?>" required placeholder="Bogotá, Medellín..."></div>
            <div class="col-md-6"><label class="form-label">Fecha de nacimiento <span class="text-danger">*</span></label>
              <input type="date" name="fecha_nacimiento" class="form-control" value="<?= htmlspecialchars($_POST['fecha_nacimiento']??$user['fecha_nacimiento']??'') ?>" required></div>
            <div class="col-md-6"><label class="form-label">Ingresos mensuales <span class="text-danger">*</span></label>
              <div class="input-group"><span class="input-group-text">$</span>
                <input type="number" name="ingresos" class="form-control" value="<?= htmlspecialchars($_POST['ingresos']??$user['ingresos_mensuales']??'') ?>" min="500000" step="10000" required></div>
              <div class="form-text">Mínimo $500.000 mensuales</div></div>
          </div>
          <h6 class="fw-bold mb-3"><i class="bi bi-cash-stack"></i> Detalles del préstamo</h6>
          <div class="row g-3">
            <div class="col-md-4"><label class="form-label">Monto solicitado <span class="text-danger">*</span></label>
              <div class="input-group"><span class="input-group-text">$</span>
                <input type="number" name="monto" class="form-control" value="<?= htmlspecialchars($_POST['monto']??'') ?>" min="500000" max="50000000" step="100000" required></div>
              <div class="form-text">Mínimo $500.000 — Máximo $50.000.000</div>
            </div>
            <div class="col-md-4"><label class="form-label">Plazo (meses) <span class="text-danger">*</span></label>
              <select name="plazo" class="form-select" required>
                <option value="">Selecciona...</option>
                <?php for ($i=6; $i<=72; $i+=6): ?>
                <option value="<?= $i ?>" <?= ($_POST['plazo']??'')==$i?'selected':'' ?>><?= $i ?> meses</option>
                <?php endfor; ?>
              </select>
              <div class="form-text">Mínimo 6 — Máximo 72 meses</div>
            </div>
            <div class="col-md-4"><label class="form-label">Motivo del préstamo <span class="text-danger">*</span></label>
              <select name="motivo" class="form-select" required>
                <option value="">Selecciona...</option>
                <?php foreach (['Libre inversión','Compra de vivienda','Educación','Salud','Viajes','Negocio propio','Consolidación de deudas','Otro'] as $m): ?>
                <option value="<?= $m ?>" <?= ($_POST['motivo']??'')==$m?'selected':'' ?>><?= $m ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <?php if (!empty($_POST['monto']) && !empty($_POST['plazo']) && !empty($_POST['ingresos'])): ?>
          <?php
            $previewTasa = getTasaInteres(floatval($_POST['monto']), intval($_POST['plazo']));
            $previewCuota = calcularCuota(floatval($_POST['monto']), $previewTasa, intval($_POST['plazo']));
            $previewCapacidad = ($previewCuota / floatval($_POST['ingresos'])) * 100;
          ?>
          <div class="mt-4 p-3 rounded <?= $previewCapacidad > 40 ? 'bg-danger bg-opacity-10' : 'bg-success bg-opacity-10' ?>">
            <div class="row g-3 text-center">
              <div class="col-4"><small class="text-muted d-block">Cuota mensual estimada</small><strong><?= formatCOP($previewCuota) ?>/mes</strong></div>
              <div class="col-4"><small class="text-muted d-block">Tasa de interés</small><strong><?= number_format($previewTasa, 1) ?>% EA</strong></div>
              <div class="col-4"><small class="text-muted d-block">Capacidad de endeudamiento</small>
                <strong class="<?= $previewCapacidad > 40 ? 'text-danger' : 'text-success' ?>"><?= number_format($previewCapacidad, 1) ?>%</strong>
                <?php if ($previewCapacidad > 40): ?>
                <br><small class="text-danger">Supera el 40% permitido</small>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <?php endif; ?>
          <div class="mt-4 p-3 bg-light rounded">
            <div class="form-check mb-2">
              <input class="form-check-input" type="checkbox" name="documentos_ok" value="1" id="docsOk" required>
              <label class="form-check-label small" for="docsOk">Declaro que los datos proporcionados son verídicos y autorizo el tratamiento de mis datos personales conforme a la Ley 1581 de 2012.</label>
            </div>
            <p class="small text-muted mb-0"><i class="bi bi-info-circle"></i> Documentación requerida: Documento de identidad vigente y soportes de ingresos (últimos 3 meses).</p>
          </div>
          <button type="submit" class="btn btn-loan btn-loan-primary w-100 py-2 mt-4"><i class="bi bi-send-fill"></i> Enviar solicitud</button>
        </form>
      </div></div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php include 'footer.php'; ?>
