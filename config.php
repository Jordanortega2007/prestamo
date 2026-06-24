<?php
if (session_status() === PHP_SESSION_NONE) session_start();
date_default_timezone_set('America/Bogota');

$composerAutoload = __DIR__ . '/vendor/autoload.php';
if (file_exists($composerAutoload)) require_once $composerAutoload;

require_once __DIR__ . '/lib/auditoria.php';

define('APP_ENV', getenv('APP_ENV') ?: (strpos($_SERVER['HTTP_HOST'] ?? '', 'localhost') !== false ? 'development' : 'production'));
define('APP_NAME', 'Créditos Fáciles - Préstamos en Línea');
$docRoot = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? 'C:/xampp3/htdocs');
$dirNorm = str_replace('\\', '/', __DIR__);
$basePath = strpos($dirNorm, $docRoot) === 0 ? substr($dirNorm, strlen($docRoot)) : '/prestamo';
$detectedUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $basePath;
define('APP_URL', getenv('APP_URL') ?: (APP_ENV === 'development' ? $detectedUrl : 'https://creditosfaciles.co'));
define('APP_DOMAIN', 'creditosfaciles.co');
define('ITEMS_PER_PAGE', 10);
define('JWT_SECRET', getenv('JWT_SECRET') ?: 'FinLoan_JWT_S3cr3tK3y_2026_X!');
define('JWT_EXPIRY', 7200);
define('RATE_LIMIT_MAX', 60);
define('RATE_LIMIT_WINDOW', 60);

define('REDIS_HOST', getenv('REDIS_HOST') ?: '127.0.0.1');
define('REDIS_PORT', getenv('REDIS_PORT') ?: '6379');
define('REDIS_PASSWORD', getenv('REDIS_PASSWORD') ?: '');

define('SMTP_HOST', getenv('SMTP_HOST') ?: '');
define('SMTP_PORT', getenv('SMTP_PORT') ?: '587');
define('SMTP_USER', getenv('SMTP_USER') ?: '');
define('SMTP_PASS', getenv('SMTP_PASS') ?: '');
define('SMTP_FROM_EMAIL', getenv('SMTP_FROM_EMAIL') ?: 'noreply@creditosfaciles.co');
define('SMTP_FROM_NAME', getenv('SMTP_FROM_NAME') ?: APP_NAME);

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'prestamos_db');

$mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$mysqli->set_charset('utf8mb4');

if ($mysqli->connect_error) {
    error_log("DB Connection failed: " . $mysqli->connect_error);
    die("Error de conexión. Intente más tarde.");
}

function isLoggedIn() {
    return isset($_SESSION['usuario_id']);
}

function isAdmin() {
    return isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin';
}

function isAsesor() {
    return isset($_SESSION['rol']) && ($_SESSION['rol'] === 'asesor' || $_SESSION['rol'] === 'admin');
}

function redirect($url) {
    if (strpos($url, 'http') === 0) {
        header("Location: $url");
    } elseif (strpos($url, '/') === 0) {
        header("Location: " . APP_URL . $url);
    } else {
        header("Location: " . APP_URL . '/' . $url);
    }
    exit;
}

function hashPassword($password) {
    return password_hash($password, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT);
}

function formatCOP($amount) {
    return '$' . number_format(max(0, $amount), 0, ',', '.');
}

function calcularCuota($monto, $tasaAnual, $plazo) {
    if ($plazo <= 0) return 0;
    $tasaMensual = ($tasaAnual / 100) / 12;
    if ($tasaMensual <= 0) return round($monto / $plazo, 0);
    $factor = pow(1 + $tasaMensual, $plazo);
    if ($factor <= 1) return round($monto / $plazo, 0);
    return round($monto * $tasaMensual * $factor / ($factor - 1), 0);
}

function getTasaInteres($monto, $plazo, $puntaje = 700) {
    if ($puntaje >= 800) $baseRate = 14.0;
    elseif ($puntaje >= 700) $baseRate = 18.0;
    elseif ($puntaje >= 600) $baseRate = 24.0;
    else $baseRate = 30.0;
    if ($monto > 20000000) $baseRate -= 1.0;
    if ($plazo > 36) $baseRate += 1.5;
    return max(12.0, min(36.0, $baseRate));
}

