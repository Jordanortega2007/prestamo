<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: ' . (defined('APP_URL') ? APP_URL : 'https://creditosfaciles.co'));
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Credentials: true');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../middleware.php';
require_once __DIR__ . '/../lib/redis.php';

$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$redis = RedisClient::getInstance();
if (!$redis->rateLimitCheck($ip, RATE_LIMIT_MAX, RATE_LIMIT_WINDOW)) {
    http_response_code(429);
    echo json_encode(['error' => 'Demasiadas solicitudes. Intenta más tarde.']);
    exit;
}

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

function apiError($msg, $code = 400) { http_response_code($code); echo json_encode(['error' => $msg]); exit; }
function apiSuccess($data, $code = 200) { http_response_code($code); echo json_encode($data); exit; }
function apiRequireAdmin() {
    $p = requireAuth();
    if ($p['rol'] !== 'admin') apiError('Acceso denegado. No posee permisos suficientes.', 403);
    return $p;
}

try {
    switch ($action) {
        // === PÚBLICOS ===
        case 'login':
            if ($method !== 'POST') apiError('Método no permitido', 405);
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            if (empty($email) || empty($password)) apiError('Campos requeridos: email, password');
            $user = db_fetchOne("SELECT id, nombre, email, password, rol, estado FROM usuarios WHERE email=?", [$email], 's');
            if (!$user || !password_verify($password, $user['password'])) {
                auditoria_registrar('API: Login fallido', "Email: $email");
                apiError('Credenciales inválidas', 401);
            }
            if ($user['estado'] !== 'activo') apiError('Cuenta no activa', 403);
            $jwt = generarJWT($user['id'], $user['nombre'], $user['email'], $user['rol']);
            auditoria_registrar('API: Login exitoso', "Email: $email");
            apiSuccess(['token' => $jwt, 'usuario' => ['id' => $user['id'], 'nombre' => $user['nombre'], 'email' => $user['email'], 'rol' => $user['rol']]]);
            break;

        case 'register':
            if ($method !== 'POST') apiError('Método no permitido', 405);
            $nombre = trim($_POST['nombre'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $documento = trim($_POST['documento'] ?? '');
            if (empty($nombre) || empty($email) || empty($password)) apiError('Campos requeridos: nombre, email, password');
            if (db_fetchOne("SELECT id FROM usuarios WHERE email=?", [$email], 's')) apiError('El correo ya está registrado', 409);
            $hash = hashPassword($password);
            $id = db_insert("INSERT INTO usuarios (nombre, email, password, documento, rol, estado) VALUES (?,?,?,?,?,?)",
                [$nombre, $email, $hash, $documento, 'cliente', 'activo'], 'ssssss');
            if (!$id) apiError('Error al registrar', 500);
            auditoria_registrar('API: Registro', "Email: $email");
            apiSuccess(['mensaje' => 'Usuario registrado exitosamente', 'id' => $id], 201);
            break;

        case 'faq':
            apiSuccess(['faq' => db_fetchAll("SELECT * FROM faq WHERE activo=1 ORDER BY orden ASC")]);
            break;

        case 'health':
            apiSuccess(['estado' => 'ok', 'servicio' => APP_NAME, 'version' => '2.0.0', 'timestamp' => date('c')]);
            break;

        // === USUARIO AUTENTICADO ===
        case 'prestamos':
            $payload = requireAuth();
            if ($method === 'GET') {
                if ($payload['rol'] === 'admin') {
                    apiSuccess(['solicitudes' => db_fetchAll("SELECT s.*, u.nombre as cliente_nombre FROM solicitudes s JOIN usuarios u ON s.usuario_id=u.id ORDER BY s.created_at DESC")]);
                } else {
                    apiSuccess(['solicitudes' => db_fetchAll("SELECT * FROM solicitudes WHERE usuario_id=? ORDER BY created_at DESC", [$payload['usuario_id']], 'i')]);
                }
            } elseif ($method === 'POST') {
                if ($payload['rol'] !== 'cliente') apiError('Solo clientes pueden solicitar préstamos', 403);
                $monto = floatval($_POST['monto'] ?? 0);
                $plazo = intval($_POST['plazo'] ?? 0);
                $ingresos = floatval($_POST['ingresos'] ?? 0);
                if ($monto < 500000 || $monto > 50000000) apiError('Monto debe estar entre $500.000 y $50.000.000');
                if ($plazo < 6 || $plazo > 72) apiError('Plazo debe estar entre 6 y 72 meses');
                $tasa = getTasaInteres($monto, $plazo);
                $cuota = calcularCuota($monto, $tasa, $plazo);
                if ($ingresos > 0 && ($cuota / $ingresos) > 0.4) apiError('La cuota excede el 40% de tus ingresos');
                $id = db_insert("INSERT INTO solicitudes (usuario_id, nombre, documento, email, telefono, ingresos, monto, plazo, motivo, cuota_mensual, tasa_interes, estado) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)",
                    [$payload['usuario_id'], $_POST['nombre']??'', $_POST['documento']??'', $payload['email'], $_POST['telefono']??'', $ingresos, $monto, $plazo, $_POST['motivo']??'', $cuota, $tasa, 'pendiente_de_revision'],
                    'isssssdddsds');
                auditoria_registrar('API: Solicitud creada', "ID: $id");
                $admins = db_fetchAll("SELECT id FROM usuarios WHERE rol='admin'");
                foreach ($admins as $admin) {
                    notificar($admin['id'], 'Nueva solicitud de préstamo', "Se ha creado una nueva solicitud (#S-" . str_pad($id,4,'0',STR_PAD_LEFT) . ").", 'info');
                }
                queueMail('loan_received', ['email' => $payload['email'], 'nombre' => $payload['nombre'], 'solicitud_id' => $id]);
                apiSuccess(['mensaje' => 'Solicitud creada exitosamente', 'id' => $id, 'estado' => 'pendiente_de_revision'], 201);
            } else {
                apiError('Método no permitido', 405);
            }
            break;

        case 'prestamo':
            $payload = requireAuth();
            $sid = intval($_GET['id'] ?? 0);
            if (!$sid) apiError('ID requerido');
            if ($payload['rol'] === 'admin') {
                $sol = db_fetchOne("SELECT s.*, u.nombre as admin_nombre FROM solicitudes s LEFT JOIN usuarios u ON s.admin_id=u.id WHERE s.id=?", [$sid], 'i');
            } else {
                $sol = db_fetchOne("SELECT * FROM solicitudes WHERE id=? AND usuario_id=?", [$sid, $payload['usuario_id']], 'ii');
            }
            if (!$sol) apiError('Solicitud no encontrada', 404);
            apiSuccess(['solicitud' => $sol]);
            break;

        case 'perfil':
            $payload = requireAuth();
            if ($method === 'GET') {
                $user = db_fetchOne("SELECT id, nombre, email, telefono, documento, ingresos_mensuales, rol, ciudad, created_at FROM usuarios WHERE id=?", [$payload['usuario_id']], 'i');
                apiSuccess(['usuario' => $user]);
            } elseif ($method === 'PUT') {
                parse_str(file_get_contents('php://input'), $data);
                $nombre = trim($data['nombre'] ?? $payload['nombre']);
                db_query("UPDATE usuarios SET nombre=? WHERE id=?", [$nombre, $payload['usuario_id']], 'si');
                auditoria_registrar('API: Perfil actualizado', "Usuario ID: {$payload['usuario_id']}");
                apiSuccess(['mensaje' => 'Perfil actualizado']);
            } else {
                apiError('Método no permitido', 405);
            }
            break;

        // === SOLO ADMIN ===
        case 'admin-solicitudes':
            $payload = apiRequireAdmin();
            $estado = $_GET['estado'] ?? '';
            $sql = "SELECT s.*, u.nombre as cliente_nombre FROM solicitudes s JOIN usuarios u ON s.usuario_id=u.id";
            $params = []; $types = '';
            if (in_array($estado, ['pendiente_de_revision','en_revision','documentacion_requerida','aprobado','rechazado','desembolsado'])) {
                $sql .= " WHERE s.estado=?";
                $params[] = $estado; $types = 's';
            }
            $sql .= " ORDER BY s.created_at DESC";
            apiSuccess(['solicitudes' => db_fetchAll($sql, $params, $types)]);
            break;

        case 'admin-estado':
            $payload = apiRequireAdmin();
            if ($method !== 'POST') apiError('Método no permitido', 405);
            $sid = intval($_POST['id'] ?? 0);
            $nuevoEstado = $_POST['estado'] ?? '';
            $observaciones = trim($_POST['observaciones'] ?? '');
            if (!$sid) apiError('ID requerido');
            if (!in_array($nuevoEstado, ['en_revision','documentacion_requerida','aprobado','rechazado','desembolsado'])) apiError('Estado no válido');
            $sol = db_fetchOne("SELECT s.*, u.nombre as cli_nombre, u.email as cli_email FROM solicitudes s JOIN usuarios u ON s.usuario_id=u.id WHERE s.id=?", [$sid], 'i');
            if (!$sol) apiError('Solicitud no encontrada', 404);
            $estadoAnterior = $sol['estado'];
            $detalle = "API: Solicitud #S-" . str_pad($sid,4,'0',STR_PAD_LEFT) . " -> $nuevoEstado";
            if ($nuevoEstado === 'aprobado') $detalle .= " por {$payload['nombre']}";
            if ($nuevoEstado === 'rechazado' && empty($observaciones)) apiError('Motivo de rechazo requerido');

            if ($nuevoEstado === 'aprobado') {
                notificar($sol['usuario_id'], 'Préstamo aprobado', "Tu préstamo #S-" . str_pad($sid,4,'0',STR_PAD_LEFT) . " ha sido aprobado.", 'exito');
                queueMail('loan_status', ['email' => $sol['cli_email'], 'nombre' => $sol['cli_nombre'], 'solicitud_id' => $sid, 'estado' => 'aprobado', 'observaciones' => $observaciones]);
            } elseif ($nuevoEstado === 'rechazado') {
                notificar($sol['usuario_id'], 'Préstamo rechazado', "Tu préstamo #S-" . str_pad($sid,4,'0',STR_PAD_LEFT) . " ha sido rechazado. Motivo: $observaciones", 'error');
                queueMail('loan_status', ['email' => $sol['cli_email'], 'nombre' => $sol['cli_nombre'], 'solicitud_id' => $sid, 'estado' => 'rechazado', 'observaciones' => $observaciones]);
            } elseif ($nuevoEstado === 'documentacion_requerida') {
                notificar($sol['usuario_id'], 'Documentación requerida', "Se requieren documentos adicionales para tu solicitud #S-" . str_pad($sid,4,'0',STR_PAD_LEFT) . ". Revisa las observaciones.", 'advertencia');
                queueMail('document_request', ['email' => $sol['cli_email'], 'nombre' => $sol['cli_nombre'], 'solicitud_id' => $sid, 'observaciones' => $observaciones]);
            } elseif ($nuevoEstado === 'en_revision') {
                notificar($sol['usuario_id'], 'Solicitud en revisión', "Tu solicitud #S-" . str_pad($sid,4,'0',STR_PAD_LEFT) . " está siendo revisada.", 'info');
                queueMail('loan_status', ['email' => $sol['cli_email'], 'nombre' => $sol['cli_nombre'], 'solicitud_id' => $sid, 'estado' => 'en_revision']);
            } elseif ($nuevoEstado === 'desembolsado') {
                notificar($sol['usuario_id'], 'Préstamo desembolsado', "Tu préstamo #S-" . str_pad($sid,4,'0',STR_PAD_LEFT) . " ha sido desembolsado.", 'exito');
                queueMail('loan_status', ['email' => $sol['cli_email'], 'nombre' => $sol['cli_nombre'], 'solicitud_id' => $sid, 'estado' => 'desembolsado']);
            }

            db_query("UPDATE solicitudes SET estado=?, observaciones_admin=?, admin_comments=?, admin_id=?, fecha_revision=NOW(), decision_date=NOW(), approved_by=?, reviewed_by=? WHERE id=?",
                [$nuevoEstado, $observaciones, $observaciones, $payload['usuario_id'], $nuevoEstado === 'aprobado' ? $payload['usuario_id'] : null, $payload['usuario_id'], $sid],
                'ssssiiii');
            auditoria_registrar("API: $nuevoEstado", $detalle);
            registrarHistorial($sid, $nuevoEstado, $estadoAnterior, $observaciones);
            apiSuccess(['mensaje' => 'Estado actualizado', 'estado' => $nuevoEstado]);
            break;

        case 'admin-documentos':
            $payload = apiRequireAdmin();
            $sid = intval($_GET['id'] ?? 0);
            if (!$sid) apiError('ID requerido');
            db_query("UPDATE solicitudes SET documentos_completos=TRUE WHERE id=?", [$sid], 'i');
            auditoria_registrar('API: Documentos completos', "Solicitud #S-$sid");
            apiSuccess(['mensaje' => 'Documentos marcados como completos']);
            break;

        case 'admin-usuarios':
            $payload = apiRequireAdmin();
            $busqueda = trim($_GET['busqueda'] ?? '');
            if ($busqueda) {
                $like = "%$busqueda%";
                apiSuccess(['usuarios' => db_fetchAll("SELECT id, nombre, email, documento, telefono, ciudad, rol, estado, ingresos_mensuales, score_crediticio, created_at FROM usuarios WHERE nombre LIKE ? OR email LIKE ? OR documento LIKE ? ORDER BY created_at DESC", [$like, $like, $like], 'sss')]);
            } else {
                apiSuccess(['usuarios' => db_fetchAll("SELECT id, nombre, email, documento, telefono, ciudad, rol, estado, ingresos_mensuales, score_crediticio, created_at FROM usuarios ORDER BY created_at DESC")]);
            }
            break;

        case 'admin-reportes':
            $payload = apiRequireAdmin();
            $dias = max(1, min(365, intval($_GET['dias'] ?? 30)));
            apiSuccess([
                'por_estado' => db_fetchAll("SELECT estado, COUNT(*) as total, COALESCE(SUM(monto),0) as suma FROM solicitudes WHERE created_at >= NOW() - INTERVAL ? DAY GROUP BY estado", [$dias], 'i'),
                'total_monto' => db_fetchOne("SELECT COALESCE(SUM(monto),0) as total FROM solicitudes WHERE created_at >= NOW() - INTERVAL ? DAY", [$dias], 'i')['total'] ?? 0,
                'actividad' => db_fetchAll("SELECT * FROM auditoria WHERE created_at >= NOW() - INTERVAL ? DAY ORDER BY created_at DESC LIMIT 50", [$dias], 'i'),
                'top_clientes' => db_fetchAll("SELECT u.nombre, u.email, COUNT(s.id) as solicitudes, COALESCE(SUM(s.monto),0) as total_solicitado FROM usuarios u JOIN solicitudes s ON u.id=s.usuario_id WHERE s.created_at >= NOW() - INTERVAL ? DAY GROUP BY u.id ORDER BY total_solicitado DESC LIMIT 10", [$dias], 'i'),
            ]);
            break;

        default:
            apiError('Endpoint no encontrado: /api/' . $action, 404);
    }
} catch (Exception $e) {
    error_log("API Error: " . $e->getMessage());
    apiError('Error interno del servidor', 500);
}
