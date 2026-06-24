<?php
/**
 * Migración: Agrega tablas solicitudes, faq, auditoria + columnas nuevas
 * Ejecutar UNA SOLA VEZ: php migracion.php
 */
require_once __DIR__ . '/config.php';

$sqls = [
    "CREATE TABLE IF NOT EXISTS solicitudes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario_id INT NOT NULL,
        nombre VARCHAR(255) NOT NULL,
        documento VARCHAR(50) NOT NULL,
        email VARCHAR(255) NOT NULL,
        telefono VARCHAR(50) DEFAULT '',
        ingresos DECIMAL(15,2) NOT NULL,
        monto DECIMAL(15,2) NOT NULL,
        plazo INT NOT NULL,
        motivo TEXT DEFAULT '',
        cuota_mensual DECIMAL(15,2) DEFAULT 0,
        tasa_interes DECIMAL(5,2) DEFAULT 0,
        documentos_completos TINYINT(1) DEFAULT 0,
        estado ENUM('pendiente','en_validacion','documentacion_requerida','aprobado','rechazado','desembolsado') DEFAULT 'pendiente',
        observaciones_admin TEXT DEFAULT '',
        fecha_solicitud DATETIME DEFAULT CURRENT_TIMESTAMP,
        fecha_revision DATETIME DEFAULT NULL,
        admin_id INT DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
        FOREIGN KEY (admin_id) REFERENCES usuarios(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS faq (
        id INT AUTO_INCREMENT PRIMARY KEY,
        pregunta VARCHAR(500) NOT NULL,
        respuesta TEXT NOT NULL,
        orden INT DEFAULT 0,
        activo TINYINT(1) DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS auditoria (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario_id INT DEFAULT NULL,
        usuario_nombre VARCHAR(255) DEFAULT '',
        accion VARCHAR(100) NOT NULL,
        detalle TEXT DEFAULT '',
        ip VARCHAR(45) DEFAULT '',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS telefono VARCHAR(50) DEFAULT '' AFTER email",
    "ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS documento VARCHAR(50) DEFAULT '' AFTER email",
    "ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS intentos_fallidos INT DEFAULT 0 AFTER estado",
    "ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS bloqueado_hasta DATETIME DEFAULT NULL AFTER intentos_fallidos",
];

$ok = 0;
$err = 0;
foreach ($sqls as $sql) {
    if ($mysqli->query($sql)) {
        echo "OK: " . substr($sql, 0, 80) . "...\n";
        $ok++;
    } else {
        echo "ERROR: " . $mysqli->error . "\n  SQL: " . substr($sql, 0, 80) . "...\n";
        $err++;
    }
}

// Insertar FAQ por defecto
$faqs = [
    ['¿Cómo solicito un préstamo?', 'Complete el formulario de solicitud en la sección "Solicitar Préstamo" y espere la validación del administrador. Recibirá una notificación cuando su solicitud sea revisada.', 1],
    ['¿Cuánto tarda la aprobación?', 'Entre 24 y 72 horas hábiles. El administrador revisará su documentación y se comunicará con usted.', 2],
    ['¿Puedo modificar mi solicitud?', 'No. Una vez enviada la solicitud, debe esperar la revisión del administrador. Si necesita cambios, espere a que sea revisada y contacte con soporte.', 3],
    ['¿Cómo sé si fue aprobada?', 'Recibirá una notificación en su cuenta y podrá consultar el estado en cualquier momento en la sección "Mis Préstamos".', 4],
    ['¿Qué sucede si mi préstamo es rechazado?', 'Podrá volver a solicitarlo cuando cumpla con los requisitos. El administrador le indicará el motivo del rechazo.', 5],
    ['¿Necesito historial crediticio?', 'Depende de la evaluación realizada por el administrador. Cada solicitud se evalúa de forma individual.', 6],
    ['¿Qué documentos necesito?', 'Documento de identidad vigente y soportes de ingresos (últimos 3 meses).', 7],
];

$stmt = $mysqli->prepare("SELECT COUNT(*) FROM faq");
$stmt->execute();
$count = $stmt->get_result()->fetch_row()[0];

if ($count == 0) {
    $ins = $mysqli->prepare("INSERT INTO faq (pregunta, respuesta, orden) VALUES (?, ?, ?)");
    foreach ($faqs as $f) {
        $ins->bind_param("ssi", $f[0], $f[1], $f[2]);
        $ins->execute();
    }
    echo "OK: Insertadas " . count($faqs) . " preguntas FAQ.\n";
} else {
    echo "INFO: FAQ ya tiene $count registros, se saltó la inserción.\n";
}

echo "\n--- Resumen ---\n";
echo "Tablas/columnas creadas: $ok\n";
echo "Errores: $err\n";
echo "Ejecución completada.\n";
