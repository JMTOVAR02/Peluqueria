-- =========================================================
-- Base de datos: peluqueria_app
-- SQL base reconstruido a partir del proyecto
-- =========================================================

DROP DATABASE IF EXISTS peluqueria_app;
CREATE DATABASE peluqueria_app
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE peluqueria_app;

-- =========================================================
-- TABLA: usuarios
-- =========================================================
CREATE TABLE usuarios (
    id_usuario INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    rol ENUM('admin', 'cliente') NOT NULL DEFAULT 'cliente',
    fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =========================================================
-- TABLA: clientes
-- Un cliente puede estar vinculado opcionalmente a un usuario
-- =========================================================
CREATE TABLE clientes (
    id_cliente INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    telefono VARCHAR(30) NULL,
    email VARCHAR(150) NULL,
    id_usuario INT UNSIGNED NULL UNIQUE,
    CONSTRAINT fk_clientes_usuario
        FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id_usuario)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =========================================================
-- TABLA: empleados
-- =========================================================
CREATE TABLE empleados (
    id_empleado INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    telefono VARCHAR(30) NULL,
    email VARCHAR(150) NULL,
    especialidad VARCHAR(120) NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =========================================================
-- TABLA: servicios
-- =========================================================
CREATE TABLE servicios (
    id_servicio INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    descripcion TEXT NULL,
    duracion INT NOT NULL,
    precio DECIMAL(10,2) NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =========================================================
-- TABLA: horarios_empleados
-- 1 = lunes ... 7 = domingo
-- Se contempla pausa dentro del horario
-- =========================================================
CREATE TABLE horarios_empleados (
    id_horario INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_empleado INT UNSIGNED NOT NULL,
    dia_semana TINYINT UNSIGNED NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fin TIME NOT NULL,
    pausa_inicio TIME NULL,
    pausa_fin TIME NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT chk_dia_semana
        CHECK (dia_semana BETWEEN 1 AND 7),
    CONSTRAINT fk_horarios_empleado
        FOREIGN KEY (id_empleado)
        REFERENCES empleados(id_empleado)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT uq_horario_empleado_dia
        UNIQUE (id_empleado, dia_semana)
) ENGINE=InnoDB;

-- =========================================================
-- TABLA: citas
-- =========================================================
CREATE TABLE citas (
    id_cita INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_cliente INT UNSIGNED NOT NULL,
    id_empleado INT UNSIGNED NOT NULL,
    id_servicio INT UNSIGNED NOT NULL,
    fecha DATE NOT NULL,
    hora TIME NOT NULL,
    estado ENUM('pendiente', 'confirmada', 'cancelada', 'eliminada') NOT NULL DEFAULT 'pendiente',
    fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_citas_cliente
        FOREIGN KEY (id_cliente)
        REFERENCES clientes(id_cliente)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT fk_citas_empleado
        FOREIGN KEY (id_empleado)
        REFERENCES empleados(id_empleado)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT fk_citas_servicio
        FOREIGN KEY (id_servicio)
        REFERENCES servicios(id_servicio)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =========================================================
-- ÍNDICES ÚTILES
-- =========================================================
CREATE INDEX idx_clientes_nombre ON clientes(nombre);
CREATE INDEX idx_empleados_nombre ON empleados(nombre);
CREATE INDEX idx_servicios_nombre ON servicios(nombre);
CREATE INDEX idx_citas_fecha ON citas(fecha);
CREATE INDEX idx_citas_empleado_fecha ON citas(id_empleado, fecha);
CREATE INDEX idx_citas_cliente_fecha ON citas(id_cliente, fecha);
CREATE INDEX idx_citas_estado ON citas(estado);

-- =========================================================
-- USUARIO ADMIN DE PRUEBA
-- email: admin@peluqueria.com
-- contraseña: admin123
-- =========================================================
INSERT INTO usuarios (nombre, email, password, rol)
VALUES (
    'Administrador',
    'admin@peluqueria.com',
    '$2y$12$hUul.ZQY4n2S9/1D4U1c2uXofAnyq280o1P8pN/Lu0qqLw8HDAVSK',
    'admin'
);

-- =========================================================
-- DATOS DE PRUEBA OPCIONALES
-- =========================================================
INSERT INTO empleados (nombre, telefono, email, especialidad, activo) VALUES
('Erika Pineda', '600111111', 'erika@peluqueria.com', 'Color y corte', 1),
('Maira Lozano', '600222222', 'maira@peluqueria.com', 'Corte y peinado', 1),
('Niyireth Rodriguez', '600333333', 'niyireth@peluqueria.com', 'Mechas y color', 1);

INSERT INTO servicios (nombre, descripcion, duracion, precio, activo) VALUES
('Corte Clásico - Hombre', 'Servicio de corte clásico para hombre', 30, 11.00, 1),
('Corte pelo largo', 'Corte para cabello largo', 30, 22.00, 1),
('Tintes', 'Aplicación de tinte', 30, 25.00, 1),
('Mechas Pelo Largo', 'Servicio de mechas para cabello largo', 90, 60.00, 1);

-- Horarios de ejemplo:
-- lunes a viernes 10:00-14:00 y 16:00-20:00
-- sábado 09:00-15:00
INSERT INTO horarios_empleados (id_empleado, dia_semana, hora_inicio, hora_fin, pausa_inicio, pausa_fin, activo) VALUES
(1, 1, '10:00:00', '20:00:00', '14:00:00', '16:00:00', 1),
(1, 2, '10:00:00', '20:00:00', '14:00:00', '16:00:00', 1),
(1, 3, '10:00:00', '20:00:00', '14:00:00', '16:00:00', 1),
(1, 4, '10:00:00', '20:00:00', '14:00:00', '16:00:00', 1),
(1, 5, '10:00:00', '20:00:00', '14:00:00', '16:00:00', 1),
(1, 6, '09:00:00', '15:00:00', NULL, NULL, 1),

(2, 1, '10:00:00', '20:00:00', '14:00:00', '16:00:00', 1),
(2, 2, '10:00:00', '20:00:00', '14:00:00', '16:00:00', 1),
(2, 3, '10:00:00', '20:00:00', '14:00:00', '16:00:00', 1),
(2, 4, '10:00:00', '20:00:00', '14:00:00', '16:00:00', 1),
(2, 5, '10:00:00', '20:00:00', '14:00:00', '16:00:00', 1),
(2, 6, '09:00:00', '15:00:00', NULL, NULL, 1),

(3, 1, '10:00:00', '20:00:00', '14:00:00', '16:00:00', 1),
(3, 2, '10:00:00', '20:00:00', '14:00:00', '16:00:00', 1),
(3, 3, '10:00:00', '20:00:00', '14:00:00', '16:00:00', 1),
(3, 4, '10:00:00', '20:00:00', '14:00:00', '16:00:00', 1),
(3, 5, '10:00:00', '20:00:00', '14:00:00', '16:00:00', 1),
(3, 6, '09:00:00', '15:00:00', NULL, NULL, 1);

INSERT INTO clientes (nombre, telefono, email, id_usuario) VALUES
('Cliente de prueba', '611111111', 'cliente@correo.com', NULL),
('Marga Perez', '622222222', 'marga@correo.com', NULL),
('Carlos Herrera', '633333333', 'carlos@correo.com', NULL);