function queueMail($type, $data) {
    require_once __DIR__ . '/lib/redis.php';
    $redis = RedisClient::getInstance();
    if ($redis->isAvailable()) {
        $redis->queuePush('notifications', array_merge(['type' => $type], $data));
        return true;
    }
    require_once __DIR__ . '/lib/mail.php';
    $mailer = Mailer::getInstance();
    if (!$mailer->isEnabled()) return false;
    try {
        $m = $mailer;
        switch ($type) {
            case 'welcome': $m->sendWelcome($data['email'], $data['nombre']); break;
            case 'loan_received': $m->sendLoanReceived($data['email'], $data['nombre'], $data['solicitud_id']); break;
            case 'loan_status': $m->sendLoanStatus($data['email'], $data['nombre'], $data['solicitud_id'], $data['estado'], $data['observaciones'] ?? ''); break;
            case 'document_request': $m->sendDocumentRequest($data['email'], $data['nombre'], $data['solicitud_id'], $data['observaciones'] ?? ''); break;
            case 'password_changed': $m->sendPasswordChanged($data['email'], $data['nombre']); break;
            case 'account_locked': $m->sendAccountLocked($data['email'], $data['nombre'], $data['minutos'] ?? 15); break;
        }
        return true;
    } catch (Exception $e) {
        error_log("queueMail fallback error: " . $e->getMessage());
        return false;
    }
}

function notificar($usuario_id, $titulo, $mensaje, $tipo = 'info') {
    global $mysqli;
    $tipos_validos = ['info', 'exito', 'advertencia', 'error'];
    if (!in_array($tipo, $tipos_validos)) $tipo = 'info';
    $stmt = $mysqli->prepare("INSERT INTO notificaciones (usuario_id, titulo, mensaje, tipo) VALUES (?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("isss", $usuario_id, $titulo, $mensaje, $tipo);
        $stmt->execute();
    }
}

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf($token) {
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

function esc($str) {
    global $mysqli;
    return $mysqli->real_escape_string($str);
}

function db_query($sql, $params = [], $types = '') {
    global $mysqli;
    if (empty($params)) {
        $result = $mysqli->query($sql);
        if ($result === true) return true;
        return $result;
    }
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) {
        error_log("DB prepare error: " . $mysqli->error . " SQL: " . $sql);
        return false;
    }
    if ($types && !$stmt->bind_param($types, ...$params)) {
        error_log("DB bind error: " . $stmt->error);
        return false;
    }
    if (!$stmt->execute()) {
        error_log("DB execute error: " . $stmt->error);
        return false;
    }
    $isSelect = stripos(trim($sql), 'SELECT') === 0;
    if ($isSelect) {
        $result = $stmt->get_result();
        $stmt->close();
        return $result;
    }
    $stmt->close();
    return true;
}

function db_fetchOne($sql, $params = [], $types = '') {
    $result = db_query($sql, $params, $types);
    return $result ? $result->fetch_assoc() : null;
}

function db_fetchAll($sql, $params = [], $types = '') {
    $result = db_query($sql, $params, $types);
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

function db_insert($sql, $params = [], $types = '') {
    global $mysqli;
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) { error_log("DB prepare: " . $mysqli->error); return false; }
    if ($types && !$stmt->bind_param($types, ...$params)) { return false; }
    if (!$stmt->execute()) { error_log("DB insert: " . $stmt->error); return false; }
    $id = $stmt->insert_id;
    $stmt->close();
    return $id;
}

function safePage($page) {
    return max(1, intval($page));
}

function jsonResponse($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function estadoBadge($estado) {
    $map = [
        'pendiente_de_revision' => ['badge-pendiente', 'Pendiente de revisión'],
        'en_revision' => ['badge-revisando', 'En revisión'],
        'documentacion_requerida' => ['badge-documentacion', 'Documentación requerida'],
        'aprobado' => ['badge-aprobado', 'Aprobado'],
        'rechazado' => ['badge-rechazado', 'Rechazado'],
        'desembolsado' => ['badge-desembolsado', 'Desembolsado'],
    ];
    $b = $map[$estado] ?? ['badge-pendiente', ucfirst($estado)];
    return '<span class="badge badge-loan ' . $b[0] . '">' . $b[1] . '</span>';
}

function registrarHistorial($solicitud_id, $estado_nuevo, $estado_anterior = '', $observaciones = '') {
    global $mysqli;
    $usuario_id = $_SESSION['usuario_id'] ?? null;
    $usuario_nombre = $_SESSION['nombre'] ?? 'Sistema';
    $stmt = $mysqli->prepare("INSERT INTO historial_estados (solicitud_id, estado_anterior, estado_nuevo, usuario_id, usuario_nombre, observaciones) VALUES (?, ?, ?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("ississ", $solicitud_id, $estado_anterior, $estado_nuevo, $usuario_id, $usuario_nombre, $observaciones);
        $stmt->execute();
    }
}

function obtenerHistorial($solicitud_id) {
    return db_fetchAll("SELECT * FROM historial_estados WHERE solicitud_id=? ORDER BY created_at ASC", [$solicitud_id], 'i');
}

function calcularEdad($fechaNacimiento) {
    if (empty($fechaNacimiento)) return 0;
    $nacimiento = new DateTime($fechaNacimiento);
    $hoy = new DateTime();
    return $hoy->diff($nacimiento)->y;
}
