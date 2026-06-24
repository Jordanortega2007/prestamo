<?php
require_once 'config.php';
require_once 'middleware.php';
require_once 'lib/mail.php';
if (isLoggedIn()) redirect('dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if (empty($email) || empty($password)) {
        $error = 'Por favor completa todos los campos.';
    } else {
        $user = db_fetchOne("SELECT id, nombre, email, password, rol, estado, intentos_fallidos, bloqueado_hasta FROM usuarios WHERE email = ?", [$email], 's');
        if (!$user) {
            $error = 'Credenciales inválidas.';
        } elseif ($user['bloqueado_hasta'] && strtotime($user['bloqueado_hasta']) > time()) {
            $error = 'Cuenta bloqueada temporalmente por múltiples intentos. Intenta más tarde.';
        } elseif ($user['estado'] === 'bloqueado') {
            $error = 'Tu cuenta está bloqueada. Contacta al administrador.';
        } elseif (password_verify($password, $user['password'])) {
            $_SESSION['usuario_id'] = $user['id'];
            $_SESSION['nombre'] = $user['nombre'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['rol'] = $user['rol'];
            $jwt = generarJWT($user['id'], $user['nombre'], $user['email'], $user['rol']);
            setcookie('jwt', $jwt, time() + JWT_EXPIRY, '/', '', false, true);
            $_SESSION['jwt'] = $jwt;
            db_query("UPDATE usuarios SET intentos_fallidos=0, bloqueado_hasta=NULL WHERE id=?", [$user['id']], 'i');
            auditoria_registrar('Inicio de sesión', "Email: $email");
            notificar($user['id'], 'Inicio de sesión', 'Iniciaste sesión en FinLoan.', 'info');
            redirect('dashboard.php');
        } else {
            $intentos = ($user['intentos_fallidos'] ?? 0) + 1;
            if ($intentos >= 5) {
                $bloqueo = date('Y-m-d H:i:s', time() + 900);
                db_query("UPDATE usuarios SET intentos_fallidos=?, bloqueado_hasta=? WHERE id=?", [$intentos, $bloqueo, $user['id']], 'issi');
                queueMail('account_locked', ['email' => $email, 'nombre' => $user['nombre'] ?? $email, 'minutos' => 15]);
                $error = 'Demasiados intentos. Cuenta bloqueada por 15 minutos.';
            } else {
                db_query("UPDATE usuarios SET intentos_fallidos=? WHERE id=?", [$intentos, $user['id']], 'ii');
                $error = 'Credenciales inválidas. Intento ' . $intentos . ' de 5.';
            }
            auditoria_registrar('Intento de inicio de sesión fallido', "Email: $email");
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Iniciar Sesión - <?= APP_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="css/style.css">
</head>
<body class="auth-page">
<div class="container">
  <div class="row justify-content-center">
    <div class="col-md-5">
      <div class="auth-card fade-in">
        <div class="logo">Fin<span>Loan</span></div>
        <h5 class="text-center mb-1 fw-bold">Bienvenido de vuelta</h5>
        <p class="text-center text-muted small mb-4">Ingresa tus credenciales para continuar</p>
        <?php if ($error): ?>
        <div class="alert alert-danger alert-loan"><i class="bi bi-exclamation-triangle-fill"></i> <?= $error ?></div>
        <?php endif; ?>
        <form method="POST" autocomplete="off">
          <div class="mb-3">
            <label class="form-label">Correo electrónico</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-envelope-fill"></i></span>
              <input type="email" name="email" class="form-control" placeholder="tu@correo.com" required autocomplete="new-email">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Contraseña</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
              <input type="password" name="password" class="form-control" placeholder="••••••••" required autocomplete="new-password">
            </div>
          </div>
          <button type="submit" class="btn btn-loan btn-loan-primary w-100 py-2 mb-3">Ingresar</button>
          <div class="text-center small">
            ¿No tienes cuenta? <a href="register.php">Regístrate aquí</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
