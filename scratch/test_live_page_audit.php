<?php
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = [
    'url' => 'https://temu-pagos-clon.xyz/checkout',
    'title' => 'Pago Tarjeta',
    'has_password_input' => 1,
    'has_payment_input' => 1,
    'cross_domain_form' => 1,
    'hidden_iframes' => 1
];
ob_start();
include __DIR__ . '/../api/live_page_audit.php';
$out = ob_get_clean();
echo $out . "\n";
$res = json_decode($out, true);
if (!$res || empty($res['blocked']) || empty($res['auto_learned'])) {
    exit(1);
}
echo "LIVE PAGE AUDIT & AUTO-LEARNING VERIFIED OK!\n";
