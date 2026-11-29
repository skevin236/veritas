<?php
/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - CONTROLADOR: PaymentController
 * Pasarela Wompi (Bancolombia) y Nequi Negocios con validación de firmas SHA-256
 * ==============================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/Payment.php';
require_once __DIR__ . '/AuthController.php';

class PaymentController {

    /**
     * Muestra la vista de checkout con los planes comerciales y widgets de pago
     */
    public function showCheckout(): void {
        $plans = Payment::getPlans();
        $selectedPlanId = (int)($_GET['plan_id'] ?? ($plans[1]['id'] ?? ($plans[0]['id'] ?? 1)));
        $currentUser = AuthController::getCurrentUser();

        require_once VIEWS_PATH . '/layouts/header.php';
        require_once VIEWS_PATH . '/client/checkout_planes.php';
        require_once VIEWS_PATH . '/layouts/footer.php';
    }

    /**
     * Inicia una intención de pago y genera la firma de integridad SHA-256
     */
    public function initiatePayment(): void {
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
               || (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false);

        $planId = 0;
        $pasarela = 'wompi';

        if ($isAjax) {
            $input = json_decode(file_get_contents('php://input'), true);
            $planId = (int)($input['plan_id'] ?? 0);
            $pasarela = strtolower(trim($input['pasarela'] ?? 'wompi'));
        } else {
            $planId = (int)($_POST['plan_id'] ?? 0);
            $pasarela = strtolower(trim($_POST['pasarela'] ?? 'wompi'));
        }

        $plan = Payment::getPlanById($planId);
        if (!$plan) {
            $err = ['success' => false, 'error' => 'Plan de suscripción no válido.'];
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode($err);
                exit;
            }
            $_SESSION['flash_error'] = $err['error'];
            header("Location: " . BASE_URL . "/index.php?route=checkout");
            exit;
        }

        $currentUser = AuthController::getCurrentUser();
        $userId = $currentUser['id'] ?? null;
        $monto = (float)$plan['precio'];

