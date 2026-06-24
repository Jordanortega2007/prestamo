<?php
require_once 'config.php';
require_once 'middleware.php';
require_once 'lib/validacion.php';
require_once 'lib/mail.php';
if (isLoggedIn()) redirect('dashboard.php');

$error = '';
$success = '';
$nombre = $email = $documento = $telefono = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $documento = trim($_POST['documento'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $password = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';
    $fecha_nacimiento = $_POST['fecha_nacimiento'] ?? '';
    $terminos = $_POST['terminos'] ?? '';

    $v = new Validador(compact('nombre','email','documento','telefono','password','password2','fecha_nacimiento','terminos'));
    $v->campo('nombre')->requerido('El nombre es obligatorio.');
    $v->campo('email')->requerido('El correo es obligatorio.')->email('Correo inválido.');
    $v->campo('documento')->requerido('El documento es obligatorio.')->numerico('Solo números en el documento.');
    $v->campo('password')->requerido('La contraseña es obligatoria.')->longitudMin(8, 'Mínimo 8 caracteres.');
    $v->campo('password2')->confirmar('password', 'Las contraseñas no coinciden.');
    $v->campo('fecha_nacimiento')->requerido('Fecha de nacimiento obligatoria.')->fechaValida()->mayorEdad('Debes ser mayor de 18 años.');
    $v->campo('terminos')->personalizado(function($v) { return $v === '1'; }, 'Debes aceptar los términos.');

    if (!$v->valido()) {
        $error = $v->primerError();
    } else {
        $existe = db_fetchOne("SELECT id FROM usuarios WHERE email=?", [$email], 's');
        if ($existe) {
            $error = 'Este correo ya está registrado.';
        } elseif (!empty($documento) && db_fetchOne("SELECT id FROM usuarios WHERE documento=?", [$documento], 's')) {
            $error = 'Este número de documento ya está registrado.';
        } else {
            $hash = hashPassword($password);
            $token_activacion = bin2hex(random_bytes(32));
            $id = db_insert("INSERT INTO usuarios (nombre, email, documento, telefono, password, fecha_nacimiento, token_activacion, rol, estado) VALUES (?,?,?,?,?,?,?,?,?)",
                [$nombre, $email, $documento, $telefono, $hash, $fecha_nacimiento, $token_activacion, 'cliente', 'activo'],
                'sssssssss');
            if ($id) {
                auditoria_registrar('Registro de usuario', "Email: $email, Nombre: $nombre");
                notificar($id, 'Bienvenido a FinLoan', 'Tu cuenta fue creada exitosamente. Ya puedes solicitar tu primer préstamo.', 'exito');
                queueMail('welcome', ['email' => $email, 'nombre' => $nombre]);
                $success = 'Registro exitoso. <a href="login.php" class="alert-link">Inicia sesión aquí</a>.';
                $nombre = $email = $documento = $telefono = '';
            } else {
                $error = 'Error al registrar. Intenta de nuevo.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Registrarse - <?= APP_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="css/style.css">
</head>
<body class="auth-page">
<div class="container">
  <div class="row justify-content-center">
    <div class="col-md-6">
      <div class="auth-card fade-in">
        <div class="logo">Fin<span>Loan</span></div>
        <h5 class="text-center mb-1 fw-bold">Crear tu cuenta</h5>
        <p class="text-center text-muted small mb-4">Completa tus datos para solicitar un préstamo</p>
        <?php if ($error): ?>
        <div class="alert alert-danger alert-loan"><i class="bi bi-exclamation-triangle-fill"></i> <?= $error ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
        <div class="alert alert-success alert-loan"><i class="bi bi-check-circle-fill"></i> <?= $success ?></div>
        <?php endif; ?>
        <form method="POST" autocomplete="off">
          <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
          <div class="row g-3">
            <div class="col-12"><label class="form-label">Nombre completo</label>
              <input type="text" name="nombre" class="form-control" value="<?= htmlspecialchars($nombre) ?>" required></div>
            <div class="col-6"><label class="form-label">Correo electrónico</label>
              <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($email) ?>" required autocomplete="new-email"></div>
            <div class="col-6"><label class="form-label">Teléfono</label>
              <input type="text" name="telefono" class="form-control" value="<?= htmlspecialchars($telefono) ?>" placeholder="300 123 4567"></div>
            <div class="col-6"><label class="form-label">Documento de identidad</label>
              <input type="text" name="documento" class="form-control" value="<?= htmlspecialchars($documento) ?>" required></div>
            <div class="col-6"><label class="form-label">Fecha de nacimiento</label>
              <input type="date" name="fecha_nacimiento" class="form-control" required></div>
            <div class="col-6"><label class="form-label">Contraseña</label>
              <input type="password" name="password" class="form-control" placeholder="Mínimo 8 caracteres" required autocomplete="new-password"></div>
            <div class="col-6"><label class="form-label">Confirmar contraseña</label>
              <input type="password" name="password2" class="form-control" placeholder="Repite la contraseña" required></div>
            <div class="col-12">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="terminos" value="1" id="terminos" required>
                <label class="form-check-label small" for="terminos">Acepto los <a href="#" class="text-decoration-none">términos y condiciones</a> y la <a href="#" class="text-decoration-none">política de datos</a></label>
              </div>
            </div>
          </div>
          <button type="submit" class="btn btn-loan btn-loan-primary w-100 py-2 mt-3">Crear cuenta</button>
          <div class="text-center small mt-3">
            ¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
