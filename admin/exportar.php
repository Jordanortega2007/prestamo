<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../middleware.php';
requireAdmin();

$tipo = $_GET['tipo'] ?? '';

function csvEscape($val) {
    return '"' . str_replace('"', '""', $val ?? '') . '"';
}

function csvLine($fields) {
    echo implode(',', array_map('csvEscape', $fields)) . "\r\n";
}

header('Content-Type: text/csv; charset=utf-8');

switch ($tipo) {
    case 'solicitudes':
        header('Content-Disposition: attachment; filename="solicitudes_' . date('Y-m-d') . '.csv"');
        $data = db_fetchAll("SELECT s.*, u.nombre as cli_nombre, u.email as cli_email FROM solicitudes s JOIN usuarios u ON s.usuario_id=u.id ORDER BY s.created_at DESC");
        csvLine(['ID', 'Cliente', 'Email', 'Documento', 'Teléfono', 'Ingresos', 'Monto', 'Plazo', 'Tasa %', 'Cuota', 'Estado', 'Documentos', 'Admin ID', 'Observaciones', 'Creado', 'Revisado']);
        foreach ($data as $r) {
            csvLine([$r['id'], $r['cli_nombre'], $r['cli_email'], $r['documento'], $r['telefono'], $r['ingresos'], $r['monto'], $r['plazo'], $r['tasa_interes'], $r['cuota_mensual'], $r['estado'], $r['documentos_completos'] ? 'Sí' : 'No', $r['admin_id'], $r['observaciones_admin'], $r['created_at'], $r['fecha_revision']]);
        }
        break;

    case 'auditoria':
        $dias = max(1, min(365, intval($_GET['dias'] ?? 30)));
        header('Content-Disposition: attachment; filename="auditoria_' . date('Y-m-d') . '.csv"');
        $data = db_fetchAll("SELECT * FROM auditoria WHERE created_at >= NOW() - INTERVAL ? DAY ORDER BY created_at DESC", [$dias], 'i');
        csvLine(['ID', 'Usuario', 'Acción', 'Detalle', 'IP', 'Fecha']);
        foreach ($data as $r) {
            csvLine([$r['id'], $r['usuario_nombre'], $r['accion'], $r['detalle'], $r['ip'], $r['created_at']]);
        }
        break;

    case 'usuarios':
        header('Content-Disposition: attachment; filename="usuarios_' . date('Y-m-d') . '.csv"');
        $data = db_fetchAll("SELECT * FROM usuarios ORDER BY created_at DESC");
        csvLine(['ID', 'Nombre', 'Email', 'Documento', 'Teléfono', 'Rol', 'Estado', 'Ingresos', 'Intentos Fallidos', 'Creado']);
        foreach ($data as $r) {
            csvLine([$r['id'], $r['nombre'], $r['email'], $r['documento'], $r['telefono'], $r['rol'], $r['estado'], $r['ingresos_mensuales'], $r['intentos_fallidos'], $r['created_at']]);
        }
        break;

    default:
        header('Content-Type: text/plain');
        echo 'Tipo de exportación no válido. Usa: solicitudes, auditoria, usuarios';
        exit;
}
