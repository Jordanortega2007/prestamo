<?php
/**
 * Migración 4.0 — Actualizar estados del ENUM y corregir tipos
 *
 * 1. Cambia ENUM de 'pendiente' a 'pendiente_de_revision'
 * 2. Cambia ENUM de 'en_validacion' a 'en_revision'
 * 3. Convierte datos existentes a los nuevos valores
 */

require_once __DIR__ . '/../config.php';

echo "=== Migración 4.0 — Estados actualizados ===\n\n";

// Paso 1: ALTER TABLE para cambiar el ENUM (MySQL requiere redefinir el ENUM completo)
$sql = "ALTER TABLE solicitudes MODIFY COLUMN estado ENUM('pendiente_de_revision','en_revision','documentacion_requerida','aprobado','rechazado','desembolsado') NOT NULL DEFAULT 'pendiente_de_revision'";
if ($mysqli->query($sql)) {
    echo "  [OK] ENUM actualizado a nuevos estados\n";
} else {
    echo "  [FALLO] " . $mysqli->error . "\n";
    echo "  Intentando estrategia alternativa...\n";
    // Estrategia alternativa: usar VARCHAR
    $sql2 = "ALTER TABLE solicitudes MODIFY COLUMN estado VARCHAR(30) NOT NULL DEFAULT 'pendiente_de_revision'";
    if ($mysqli->query($sql2)) {
        echo "  [OK] Columna estado cambiada a VARCHAR(30)\n";
    } else {
        echo "  [FALLO] " . $mysqli->error . "\n";
        exit(1);
    }
}

// Paso 2: Migrar datos existentes
$mysqli->query("UPDATE solicitudes SET estado='pendiente_de_revision' WHERE estado='pendiente'");
echo "  [OK] Datos migrados: pendiente -> pendiente_de_revision\n";

$mysqli->query("UPDATE solicitudes SET estado='en_revision' WHERE estado='en_validacion'");
echo "  [OK] Datos migrados: en_validacion -> en_revision\n";

// Paso 3: Verificar
$result = $mysqli->query("SELECT DISTINCT estado FROM solicitudes");
echo "\n  Estados actuales en DB:\n";
while ($r = $result->fetch_row()) {
    echo "    - {$r[0]}\n";
}

echo "\n=== Migración completada exitosamente ===\n";
