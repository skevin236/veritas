<?php
/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - WEBHOOK: nequi_webhook.php
 * Receptor de eventos Nequi Negocios con validación de firma criptográfica SHA-256
 * ==============================================================================
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controllers/PaymentController.php';

$paymentController = new PaymentController();
$paymentController->handleNequiWebhook();
