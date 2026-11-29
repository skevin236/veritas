<?php
/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - LAYOUT: header.php
 * Barra de navegación global (glass navy) y apertura del contenedor principal
 * ==============================================================================
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../controllers/AuthController.php';

$currentUser = AuthController::getCurrentUser();
$currentRoute = $_GET['route'] ?? 'home';

// Iniciales del usuario para el avatar del navbar
$userInitials = '';
if ($currentUser) {
    $nameParts = preg_split('/\s+/', trim($currentUser['nombre']));
    $userInitials = strtoupper(substr($nameParts[0] ?? 'U', 0, 1) . substr($nameParts[1] ?? '', 0, 1));
}
$roleLabel = $currentUser ? ucfirst($currentUser['rol']) : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#061224">
    <meta name="description" content="Veritas Web — auditoría heurística, validación institucional y dictámenes periciales de phishing.">
    <title><?= APP_NAME ?> — Plataforma de Auditoría Heurística y Dictámenes Periciales</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/variables.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/dashboard.css">
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath fill='%232f6bff' d='M12 2l8 3.5v6c0 5-3.4 8.8-8 10.5-4.6-1.7-8-5.5-8-10.5v-6L12 2z'/%3E%3C/svg%3E">
</head>
<body>

<header class="navbar">
    <div class="nav-inner">
        <div class="nav-brand">
            <a href="<?= BASE_URL ?>/index.php?route=home">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3l7 3v5.5c0 4.3-2.9 7.6-7 9.5-4.1-1.9-7-5.2-7-9.5V6l7-3z"></path>
                        <path d="M9 12.2l2.1 2.1 4.1-4.3"></path>
                    </svg>
                </span>
                <span class="brand-text-wrap">
                    <span class="brand-title"><?= APP_NAME ?></span>
                    <span class="brand-badge">PhishGuard AI</span>
                </span>
            </a>
        </div>

        <nav aria-label="Navegación principal">
            <ul class="nav-links">
                <li><a href="<?= BASE_URL ?>/index.php?route=home" class="<?= in_array($currentRoute, ['', 'home'], true) ? 'is-active' : '' ?>">Escáner</a></li>
                <li><a href="<?= BASE_URL ?>/index.php?route=checkout" class="<?= $currentRoute === 'checkout' ? 'is-active' : '' ?>">Planes</a></li>

                <?php if ($currentUser && in_array($currentUser['rol'], ['admin', 'analista'])): ?>
                    <li><a href="<?= BASE_URL ?>/index.php?route=analyst/threats" class="<?= str_starts_with($currentRoute, 'analyst/') ? 'is-active' : '' ?>">Consola Forense</a></li>
                <?php endif; ?>

                <?php if ($currentUser && $currentUser['rol'] === 'admin'): ?>
                    <li><a href="<?= BASE_URL ?>/index.php?route=admin/dashboard" class="<?= $currentRoute === 'admin/dashboard' ? 'is-active' : '' ?>">Panel Admin</a></li>
                    <li><a href="<?= BASE_URL ?>/index.php?route=admin/sales" class="<?= $currentRoute === 'admin/sales' ? 'is-active' : '' ?>">Ventas</a></li>
                    <li><a href="<?= BASE_URL ?>/index.php?route=admin/brands" class="<?= $currentRoute === 'admin/brands' ? 'is-active' : '' ?>">Lista Blanca</a></li>
                <?php endif; ?>

                <li class="nav-divider" aria-hidden="true"></li>

                <?php if ($currentUser): ?>
                    <li>
                        <span class="user-chip">
                            <span class="user-avatar" aria-hidden="true"><?= htmlspecialchars($userInitials ?: 'U') ?></span>
                            <span class="user-meta">
                                <strong><?= htmlspecialchars($currentUser['nombre']) ?></strong>
                                <small><?= htmlspecialchars($roleLabel) ?></small>
                            </span>
                        </span>
                    </li>
                    <li><a href="<?= BASE_URL ?>/index.php?route=logout" class="btn btn-outline btn-sm">Salir</a></li>
                <?php else: ?>
                    <li><a href="<?= BASE_URL ?>/index.php?route=login" class="btn btn-primary btn-sm">Acceso Pericial</a></li>
                <?php endif; ?>
            </ul>
        </nav>

        <button class="nav-toggle" type="button" aria-label="Abrir menú de navegación" aria-expanded="false">
            <span></span>
            <span></span>
            <span></span>
        </button>
    </div>
</header>

<main class="main-wrapper">
    <?php if (!empty($_SESSION['flash_error'])): ?>
        <div class="alert alert-danger" role="alert">
            <?= htmlspecialchars($_SESSION['flash_error']) ?>
        </div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <?php if (!empty($_SESSION['flash_success'])): ?>
        <div class="alert alert-success" role="status">
            <?= htmlspecialchars($_SESSION['flash_success']) ?>
        </div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>
