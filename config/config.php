<?php
/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - ARCHIVO DE CONFIGURACIÓN GLOBAL
 * Monolito MVC PHP 8.x & MySQL InnoDB
 * ==============================================================================
 */

// Evitar doble carga
if (!defined('VERITAS_CONFIG_LOADED')) {
    define('VERITAS_CONFIG_LOADED', true);

    // Configuración de visualización de errores (Modo desarrollo)
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);

    // Zona Horaria para Colombia
    date_default_timezone_set('America/Bogota');

    // Iniciar sesión PHP si aún no está activa
    if (session_status() === PHP_SESSION_NONE) {
        @session_start();
    }

    // Información de la Aplicación
    define('APP_NAME', 'Veritas Web');
    define('APP_SUBTITLE', 'PhishGuard AI Forensics');
    define('APP_VERSION', '1.0.0');
    define('APP_LIMIT_DATE', '6 de diciembre');

    // Detección dinámica de BASE_URL para XAMPP, Laragon o Servidor Integrado PHP
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    
    // Obtener la carpeta base del script relativo a document root
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $basePath = ($scriptDir === '/' || $scriptDir === '.') ? '' : $scriptDir;
    // Si estamos dentro de subdirectorios como api/ o controllers/, normalizamos hacia la raíz
    $basePath = preg_replace('#/(api|controllers|views|models|config)$#', '', $basePath);

    define('BASE_URL', rtrim($protocol . $host . $basePath, '/'));

    // Correo de contacto legal y de privacidad
    if (!defined('CONTACT_EMAIL')) {
        define('CONTACT_EMAIL', 'soporte@veritasweb.co');
    }

    // Rutas del Sistema de Archivos
    define('ROOT_PATH', realpath(__DIR__ . '/..'));
    define('CONFIG_PATH', ROOT_PATH . '/config');
    define('CONTROLLERS_PATH', ROOT_PATH . '/controllers');
    define('MODELS_PATH', ROOT_PATH . '/models');
    define('VIEWS_PATH', ROOT_PATH . '/views');
    define('REPORTS_PDF_PATH', ROOT_PATH . '/reports_pdf');

    // Credenciales de Base de Datos (MySQL / MariaDB en XAMPP o Laragon)
    define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
    define('DB_PORT', getenv('DB_PORT') ?: '3306');
    define('DB_NAME', getenv('DB_NAME') ?: 'veritas_db');
    define('DB_USER', getenv('DB_USER') ?: 'root');
    define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
    define('DB_CHARSET', 'utf8mb4');

    // Pasarela Wompi (Bancolombia) - Llaves Sandbox
    define('WOMPI_PUBLIC_KEY', 'pub_test_Q5yDA9xoKdePzhSGeVe9XMjyUMeoQ7m9');
    define('WOMPI_PRIVATE_KEY', 'prv_test_K29f0kspOq3z910fjkLmsw0192jfkals');
    define('WOMPI_INTEGRITY_SECRET', 'test_integrity_4a2vQ8wW1g6P3kM7rT9xY0zB5cV8n');
    define('WOMPI_CHECKOUT_URL', 'https://checkout.wompi.co/p/');

    // Pasarela Nequi Negocios - Sandbox
    define('NEQUI_CLIENT_ID', 'sandbox-nequi-client-id-veritas');
    define('NEQUI_CLIENT_SECRET', 'sandbox-nequi-secret-key-92819230');
    define('NEQUI_API_KEY', 'sandbox-nequi-api-key-veritas-2026');
    define('NEQUI_WEBHOOK_SECRET', 'nequi_sha256_webhook_secret_signature');

    // Llaves para Envío de Correo Real vía API (Brevo o Resend)
    define('BREVO_API_KEY', getenv('BREVO_API_KEY') ?: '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');
    define('RESEND_API_KEY', getenv('RESEND_API_KEY') ?: '');

    // Soporte Oficial vía WhatsApp (Canal Directo)
    define('WHATSAPP_NUMBER', '573001234567');
    define('WHATSAPP_DEFAULT_MSG', 'Hola Veritas Web, he detectado un sitio web sospechoso y requiero verificación pericial: ');

    // Parámetros de Semáforo Heurístico de Riesgo (0 a 100)
    define('RISK_SAFE_MAX', 25);         // 0 - 25: Seguro (Verde)
    define('RISK_SUSPICIOUS_MAX', 69);   // 26 - 69: Sospechoso (Amarillo / Naranja)
    define('RISK_CRITICAL_MIN', 70);     // 70 - 100: Crítico Phishing (Rojo)
}
