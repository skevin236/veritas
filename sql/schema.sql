-- ==============================================================================
-- VERITAS WEB (PHISHGUARD AI)
-- Plataforma de Auditoría Heurística, Validación Institucional y Dictámenes Periciales
-- Script de Base de Datos Relacional: MySQL InnoDB
-- ==============================================================================

CREATE DATABASE IF NOT EXISTS `veritas_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `veritas_db`;

-- Desactivar temporalmente revisión de claves foráneas para recreación segura
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `solicitudes_informes`;
DROP TABLE IF EXISTS `dominios_bloqueados`;
DROP TABLE IF EXISTS `pagos_transacciones`;
DROP TABLE IF EXISTS `planes_suscripcion`;
DROP TABLE IF EXISTS `analisis_sitios`;
DROP TABLE IF EXISTS `marcas_blancas`;
DROP TABLE IF EXISTS `usuarios`;

SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------------------------
-- 1. TABLA: usuarios
-- Regla: Roles 'admin', 'analista', 'cliente'. Contraseñas cifradas con BCRYPT.
-- ------------------------------------------------------------------------------
CREATE TABLE `usuarios` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nombre` VARCHAR(150) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `rol` ENUM('admin', 'analista', 'cliente') NOT NULL DEFAULT 'cliente',
    `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_usuario_email` (`email`),
    INDEX `idx_usuario_rol` (`rol`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 2. TABLA: analisis_sitios
-- Regla: Almacena IP y servidor en privado. Riesgo de 0 a 100.
-- ------------------------------------------------------------------------------
CREATE TABLE `analisis_sitios` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `radicado` VARCHAR(50) NOT NULL UNIQUE,
    `url` TEXT NOT NULL,
    `dominio` VARCHAR(255) NOT NULL,
    `ip_host` VARCHAR(64) NULL,
    `pais` VARCHAR(100) NULL,
    `hosting` VARCHAR(255) NULL,
    `score` INT NOT NULL DEFAULT 0,
    `estado` ENUM('seguro', 'sospechoso', 'critico') NOT NULL DEFAULT 'seguro',
    `detalles_json` LONGTEXT NULL,
    `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_analisis_radicado` (`radicado`),
    INDEX `idx_analisis_dominio` (`dominio`),
    INDEX `idx_analisis_estado` (`estado`),
    INDEX `idx_analisis_fecha` (`creado_en`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 3. TABLA: planes_suscripcion
-- Regla: Planes comerciales para acceso a informes forenses ilimitados.
-- ------------------------------------------------------------------------------
CREATE TABLE `planes_suscripcion` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nombre_plan` VARCHAR(100) NOT NULL,
    `precio` DECIMAL(12,2) NOT NULL,
    `vigencia_dias` INT NOT NULL DEFAULT 30,
    `solicitudes_incluidas` INT NOT NULL DEFAULT 10, -- -1 para solicitudes ilimitadas
    `descripcion` TEXT NULL,
    `activo` TINYINT(1) NOT NULL DEFAULT 1,
    `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 4. TABLA: pagos_transacciones
-- Regla: Registro transacciones Wompi / Nequi con webhooks criptográficos SHA-256.
-- ------------------------------------------------------------------------------
CREATE TABLE `pagos_transacciones` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `usuario_id` INT NULL,
    `plan_id` INT NOT NULL,
    `referencia_pasarela` VARCHAR(120) NOT NULL UNIQUE,
    `pasarela` ENUM('wompi', 'nequi') NOT NULL,
    `monto` DECIMAL(12,2) NOT NULL,
    `estado` ENUM('PENDIENTE', 'APROBADO', 'DECLINADO', 'ERROR') NOT NULL DEFAULT 'PENDIENTE',
    `token_firma` VARCHAR(255) NULL,
    `datos_pasarela` LONGTEXT NULL,
    `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_pago_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_pago_plan` FOREIGN KEY (`plan_id`) REFERENCES `planes_suscripcion` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX `idx_pago_ref` (`referencia_pasarela`),
    INDEX `idx_pago_estado` (`estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 5. TABLA: dominios_bloqueados
-- Regla: Registro histórico de sitios fraudulentos bloqueados.
-- ------------------------------------------------------------------------------
CREATE TABLE `dominios_bloqueados` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `analisis_id` INT NULL,
    `analista_id` INT NULL,
    `dominio` VARCHAR(255) NOT NULL UNIQUE,
    `motivo` TEXT NOT NULL,
    `fecha_bloqueo` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_bloqueo_analisis` FOREIGN KEY (`analisis_id`) REFERENCES `analisis_sitios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_bloqueo_analista` FOREIGN KEY (`analista_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX `idx_bloqueo_dominio` (`dominio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 6. TABLA: solicitudes_informes
-- Regla: Control de estados: 'pendiente', 'generado', 'entregado'.
-- ------------------------------------------------------------------------------
CREATE TABLE `solicitudes_informes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `analisis_id` INT NOT NULL,
    `cliente_nombre` VARCHAR(150) NOT NULL,
    `whatsapp` VARCHAR(50) NOT NULL,
    `estado` ENUM('pendiente', 'generado', 'entregado') NOT NULL DEFAULT 'pendiente',
    `pdf_ruta` VARCHAR(255) NULL,
    `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_solicitud_analisis` FOREIGN KEY (`analisis_id`) REFERENCES `analisis_sitios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_solicitud_estado` (`estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 7. TABLA: marcas_blancas (Lista Blanca de marcas para Heurística Anti-Suplantación)
-- ------------------------------------------------------------------------------
CREATE TABLE `marcas_blancas` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nombre` VARCHAR(100) NOT NULL,
    `dominio_oficial` VARCHAR(255) NOT NULL,
    `patron_phishing` VARCHAR(255) NULL,
    `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_marca_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- INSERTS SEMILLA / DATOS POR DEFECTO
-- ==============================================================================

-- Usuarios del sistema con contraseñas BCRYPT
-- Admin123*    -> $2y$10$wE95tAqy5V25J2d.Q6K35OGY652j7B2Yj75jPcvhO3c22L.iW3F6a
-- Analista123* -> $2y$10$yI28hH8Z9i6G1vYxYqKz7OQjH6wF7p1RzM2y0K5J3e4F7v5e6d2Cq
-- Cliente123*  -> $2y$10$8h6qN3kL7wF2bV9mO5pQ1.R3zY5vX9wZ8kM2j1H4e6G8c9B7a3D0e
INSERT INTO `usuarios` (`nombre`, `email`, `password`, `rol`) VALUES
('Administrador Veritas', 'veritasweb83@gmail.com', '$2y$10$wE95tAqy5V25J2d.Q6K35OGY652j7B2Yj75jPcvhO3c22L.iW3F6a', 'admin'),
    
('Analista Forense Senior', 'analista@veritasweb.co', '$2y$10$yI28hH8Z9i6G1vYxYqKz7OQjH6wF7p1RzM2y0K5J3e4F7v5e6d2Cq', 'analista'),
('Cliente Corporativo', 'cliente@veritasweb.co', '$2y$10$8h6qN3kL7wF2bV9mO5pQ1.R3zY5vX9wZ8kM2j1H4e6G8c9B7a3D0e', 'cliente');

-- Planes de suscripción comercial (Con Prueba Gratuita de 5 Días)
INSERT INTO `planes_suscripcion` (`nombre_plan`, `precio`, `vigencia_dias`, `solicitudes_incluidas`, `descripcion`, `activo`) VALUES
('Prueba Gratuita (5 Días)', 0.00, 5, 2, 'Acceso completo al motor de detección de spam e IA por 5 días sin ingresar tarjeta de crédito.', 1),
('Plan Básico - Auditoría Rápida', 29900.00, 30, 10, 'Acceso a escaneos prioritarios y emisión de 10 dictámenes periciales certificados para personas naturales.', 1),
('Plan Profesional - Peritaje Forense', 89900.00, 30, 50, 'Telemetría de red avanzada, inspección DOM profunda, geolocalización de servidores y 50 informes PDF.', 1);

-- Marcas reconocidas en Colombia e Internacionales para validación de suplantación (Lista Blanca)
INSERT INTO `marcas_blancas` (`nombre`, `dominio_oficial`, `patron_phishing`) VALUES
('Bancolombia', 'bancolombia.com', 'bancolombia|banc0lombia|sucursalpersonas|bcolombia'),
('Nequi', 'nequi.com.co', 'nequi|recarganequi|billeteranequi'),
('Davivienda', 'davivienda.com', 'davivienda|daviplata|portalpersonasdavivienda'),
('Banco de Bogotá', 'bancodebogota.com', 'bancodebogota|bogota-seguridad'),
('DIAN Colombia', 'dian.gov.co', 'dian|muisca|declaracion-dian'),
('PSE Colombia', 'pse.com.co', 'pse|pagosseguros|enlace-pse'),
('Mercado Libre', 'mercadolibre.com.co', 'mercadolibre|mercadopago|micuenta-mercadolibre'),
('Google', 'google.com', 'google|accounts-google|gmail-security'),
('Facebook / Meta', 'facebook.com', 'facebook|meta-security|login-fb');

-- Ejemplo inicial de análisis para pruebas forenses
INSERT INTO `analisis_sitios` (`radicado`, `url`, `dominio`, `ip_host`, `pais`, `hosting`, `score`, `estado`, `detalles_json`) VALUES
('VW-2026-0001', 'https://banc0lombia-seguridad-login.xyz/ingreso', 'banc0lombia-seguridad-login.xyz', '185.220.101.5', 'Rusia (RU)', 'Hostinger / Offshore Cloud', 94, 'critico', '{"ssl":false,"typosquatting":true,"marca_suplantada":"Bancolombia","inputs_password":2,"action_crossdomain":true,"motivos":["Dominio utiliza nombre de marca Bancolombia en TLD no oficial","Formulario solicita contrase\u00f1a hacia servidor externo","Certificado SSL autofirmado"]}'),
('VW-2026-0002', 'https://www.bancolombia.com/personas', 'bancolombia.com', '104.18.25.120', 'Estados Unidos (US)', 'Cloudflare Inc.', 5, 'seguro', '{"ssl":true,"typosquatting":false,"marca_suplantada":null,"inputs_password":0,"action_crossdomain":false,"motivos":["Dominio institucional oficial verificado en Lista Blanca"]}');

-- Dominio bloqueado histórico de prueba
INSERT INTO `dominios_bloqueados` (`analisis_id`, `analista_id`, `dominio`, `motivo`) VALUES
(1, 2, 'banc0lombia-seguridad-login.xyz', 'Sitio detectado capturando credenciales bancarias mediante portal clonado de sucursal virtual.');
