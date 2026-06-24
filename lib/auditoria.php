<?php
function auditoria_registrar($accion, $detalle = '') {
    global $mysqli;
    $usuario_id = $_SESSION['usuario_id'] ?? null;
    $usuario_nombre = $_SESSION['nombre'] ?? 'Sistema';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $stmt = $mysqli->prepare("INSERT INTO auditoria (usuario_id, usuario_nombre, accion, detalle, ip) VALUES (?, ?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("issss", $usuario_id, $usuario_nombre, $accion, $detalle, $ip);
        $stmt->execute();
    }
}
