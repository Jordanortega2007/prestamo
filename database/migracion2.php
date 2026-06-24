<?php
/**
 * Migración 2.0 — Columnas adicionales + tabla historial_estados
 * 
 * Agrega:
 *  - usuarios: ciudad, score_crediticio, fecha_verificacion
 *  - solicitudes: ciudad, fecha_nacimiento, edad, score_crediticio
 *  - historial_estados: tracking de cada cambio de estado
 */

require_once __DIR__ . '/../config.php';

echo "=== Migración 2.0 ===\n\n";
$pasaron = 0;
$fallaron = 0;

function migrar($sql, $desc) {
    global $mysqli, $pasaron, $fallaron;
    if ($mysqli->query($sql)) {
        echo "  [OK] $desc\n";
        $pasaron++;
    } else {
        if (strpos($mysqli->error, 'Duplicate column') !== false || strpos($mysqli->error, 'already exists') !== false) {
            echo "  [--] $desc (ya existe)\n";
            $pasaron++;
        } else {
            echo "  [FALLO] $desc: {$mysqli->error}\n";
            $fallaron++;
        }
    }
}

echo "--- Tabla usuarios ---\n";
migrar("ALTER TABLE usuarios ADD COLUMN ciudad VARCHAR(100) DEFAULT '' AFTER telefono", "ciudad");
migrar("ALTER TABLE usuarios ADD COLUMN score_crediticio INT DEFAULT 700 AFTER ingresos_mensuales", "score_crediticio");
migrar("ALTER TABLE usuarios ADD COLUMN fecha_verificacion DATETIME DEFAULT NULL AFTER score_crediticio", "fecha_verificacion");
migrar("ALTER TABLE usuarios ADD COLUMN fecha_nacimiento DATE DEFAULT NULL AFTER documento", "fecha_nacimiento (ya existe, ignorar)");

echo "\n--- Tabla solicitudes ---\n";
migrar("ALTER TABLE solicitudes ADD COLUMN ciudad VARCHAR(100) DEFAULT '' AFTER telefono", "ciudad");
migrar("ALTER TABLE solicitudes ADD COLUMN fecha_nacimiento DATE DEFAULT NULL AFTER ciudad", "fecha_nacimiento");
migrar("ALTER TABLE solicitudes ADD COLUMN edad INT DEFAULT 0 AFTER fecha_nacimiento", "edad");
migrar("ALTER TABLE solicitudes ADD COLUMN score_crediticio INT DEFAULT 700 AFTER edad", "score_crediticio");
migrar("ALTER TABLE solicitudes ADD COLUMN ip_solicitud VARCHAR(45) DEFAULT '' AFTER score_crediticio", "ip_solicitud");

echo "\n--- Tabla historial_estados ---\n";
$sql = "CREATE TABLE IF NOT EXISTS historial_estados (
    id INT AUTO_INCREMENT PRIMARY KEY,
    solicitud_id INT NOT NULL,
    estado_anterior VARCHAR(50) DEFAULT '',
    estado_nuevo VARCHAR(50) NOT NULL,
    usuario_id INT DEFAULT NULL,
    usuario_nombre VARCHAR(255) DEFAULT '',
    observaciones TEXT DEFAULT '',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (solicitud_id) REFERENCES solicitudes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
migrar($sql, "Crear tabla historial_estados");

migrar("CREATE INDEX idx_historial_solicitud ON historial_estados(solicitud_id)", "Índice historial_estados.solicitud_id");

echo "\n=== Resultado: $pasaron OK, $fallaron FALLOS ===\n";
if ($fallaron > 0) exit(1);
echo "Migración completada exitosamente.\n";
