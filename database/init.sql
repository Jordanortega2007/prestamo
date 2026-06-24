-- ============================================
-- Créditos Fáciles - Database Initialization
-- ============================================

CREATE DATABASE IF NOT EXISTS creditosfaciles_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE creditosfaciles_db;

-- Users table
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    documento VARCHAR(50) DEFAULT '',
    telefono VARCHAR(50) DEFAULT '',
    password VARCHAR(255) NOT NULL,
    fecha_nacimiento DATE DEFAULT NULL,
    ingresos_mensuales DECIMAL(15,2) DEFAULT 0,
    token_activacion VARCHAR(100) DEFAULT NULL,
    rol ENUM('cliente','asesor','admin') DEFAULT 'cliente',
    estado ENUM('activo','inactivo','bloqueado') DEFAULT 'activo',
    intentos_fallidos INT DEFAULT 0,
    bloqueado_hasta DATETIME DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Loan requests
CREATE TABLE IF NOT EXISTS solicitudes (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Payments
CREATE TABLE IF NOT EXISTS pagos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    solicitud_id INT NOT NULL,
    usuario_id INT NOT NULL,
    monto DECIMAL(15,2) NOT NULL,
    metodo_pago VARCHAR(50) DEFAULT 'transferencia',
    estado ENUM('pendiente','completado','fallido') DEFAULT 'completado',
    fecha_pago DATETIME DEFAULT CURRENT_TIMESTAMP,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (solicitud_id) REFERENCES solicitudes(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Notifications
CREATE TABLE IF NOT EXISTS notificaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    titulo VARCHAR(255) NOT NULL,
    mensaje TEXT NOT NULL,
    tipo ENUM('info','exito','advertencia','error') DEFAULT 'info',
    leido TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Loan simulations
CREATE TABLE IF NOT EXISTS simulaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT,
    monto DECIMAL(15,2) NOT NULL,
    plazo INT NOT NULL,
    tasa_interes DECIMAL(5,2) DEFAULT 0,
    cuota_mensual DECIMAL(15,2) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- FAQ
CREATE TABLE IF NOT EXISTS faq (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pregunta VARCHAR(500) NOT NULL,
    respuesta TEXT NOT NULL,
    orden INT DEFAULT 0,
    activo TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Audit log
CREATE TABLE IF NOT EXISTS auditoria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT DEFAULT NULL,
    usuario_nombre VARCHAR(255) DEFAULT '',
    accion VARCHAR(100) NOT NULL,
    detalle TEXT DEFAULT '',
    ip VARCHAR(45) DEFAULT '',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Indexes
CREATE INDEX idx_solicitudes_usuario ON solicitudes(usuario_id);
CREATE INDEX idx_solicitudes_estado ON solicitudes(estado);
CREATE INDEX idx_solicitudes_fecha ON solicitudes(created_at);
CREATE INDEX idx_notificaciones_usuario ON notificaciones(usuario_id);
CREATE INDEX idx_notificaciones_leido ON notificaciones(leido);
CREATE INDEX idx_auditoria_fecha ON auditoria(created_at);
CREATE INDEX idx_auditoria_accion ON auditoria(accion);
CREATE INDEX idx_pagos_solicitud ON pagos(solicitud_id);

-- Default admin user (password: Admin123!)
INSERT INTO usuarios (nombre, email, password, rol, estado) VALUES
('Administrador', 'admin@creditosfaciles.co', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'activo')
ON DUPLICATE KEY UPDATE nombre=nombre;

-- Default FAQ
INSERT INTO faq (pregunta, respuesta, orden) VALUES
('¿Cómo solicito un préstamo?', 'Complete el formulario de solicitud en la sección "Solicitar Préstamo" y espere la validación del administrador. Recibirá una notificación cuando su solicitud sea revisada.', 1),
('¿Cuánto tarda la aprobación?', 'Entre 24 y 72 horas hábiles. El administrador revisará su documentación y se comunicará con usted.', 2),
('¿Puedo modificar mi solicitud?', 'No. Una vez enviada la solicitud, debe esperar la revisión del administrador. Si necesita cambios, contacte con soporte.', 3),
('¿Cómo sé si fue aprobada?', 'Recibirá una notificación en su cuenta y podrá consultar el estado en cualquier momento en la sección "Mis Préstamos".', 4),
('¿Qué sucede si mi préstamo es rechazado?', 'Podrá volver a solicitarlo cuando cumpla con los requisitos. El administrador le indicará el motivo del rechazo.', 5),
('¿Necesito historial crediticio?', 'Depende de la evaluación realizada por el administrador. Cada solicitud se evalúa de forma individual.', 6),
('¿Qué documentos necesito?', 'Documento de identidad vigente y soportes de ingresos (últimos 3 meses).', 7)
ON DUPLICATE KEY UPDATE pregunta=pregunta;