        // Registrar transacción inicial en estado PENDIENTE usando transacción PDO
        $trx = Payment::createTransaction($planId, $userId, $pasarela, $monto);
        if (!$trx) {
            $err = ['success' => false, 'error' => 'No fue posible inicializar la pasarela de pago.'];
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode($err);
                exit;
            }
            $_SESSION['flash_error'] = $err['error'];
            header("Location: " . BASE_URL . "/index.php?route=checkout");
            exit;
        }

        $referencia = $trx['referencia_pasarela'];
        $montoEnCentavos = (int)round($monto * 100);

        // Firma criptográfica de integridad SHA-256 para Wompi
        $firmaWompi = Payment::generateWompiIntegritySignature($referencia, $monto);

        $response = [
            'success'              => true,
            'transaction_id'       => $trx['id'],
            'referencia'           => $referencia,
            'monto'                => $monto,
            'monto_centavos'       => $montoEnCentavos,
            'moneda'               => 'COP',
            'pasarela'             => $pasarela,
            'nombre_plan'          => $plan['nombre_plan'],
            'wompi_public_key'     => WOMPI_PUBLIC_KEY,
            'wompi_signature'      => $firmaWompi,
            'redirect_url'         => BASE_URL . "/index.php?route=payment/confirm&ref=" . urlencode($referencia)
        ];

        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($response);
            exit;
        }

        // Si fue POST directo, redirigir a confirmación o simulación
        header("Location: " . BASE_URL . "/index.php?route=payment/confirm&ref=" . urlencode($referencia));
        exit;
    }

    /**
     * Pantalla de confirmación de pago y estado de la orden
     */
    public function confirmPayment(): void {
        $ref = $_GET['ref'] ?? ($_GET['id'] ?? '');
        $trx = Payment::findByReference($ref);

        if (!$trx) {
            $_SESSION['flash_error'] = 'No se encontró la referencia de pago especificada.';
            header("Location: " . BASE_URL . "/index.php?route=checkout");
            exit;
        }

        require_once VIEWS_PATH . '/layouts/header.php';
        ?>
        <div class="checkout-container">
            <div class="card payment-status-card text-center">
                <?php if ($trx['estado'] === 'APROBADO'): ?>
                    <span class="icon-success">OK</span>
                    <h2>¡Pago Confirmado y Aprobado!</h2>
                    <p>Su suscripción a <strong><?= htmlspecialchars($trx['nombre_plan']) ?></strong> ha sido activada con éxito.</p>
                <?php elseif ($trx['estado'] === 'PENDIENTE'): ?>
                    <span class="icon-pending">⏳</span>
                    <h2>Transacción en Verificación</h2>
                    <p>La pasarela <strong><?= strtoupper($trx['pasarela']) ?></strong> se encuentra procesando la confirmación bancaria.</p>
                <?php else: ?>
                    <span class="icon-danger">X</span>
                    <h2>Estado de la Transacción: <?= strtoupper($trx['estado']) ?></h2>
                    <p>No se pudo completar el cobro. Por favor intente con otro método o comuníquese con soporte.</p>
                <?php endif; ?>

                <div class="trx-receipt">
                    <div class="receipt-row">
                        <span>Referencia Veritas:</span>
                        <code><?= htmlspecialchars($trx['referencia_pasarela']) ?></code>
                    </div>
                    <div class="receipt-row">
                        <span>Plan Contratado:</span>
                        <strong><?= htmlspecialchars($trx['nombre_plan']) ?></strong>
                    </div>
                    <div class="receipt-row">
                        <span>Monto Liquidado:</span>
                        <strong>$<?= number_format($trx['monto'], 0, ',', '.') ?> COP</strong>
                    </div>
                    <div class="receipt-row">
                        <span>Pasarela:</span>
                        <span><?= strtoupper($trx['pasarela']) ?></span>
                    </div>
                    <div class="receipt-row">
                        <span>Estado Actual:</span>
                        <span class="badge-status-<?= strtolower($trx['estado']) ?>"><?= $trx['estado'] ?></span>
                    </div>
                </div>

                <div class="actions-group">
                    <?php if ($trx['estado'] === 'PENDIENTE'): ?>
                        <!-- Botón para simular webhook en entorno local Sandbox de prueba -->
                        <form action="<?= BASE_URL ?>/index.php?route=payment/simulate-approval" method="POST" style="display:inline-block; margin-bottom: 10px;">
                            <input type="hidden" name="ref" value="<?= htmlspecialchars($trx['referencia_pasarela']) ?>">
                            <button type="submit" class="btn btn-secondary">Simular Aprobación Sandbox (Local Dev)</button>
                        </form>
                    <?php endif; ?>

                    <a href="<?= BASE_URL ?>/index.php?route=home" class="btn btn-primary">Volver al Escáner Principal</a>
                    <a href="https://wa.me/<?= WHATSAPP_NUMBER ?>?text=<?= urlencode('Hola Veritas Web, requiero validar mi pago con referencia ' . $trx['referencia_pasarela']) ?>" target="_blank" class="btn btn-whatsapp">
                        Notificar por WhatsApp
                    </a>
                </div>
            </div>
        </div>
        <?php
        require_once VIEWS_PATH . '/layouts/footer.php';
    }

    /**
     * Helper de entorno Sandbox local para simular la aprobación de una transacción pendiente
     */
    public function simulateApproval(): void {
        $ref = $_POST['ref'] ?? '';
        if (!empty($ref)) {
            $mockData = [
                'simulated_by' => 'Sandbox Environment Dev Test',
                'timestamp'    => time(),
                'status'       => 'APPROVED'
            ];
            Payment::updateTransactionStatus($ref, 'APROBADO', 'simulated_hash_sha256', $mockData);
            $_SESSION['flash_success'] = 'Transacción Sandbox aprobada exitosamente mediante transacción PDO.';
        }
        header("Location: " . BASE_URL . "/index.php?route=payment/confirm&ref=" . urlencode($ref));
        exit;
    }

    /**
     * Webhook oficial de Wompi con validación criptográfica SHA-256
     */
    public function handleWompiWebhook(): void {
        $rawInput = file_get_contents('php://input');
        $payload = json_decode($rawInput, true);

        if (!$payload || !isset($payload['event'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Payload JSON no válido']);
            exit;
        }

        // Validación de la firma criptográfica SHA-256
        $isValidSignature = Payment::verifyWompiWebhook($payload);
        if (!$isValidSignature) {
            http_response_code(401);
            echo json_encode(['error' => 'Firma SHA-256 inválida o no autorizada']);
            exit;
        }

        $event = $payload['event'] ?? '';
        if ($event === 'transaction.updated') {
            $trxData = $payload['data']['transaction'] ?? [];
            $referencia = $trxData['reference'] ?? '';
            $status = strtoupper($trxData['status'] ?? 'ERROR');

            $nuevoEstado = match ($status) {
                'APPROVED' => 'APROBADO',
                'DECLINED' => 'DECLINADO',
                'VOIDED', 'ERROR' => 'ERROR',
                default => 'PENDIENTE'
            };

            $tokenFirma = $payload['signature']['checksum'] ?? null;
            Payment::updateTransactionStatus($referencia, $nuevoEstado, $tokenFirma, $trxData);
        }

        http_response_code(200);
        echo json_encode(['status' => 'recibido']);
        exit;
    }

    /**
     * Webhook de Nequi Negocios con validación criptográfica SHA-256
     */
    public function handleNequiWebhook(): void {
        $rawInput = file_get_contents('php://input');
        $signatureHeader = $_SERVER['HTTP_X_NEQUI_SIGNATURE'] ?? '';

        $isValid = Payment::verifyNequiWebhook($rawInput, $signatureHeader);
        if (!$isValid) {
            http_response_code(401);
            echo json_encode(['error' => 'Firma Nequi no válida']);
            exit;
        }

        $payload = json_decode($rawInput, true);
        $referencia = $payload['referencia'] ?? '';
        $estado = strtoupper($payload['estado'] ?? 'ERROR');

        $nuevoEstado = ($estado === 'APROBADO' || $estado === 'SUCCESS') ? 'APROBADO' : 'DECLINADO';
        Payment::updateTransactionStatus($referencia, $nuevoEstado, $signatureHeader, $payload);

        http_response_code(200);
        echo json_encode(['status' => 'recibido']);
        exit;
    }
}
