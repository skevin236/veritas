<?php
require_once __DIR__ . '/../ml_engine/PaymentGatewayGuard.php';

use VeritasWeb\Security\PhishingDetection\PaymentGatewayGuard;

$passed = 0;
$failed = 0;

function checkPay(string $name, string $url, bool $expectBlocked): void {
    global $passed, $failed;
    $res = PaymentGatewayGuard::inspectPaymentOrUrl($url, null);
    $actualBlocked = !empty($res['blocked']);
    if ($actualBlocked === $expectBlocked) {
        $passed++;
        echo "[PASS] $name -> blocked=" . ($actualBlocked ? 'true' : 'false') . " (Score: {$res['risk_score']})\n";
    } else {
        $failed++;
        echo "[FAIL] $name -> expected blocked=" . ($expectBlocked ? 'true' : 'false') . ", got " . ($actualBlocked ? 'true' : 'false') . " | " . ($res['block_explanation'] ?? '') . "\n";
    }
}

echo "=== PAYMENT GATEWAY GUARD VERIFICATION ===\n";
checkPay("Official Wompi Checkout", "https://checkout.wompi.co/p/", false);
checkPay("Official Nequi Recarga", "https://recarga.nequi.com.co/", false);
checkPay("Official PSE ACH", "https://registro.pse.com.co/PSEUserRegister/", false);
checkPay("Official PayU Latam", "https://checkout.payulatam.com/ppp-web-gateway-payu/", false);
checkPay("Official MercadoPago", "https://www.mercadopago.com.co/checkout/", false);

checkPay("Clone Wompi .xyz", "https://wompi-pagos-colombia.xyz/checkout/", true);
checkPay("Clone Nequi .top", "https://nequi-recarga-segura.top/validar", true);
checkPay("Clone PSE .live", "https://pse-bancolombia-verificacion.live/login/", true);
checkPay("IP-based Nequi scam", "http://185.220.101.5/nequi/pago.php", true);
checkPay("HTTP unencrypted Wompi", "http://wompi-pagos.com/pay", true);
checkPay("@ credential trick", "https://wompi.co@evil-scam.xyz/pay", true);

echo "\n=== SUMMARY: PASSED=$passed, FAILED=$failed ===\n";
exit($failed > 0 ? 1 : 0);
