<?php
/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - WEBHOOK: wompi_webhook.php
 * Receptor de eventos Wompi con validación criptográfica de firma SHA-256
 * ==============================================================================
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controllers/PaymentController.php';

$paymentController = new PaymentController();
$paymentController->handleWompiWebhook();
