<?php
require_once __DIR__ . '/config.php';

function requireAuth() {
    global $mysqli;
    if (!isset($_SESSION['usuario_id'])) {
        $token = $_COOKIE['jwt'] ?? '';
        if ($token) {
            $payload = validarJWT($token);
            if ($payload && isset($payload['usuario_id'])) {
                $user = db_fetchOne("SELECT id, nombre, email, rol, estado FROM usuarios WHERE id=?", [$payload['usuario_id']], 'i');
                if ($user && $user['estado'] === 'activo') {
                    $_SESSION['usuario_id'] = $user['id'];
                    $_SESSION['nombre'] = $user['nombre'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['rol'] = $user['rol'];
                }
            }
        }
        if (!isset($_SESSION['usuario_id'])) {
            redirect('login.php');
        }
    }
    $user = db_fetchOne("SELECT id, nombre, email, rol, estado FROM usuarios WHERE id=?", [$_SESSION['usuario_id']], 'i');
    if (!$user || $user['estado'] !== 'activo') {
        session_destroy();
        redirect('login.php');
    }
    return $user;
}

function requireAdmin() {
    requireAuth();
    if ($_SESSION['rol'] !== 'admin') {
        accesoDenegado();
    }
    auditoria_registrar('Acceso administrativo', 'Página: ' . $_SERVER['SCRIPT_NAME']);
}

function requireRole($rol) {
    requireAuth();
    if ($_SESSION['rol'] !== $rol) {
        accesoDenegado();
    }
}

function accesoDenegado() {
    http_response_code(403);
    $titulo = '- Acceso Denegado';
    include __DIR__ . '/header.php';
    ?>
    <div class="container text-center py-5">
      <div class="py-5">
        <div style="font-size:5rem;color:var(--danger);"><i class="bi bi-shield-exclamation"></i></div>
        <h3 class="fw-bold mt-4">Acceso Denegado</h3>
        <p class="text-muted">Acceso denegado. No posee permisos suficientes.</p>
        <a href="<?= APP_URL ?>/dashboard.php" class="btn btn-loan btn-loan-primary mt-3"><i class="bi bi-house-fill"></i> Volver al inicio</a>
      </div>
    </div>
    <?php
    include __DIR__ . '/footer.php';
    exit;
}

function verifyCsrfToken() {
    $token = $_POST['csrf_token'] ?? '';
    if (empty($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        $_SESSION['error'] = 'Token de seguridad inválido. Intenta de nuevo.';
        redirect($_SERVER['HTTP_REFERER'] ?? 'dashboard.php');
    }
}

function generarJWT($usuario_id, $nombre, $email, $rol) {
    $payload = [
        'usuario_id' => $usuario_id,
        'nombre' => $nombre,
        'email' => $email,
        'rol' => $rol,
        'iat' => time(),
        'exp' => time() + JWT_EXPIRY,
    ];
    return JWT::encode($payload, JWT_SECRET);
}

function validarJWT($token) {
    try {
        return JWT::decode($token, JWT_SECRET);
    } catch (Exception $e) {
        return null;
    }
}
