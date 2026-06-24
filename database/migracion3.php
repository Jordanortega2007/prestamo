<?php
/**
 * Migración 3.0 — Columnas de auditoría administrativa + permisos
 *
 * Agrega a solicitudes:
 *  - approved_by (INT, FK a usuarios)
 *  - reviewed_by (INT, FK a usuarios)
 *  - review_date (DATETIME)
 *  - decision_date (DATETIME)
 *  - admin_comments (TEXT)
 */

require_once __DIR__ . '/../config.php';

echo "=== Migración 3.0 — Auditoría administrativa ===\n\n";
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

echo "--- Tabla solicitudes ---\n";
migrar("ALTER TABLE solicitudes ADD COLUMN approved_by INT DEFAULT NULL AFTER admin_id", "approved_by");
migrar("ALTER TABLE solicitudes ADD COLUMN reviewed_by INT DEFAULT NULL AFTER approved_by", "reviewed_by");
migrar("ALTER TABLE solicitudes ADD COLUMN review_date DATETIME DEFAULT NULL AFTER fecha_revision", "review_date");
migrar("ALTER TABLE solicitudes ADD COLUMN decision_date DATETIME DEFAULT NULL AFTER review_date", "decision_date");
migrar("ALTER TABLE solicitudes ADD COLUMN admin_comments TEXT DEFAULT NULL AFTER observaciones_admin", "admin_comments");

echo "\n=== Resultado: $pasaron OK, $fallaron FALLOS ===\n";
if ($fallaron > 0) exit(1);
echo "Migración completada exitosamente.\n";
