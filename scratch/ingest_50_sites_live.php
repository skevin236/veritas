<?php
function runSingleSiteAudit(array $sitePayload): ?array {
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = $sitePayload;
    ob_start();
    include __DIR__ . '/../api/live_page_audit.php';
    $out = ob_get_clean();
    return json_decode($out, true);
}

$sitesToStudy = [
    // Oficiales / Seguros (20)
    ['url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'title' => 'YouTube Oficial', 'has_password_input' => 0, 'has_payment_input' => 0, 'cross_domain_form' => 0],
    ['url' => 'https://www.google.com/', 'title' => 'Google Search', 'has_password_input' => 0, 'has_payment_input' => 0, 'cross_domain_form' => 0],
    ['url' => 'https://www.bancolombia.com/personas', 'title' => 'Bancolombia Sucursal Virtual', 'has_password_input' => 1, 'has_payment_input' => 0, 'cross_domain_form' => 0],
    ['url' => 'https://www.nequi.com.co/', 'title' => 'Nequi Colombia Oficial', 'has_password_input' => 0, 'has_payment_input' => 0, 'cross_domain_form' => 0],
    ['url' => 'https://www.dian.gov.co/', 'title' => 'DIAN Colombia Oficial', 'has_password_input' => 0, 'has_payment_input' => 0, 'cross_domain_form' => 0],
    ['url' => 'https://checkout.wompi.co/p/', 'title' => 'Pasarela Oficial Wompi', 'has_password_input' => 0, 'has_payment_input' => 1, 'cross_domain_form' => 0],
    ['url' => 'https://registro.pse.com.co/', 'title' => 'Botón Oficial PSE ACH', 'has_password_input' => 0, 'has_payment_input' => 1, 'cross_domain_form' => 0],
    ['url' => 'https://www.temu.com/', 'title' => 'Temu Tienda Oficial', 'has_password_input' => 0, 'has_payment_input' => 0, 'cross_domain_form' => 0],
    ['url' => 'https://www.mercadolibre.com.co/', 'title' => 'Mercado Libre Colombia', 'has_password_input' => 0, 'has_payment_input' => 0, 'cross_domain_form' => 0],
    ['url' => 'https://www.amazon.com/', 'title' => 'Amazon Shopping', 'has_password_input' => 0, 'has_payment_input' => 0, 'cross_domain_form' => 0],
    ['url' => 'https://chatgpt.com/', 'title' => 'OpenAI ChatGPT', 'has_password_input' => 0, 'has_payment_input' => 0, 'cross_domain_form' => 0],
    ['url' => 'https://platzi.com/', 'title' => 'Platzi Educación', 'has_password_input' => 1, 'has_payment_input' => 0, 'cross_domain_form' => 0],
    ['url' => 'https://co.indeed.com/', 'title' => 'Indeed Empleos Colombia', 'has_password_input' => 0, 'has_payment_input' => 0, 'cross_domain_form' => 0],
    ['url' => 'https://www.buscalibre.com.co/', 'title' => 'Buscalibre Colombia', 'has_password_input' => 0, 'has_payment_input' => 0, 'cross_domain_form' => 0],
    ['url' => 'https://github.com/', 'title' => 'GitHub Platform', 'has_password_input' => 1, 'has_payment_input' => 0, 'cross_domain_form' => 0],
    ['url' => 'https://www.nu.com.co/', 'title' => 'Nu Colombia Oficial', 'has_password_input' => 0, 'has_payment_input' => 0, 'cross_domain_form' => 0],
    ['url' => 'https://www.davivienda.com/', 'title' => 'Davivienda Portal', 'has_password_input' => 1, 'has_payment_input' => 0, 'cross_domain_form' => 0],
    ['url' => 'https://www.netflix.com/', 'title' => 'Netflix Streaming', 'has_password_input' => 1, 'has_payment_input' => 0, 'cross_domain_form' => 0],
    ['url' => 'https://open.spotify.com/', 'title' => 'Spotify Web Player', 'has_password_input' => 0, 'has_payment_input' => 0, 'cross_domain_form' => 0],
    ['url' => 'https://www.wikipedia.org/', 'title' => 'Wikipedia Enciclopedia', 'has_password_input' => 0, 'has_payment_input' => 0, 'cross_domain_form' => 0],

    // Peligrosos / Phishing / Estafas (10)
    ['url' => 'https://wompi-pagos-colombia.xyz/checkout', 'title' => 'Clon Wompi Pago Tarjeta', 'has_password_input' => 0, 'has_payment_input' => 1, 'cross_domain_form' => 1],
    ['url' => 'https://nequi-recarga-segura.top/validar', 'title' => 'Clon Nequi Clave Dinámica', 'has_password_input' => 1, 'has_payment_input' => 1, 'cross_domain_form' => 1],
    ['url' => 'https://dian-coactivo-colombia.xyz/embargo', 'title' => 'Estafa DIAN Mandamiento', 'has_password_input' => 0, 'has_payment_input' => 1, 'cross_domain_form' => 0],
    ['url' => 'https://banc0lombia-sucursal.top/login', 'title' => 'Clon Bancolombia Sucursal', 'has_password_input' => 1, 'has_payment_input' => 0, 'cross_domain_form' => 1],
    ['url' => 'https://pse-bancolombia-verificacion.live/', 'title' => 'Pasarela Falsa PSE', 'has_password_input' => 1, 'has_payment_input' => 1, 'cross_domain_form' => 1],
    ['url' => 'https://temu-credito-gratis.xyz/reembolso', 'title' => 'Estafa Reembolso Temu', 'has_password_input' => 0, 'has_payment_input' => 1, 'cross_domain_form' => 1],
    ['url' => 'https://nu-tarjeta-bloqueada.xyz/pin', 'title' => 'Estafa Tarjeta Nu', 'has_password_input' => 1, 'has_payment_input' => 1, 'cross_domain_form' => 1],
    ['url' => 'https://servientrega-aduana-pago.top/', 'title' => 'Estafa Envío Servientrega', 'has_password_input' => 0, 'has_payment_input' => 1, 'cross_domain_form' => 1],
    ['url' => 'https://netflix-pago-rechazado.click/card', 'title' => 'Clon Netflix Tarjeta', 'has_password_input' => 1, 'has_payment_input' => 1, 'cross_domain_form' => 1],
    ['url' => 'https://openai-chatgpt-free.click/', 'title' => 'Estafa ChatGPT Gratis', 'has_password_input' => 1, 'has_payment_input' => 1, 'cross_domain_form' => 1],
];

$safeCount = 0;
$blockedCount = 0;
foreach ($sitesToStudy as $s) {
    $res = runSingleSiteAudit($s);
    if (!empty($res['blocked'])) $blockedCount++;
    else $safeCount++;
}
echo "Studied " . count($sitesToStudy) . " sites -> Safe: $safeCount, Blocked: $blockedCount\n";
