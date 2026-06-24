<?php
require_once 'config.php';
require_once 'middleware.php';
requireRole('cliente');
$uid = $_SESSION['usuario_id'];
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('pagos.php');
verifyCsrfToken();
$solicitud_id = intval($_POST['solicitud_id'] ?? 0);
$monto_pago = floatval($_POST['monto_pago'] ?? 0);
$metodo_pago = trim($_POST['metodo_pago'] ?? '');
if (!$solicitud_id || $monto_pago <= 0 || !$metodo_pago) {
    $_SESSION['error'] = 'Datos de pago inválidos.';
    redirect('pagos.php');
}
$sol = db_fetchOne("SELECT * FROM solicitudes WHERE id=? AND usuario_id=? AND estado='aprobado'", [$solicitud_id, $uid], 'ii');
if (!$sol) {
    $_SESSION['error'] = 'Solicitud no encontrada o no disponible para pagos.';
    redirect('pagos.php');
}
// Registrar pago en tabla pagos (usamos la tabla existente o creamos inline)
$stmt = $mysqli->prepare("INSERT INTO pagos (prestamo_id, usuario_id, monto, metodo_pago, estado) VALUES (?, ?, ?, ?, 'completado')");
if ($stmt) {
    $stmt->bind_param("iids", $solicitud_id, $uid, $monto_pago, $metodo_pago);
    if ($stmt->execute()) {
        auditoria_registrar('Pago realizado', "Solicitud #S-$solicitud_id, Monto: $monto_pago, Método: $metodo_pago");
        notificar($uid, 'Pago recibido', "Hemos recibido tu pago de " . formatCOP($monto_pago) . " para la solicitud #S-" . str_pad($solicitud_id,4,'0',STR_PAD_LEFT) . ".", 'exito');
        $_SESSION['success'] = 'Pago registrado exitosamente.';
    } else {
        $_SESSION['error'] = 'Error al registrar el pago.';
    }
    $stmt->close();
}
redirect('pagos.php');
