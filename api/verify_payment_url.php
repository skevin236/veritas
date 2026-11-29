<?php
/**
 * API REST: Escudo Interceptor Pre-Pago (Wompi, Nequi, PSE, Checkout & Enlaces)
 * Intercede antes de cualquier redirección o pago, verifica legitimidad y bloquea fraudes.
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
@session_write_close();

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../ml_engine/PaymentGatewayGuard.php';

use VeritasWeb\Security\PhishingDetection\PaymentGatewayGuard;

$rawInput = file_get_contents('php://input');
$input = !empty($rawInput) ? json_decode($rawInput, true) : null;
if (!is_array($input)) {
    $input = !empty($_POST) ? $_POST : $_GET;
}

$url = trim($input['url'] ?? '');
if (empty($url)) {
    echo json_encode([
        'success' => false,
        'error'   => 'Debe especificar la URL de la pasarela o enlace a verificar.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$pdo = null;
try {
    $pdo = Database::getConnection();
} catch (\Throwable $e) {}

$result = PaymentGatewayGuard::inspectPaymentOrUrl($url, $pdo);
echo json_encode($result, JSON_UNESCAPED_UNICODE);
