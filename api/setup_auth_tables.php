<?php
/**
 * ==============================================================================
 * VERITAS WEB - MIGRACIÓN DE BASE DE DATOS: PERFILES, OTP, PLANES Y SEGURIDAD
 * ==============================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $pdo = Database::getConnection();

    // 1. Columnas adicionales para la tabla `usuarios`
    $columnsToAdd = [
        "ADD COLUMN `perfil_tipo` ENUM('estudiante', 'personal', 'empresa', 'perito') NOT NULL DEFAULT 'personal'",
        "ADD COLUMN `estado` ENUM('pendiente_otp', 'activo', 'revision_perito', 'bloqueado') NOT NULL DEFAULT 'pendiente_otp'",
        "ADD COLUMN `codigo_otp` VARCHAR(10) NULL",
        "ADD COLUMN `otp_expira` DATETIME NULL",
        "ADD COLUMN `otp_intentos` INT NOT NULL DEFAULT 0",
        "ADD COLUMN `plan` ENUM('gratis', 'pro', 'empresa') NOT NULL DEFAULT 'gratis'",
        "ADD COLUMN `creditos_restantes` INT NOT NULL DEFAULT 3",
        "ADD COLUMN `creditos_totales` INT NOT NULL DEFAULT 3",
        "ADD COLUMN `plan_expira` DATETIME NULL",
        "ADD COLUMN `cedula` VARCHAR(50) NULL",
        "ADD COLUMN `tarjeta_profesional` VARCHAR(80) NULL",
        "ADD COLUMN `diploma_archivo` VARCHAR(255) NULL",
        "ADD COLUMN `diploma_hash` VARCHAR(64) NULL",
        "ADD COLUMN `motivo_bloqueo` TEXT NULL"
    ];

    // Verificar qué columnas ya existen
    $existingCols = [];
    $stmt = $pdo->query("SHOW COLUMNS FROM usuarios");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $existingCols[] = $row['Field'];
    }

    foreach ($columnsToAdd as $colDef) {
        preg_match('/ADD COLUMN `([^`]+)`/', $colDef, $matches);
        $colName = $matches[1] ?? '';
        if ($colName && !in_array($colName, $existingCols)) {
            $pdo->exec("ALTER TABLE usuarios $colDef");
        }
    }

    // Asegurar que el Administrador Principal (veritasweb83@gmail.com) esté activo con plan empresa
    $pdo->exec("UPDATE usuarios SET estado = 'activo', perfil_tipo = 'empresa', plan = 'empresa', creditos_restantes = 9999 WHERE email = 'veritasweb83@gmail.com'");

    // 2. Tabla de Certificaciones y Diplomas de Peritos
    $pdo->exec("CREATE TABLE IF NOT EXISTS `peritos_certificaciones` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `usuario_id` INT NOT NULL,
        `cedula` VARCHAR(50) NOT NULL,
        `tarjeta_profesional` VARCHAR(80) NOT NULL,
        `archivo_nombre` VARCHAR(255) NOT NULL,
        `archivo_ruta` VARCHAR(255) NOT NULL,
        `hash_sha256` VARCHAR(64) NOT NULL,
        `analisis_heuristico_json` LONGTEXT NULL,
        `estado_acreditacion` ENUM('pendiente', 'aprobado', 'rechazado') NOT NULL DEFAULT 'pendiente',
        `observaciones_soc` TEXT NULL,
        `revisado_por` INT NULL,
        `subido_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX `idx_perito_usuario` (`usuario_id`),
        INDEX `idx_perito_estado` (`estado_acreditacion`),
        FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // 3. Tabla de Alertas de Seguridad & Radar Anti-Abuso / Anti-Clonación
    $pdo->exec("CREATE TABLE IF NOT EXISTS `alertas_seguridad` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `usuario_id` INT NULL,
        `ip_origen` VARCHAR(64) NOT NULL,
        `tipo_evento` VARCHAR(80) NOT NULL,
        `descripcion` TEXT NOT NULL,
        `payload_detectado` TEXT NULL,
        `nivel` ENUM('info', 'advertencia', 'critico') NOT NULL DEFAULT 'advertencia',
        `bloqueado` TINYINT(1) NOT NULL DEFAULT 0,
        `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX `idx_alerta_ip` (`ip_origen`),
        INDEX `idx_alerta_nivel` (`nivel`),
        INDEX `idx_alerta_fecha` (`creado_en`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Tabla de Alertas de Seguridad lista para telemetría 100% real
    // No se insertan registros ficticios ni mocks para garantizar métricas reales.

    echo json_encode([
        'success' => true,
        'message' => 'Esquema de autenticación, onboarding, peritos y alertas de seguridad configurado correctamente.'
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}
