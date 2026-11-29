<?php
/**
 * VERITAS WEB - SUITE INTEGRAL DE PRUEBAS AUTOMATIZADAS
 * Verificación pericial de los 4 Pilares + Motor ML + Endpoints API
 */

require_once __DIR__ . '/../ml_engine/HomoglyphDetector.php';
require_once __DIR__ . '/../ml_engine/UrlUnmasker.php';
require_once __DIR__ . '/../ml_engine/HeaderAnomalyDetector.php';
require_once __DIR__ . '/../ml_engine/DnsAuthenticator.php';

use VeritasWeb\Security\PhishingDetection\HomoglyphDetector;
use VeritasWeb\Security\PhishingDetection\UrlUnmasker;
use VeritasWeb\Security\PhishingDetection\HeaderAnomalyDetector;
use VeritasWeb\Security\PhishingDetection\DnsAuthenticator;

$totalTests = 0;
$passedTests = 0;
$failedTests = 0;

function assertTest(string $suite, string $name, bool $condition, string $details = '') {
    global $totalTests, $passedTests, $failedTests;
    $totalTests++;
    if ($condition) {
        $passedTests++;
        echo " [PASS] [{$suite}] {$name}\n";
    } else {
        $failedTests++;
        echo " [FAIL] [{$suite}] {$name} -> {$details}\n";
    }
}

echo "=======================================================================\n";
echo " VERITAS WEB - SUITE DE AUDITORÍA Y TESTEO AUTOMATIZADO\n";
echo "=======================================================================\n\n";

// -----------------------------------------------------------------------------
// PILAR 1: HomoglyphDetector
// -----------------------------------------------------------------------------
echo "--- PILAR 1: HomoglyphDetector (Anti-Homóglifos, Typosquatting y Punycode) ---\n";

// Test 1.1: Cyrillic IDN homoglyph (Cyrillic 'о' U+043E in bancоlombia.com)
$cyrillicDomain = "banc\xd0\xbe" . "lombia.com";
$r1_1 = HomoglyphDetector::analyzeDomain($cyrillicDomain);
assertTest('PILAR 1', 'Detección de homóglifo cirílico IDN (U+043E)', 
    $r1_1['is_spoofing'] === true && $r1_1['technique'] === 'HOMOGLYPH_CYRILLIC', 
    'Técnica detectada: ' . ($r1_1['technique'] ?? 'N/A')
);

// Test 1.2: Typosquatting Levenshtein (banc0lombia.com)
$r1_2 = HomoglyphDetector::analyzeDomain('banc0lombia.com');
assertTest('PILAR 1', 'Detección de Typosquatting Levenshtein (banc0lombia)', 
    $r1_2['is_spoofing'] === true && $r1_2['spoofed_brand'] === 'Bancolombia' && $r1_2['technique'] === 'TYPOSQUATTING_LEVENSHTEIN'
);

// Test 1.3: Subdomain brand spoofing (mercadolibre-bono-descuentos.xyz)
$r1_3 = HomoglyphDetector::analyzeDomain('mercadolibre-bono-descuentos.xyz');
assertTest('PILAR 1', 'Detección de slug compuesto hostil con marca oficial', 
    $r1_3['is_spoofing'] === true && $r1_3['spoofed_brand'] === 'Mercado Libre'
);

// Test 1.4: Dominio oficial legítimo (bancolombia.com)
$r1_4 = HomoglyphDetector::analyzeDomain('bancolombia.com');
assertTest('PILAR 1', 'Validación de dominio oficial legítimo (Cero falsos positivos)', 
    $r1_4['is_spoofing'] === false && $r1_4['risk_score'] === 0 && $r1_4['technique'] === 'CLEAN'
);

echo "\n";

// -----------------------------------------------------------------------------
// PILAR 2: UrlUnmasker
// -----------------------------------------------------------------------------
echo "--- PILAR 2: UrlUnmasker (Trazabilidad HTTP, Acortadores y Bloqueo SSRF) ---\n";

// Test 2.1: Detección de acortador
$r2_1 = UrlUnmasker::unmaskUrl('https://bit.ly/alerta-bancaria');
assertTest('PILAR 2', 'Identificación de acortador público de enlaces (bit.ly)', 
    $r2_1['is_shortener'] === true && $r2_1['risk_score'] >= 25
);

// Test 2.2: Bloqueo de SSRF en loopback
$r2_2 = UrlUnmasker::unmaskUrl('http://127.0.0.1:8080/admin');
assertTest('PILAR 2', 'Neutralización de ataque SSRF a loopback local (127.0.0.1)', 
    $r2_2['ssrf_detected'] === true && $r2_2['risk_score'] === 100
);

// Test 2.3: Bloqueo de SSRF a metadatos de Cloud (169.254.169.254)
$r2_3 = UrlUnmasker::unmaskUrl('http://169.254.169.254/latest/meta-data/');
assertTest('PILAR 2', 'Neutralización de ataque SSRF a metadatos AWS/Cloud (169.254.169.254)', 
    $r2_3['ssrf_detected'] === true && $r2_3['risk_score'] === 100
);

// Test 2.4: Integración con HomoglyphDetector sobre destino
$r2_4 = UrlUnmasker::unmaskUrl('https://banc0lombia-seguridad.xyz/login');
assertTest('PILAR 2', 'Detección combinada de URL con marca suplantada', 
    $r2_4['risk_score'] >= 50
);

echo "\n";

// -----------------------------------------------------------------------------
// PILAR 3: HeaderAnomalyDetector
// -----------------------------------------------------------------------------
echo "--- PILAR 3: HeaderAnomalyDetector (Forense de Cabeceras RFC 5322) ---\n";

// Test 3.1: Return-Path vs From Mismatch
$headers3_1 = [
    'from'        => 'seguridad@bancolombia.com',
    'return-path' => 'bounce@servidor-ruso-hostil.xyz',
    'subject'     => 'Notificación de bloqueo de cuenta'
];
$r3_1 = HeaderAnomalyDetector::analyzeHeaders($headers3_1);
assertTest('PILAR 3', 'Detección de discrepancia de sobre SMTP (Return-Path vs From)', 
    $r3_1['is_spoofed'] === true && $r3_1['spoofing_type'] === 'RETURN_PATH_MISMATCH'
);

// Test 3.2: Reply-To Hijacking
$headers3_2 = [
    'from'     => 'soporte@dian.gov.co',
    'reply-to' => 'recolector-datos@phishing-server.top',
    'subject'  => 'Mandamiento de pago DIAN'
];
$r3_2 = HeaderAnomalyDetector::analyzeHeaders($headers3_2);
assertTest('PILAR 3', 'Detección de secuestro de respuestas (Reply-To Hijacking)', 
    $r3_2['is_spoofed'] === true && $r3_2['spoofing_type'] === 'REPLY_TO_HIJACK'
);

// Test 3.3: Display Name Deception (BEC)
$headers3_3 = [
    'from'    => '"Bancolombia Alertas" <notificaciones@mail-server99.xyz>',
    'subject' => 'Actualice su clave dinámica de inmediato'
];
$r3_3 = HeaderAnomalyDetector::analyzeHeaders($headers3_3);
assertTest('PILAR 3', 'Detección de suplantación visual de nombre corporativo (BEC)', 
    $r3_3['is_spoofed'] === true && $r3_3['spoofing_type'] === 'DISPLAY_NAME_DECEPTION'
);

// Test 3.4: Cabecera legítima congruente
$headers3_4 = [
    'from'        => '"Bancolombia" <notificaciones@bancolombia.com>',
    'return-path' => 'bounce@bancolombia.com',
    'reply-to'    => 'contacto@bancolombia.com',
    'message-id'  => '<abc123xyz@bancolombia.com>',
    'subject'     => 'Comprobante de transferencia bancaria'
];
$r3_4 = HeaderAnomalyDetector::analyzeHeaders($headers3_4);
assertTest('PILAR 3', 'Aprobación de cabecera legítima oficial (0 anomalías)', 
    $r3_4['is_spoofed'] === false && $r3_4['risk_score'] === 0 && $r3_4['spoofing_type'] === 'NONE'
);

echo "\n";

// -----------------------------------------------------------------------------
// PILAR 4: DnsAuthenticator
// -----------------------------------------------------------------------------
echo "--- PILAR 4: DnsAuthenticator (Autenticación Criptográfica DNS & Reputación) ---\n";

// Test 4.1: Correo desechable
$r4_1 = DnsAuthenticator::authenticateDomain('tempmail.com');
assertTest('PILAR 4', 'Detección de proveedor de correo temporal/desechable', 
    $r4_1['is_disposable'] === true && $r4_1['status'] === 'FAIL'
);

// Test 4.2: Dominio sin registros MX (servidor inexistente)
$r4_2 = DnsAuthenticator::authenticateDomain('dominio-ficticio-inexistente-1234.org');
assertTest('PILAR 4', 'Detección de dominio sin infraestructura MX activa', 
    $r4_2['has_mx'] === false && $r4_2['status'] === 'FAIL'
);

// Test 4.3: Dominio oficial con MX legítimo
$r4_3 = DnsAuthenticator::authenticateDomain('google.com');
assertTest('PILAR 4', 'Validación de registros MX oficiales en infraestructura corporativa', 
    $r4_3['has_mx'] === true && $r4_3['status'] === 'PASS'
);

echo "\n";

// -----------------------------------------------------------------------------
// MOTOR ML: predict_api.py (Scikit-Learn TF-IDF + Naive Bayes)
// -----------------------------------------------------------------------------
echo "--- MOTOR ML: Inferencia Local Scikit-Learn (224 Vectores) ---\n";

$pyScript = __DIR__ . '/../ml_engine/predict_api.py';

function runMlPredict(string $text): array {
    global $pyScript;
    $cmd = sprintf('python %s --predict %s 2>&1', escapeshellarg($pyScript), escapeshellarg($text));
    $out = shell_exec($cmd);
    return json_decode($out, true) ?? [];
}

// Test 5.1: Quishing con código QR
$text5_1 = 'URGENTE: Escanee el código QR adjunto con su cámara para verificar su identidad y evitar el bloqueo de su cuenta bancaria.';
$r5_1 = runMlPredict($text5_1);
assertTest('MOTOR ML', 'Clasificación de vector Quishing QR como Phishing', 
    ($r5_1['prediction'] ?? '') === 'phishing'
);

// Test 5.2: Phishing Cripto MetaMask
$text5_2 = 'MetaMask Security Alert: Your wallet will be suspended. Verify your 12-word secret recovery phrase to restore access.';
$r5_2 = runMlPredict($text5_2);
assertTest('MOTOR ML', 'Clasificación de vector Criptomonedas como Phishing', 
    ($r5_2['prediction'] ?? '') === 'phishing'
);

// Test 5.3: Recibo legítimo PSE ACH Colombia (Mitigación Falsos Positivos)
$text5_3 = 'PSE ACH Colombia: Confirmación de pago aprobada. Código CUS 98124567 por valor de $120.000 COP a Empresa de Energía. Transacción exitosa.';
$r5_3 = runMlPredict($text5_3);
assertTest('MOTOR ML', 'Recibo legítimo PSE clasificado como Legítimo (0 falsos positivos)', 
    ($r5_3['prediction'] ?? '') === 'legitimo'
);

// Test 5.4: Notificación oficial DIAN (Mitigación Falsos Positivos)
$text5_4 = 'Dirección de Impuestos y Aduanas Nacionales DIAN informa que su recibo oficial de pago RIT formulario 490 ha sido expedido en el sistema Muisca.';
$r5_4 = runMlPredict($text5_4);
assertTest('MOTOR ML', 'Comunicado oficial DIAN clasificado como Legítimo (0 falsos positivos)', 
    ($r5_4['prediction'] ?? '') === 'legitimo'
);

echo "\n";

// -----------------------------------------------------------------------------
// ENDPOINT REST: api/analyze_url.php (Invocado en subproceso limpio)
// -----------------------------------------------------------------------------
echo "--- INTEGRACIÓN ENDPOINT: api/analyze_url.php ---\n";

function callUrlApiSubprocess(string $url): array {
    $script = __DIR__ . '/../api/analyze_url.php';
    $cmd = sprintf('"C:\xampp\php\php.exe" -r "$_POST = [\'url\' => \'%s\']; require \'%s\';" 2>&1', addslashes($url), addslashes($script));
    $out = shell_exec($cmd);
    
    // Extraer JSON si hay salida previa
    $jsonPos = strpos($out, '{"success"');
    if ($jsonPos !== false) {
        $out = substr($out, $jsonPos);
    }
    return json_decode($out, true) ?? [];
}

// Test 6.1: Enlace malicioso con suplantación de Bancolombia
$r6_1 = callUrlApiSubprocess('https://banc0lombia-seguridad.xyz/login');
assertTest('ENDPOINT URL', 'Evaluación de enlace hostil: Dictamen Crítico y Detección de Suplantación', 
    ($r6_1['estado'] ?? '') === 'critico' && 
    ($r6_1['score'] ?? 0) >= 60 && 
    str_contains(json_encode($r6_1['factores_riesgo']), 'Bancolombia')
);

// Test 6.2: Enlace legítimo oficial de Bancolombia
$r6_2 = callUrlApiSubprocess('https://www.bancolombia.com');
assertTest('ENDPOINT URL', 'Evaluación de enlace oficial: Certificación en Lista Blanca (Score 0)', 
    ($r6_2['estado'] ?? '') === 'seguro' && 
    ($r6_2['es_lista_blanca'] ?? false) === true && 
    ($r6_2['score'] ?? 100) === 0
);

// Test 6.3: Integridad de datos - Sin IPs ni servidores inventados
assertTest('ENDPOINT URL', 'Verificación de telemetría limpia: IP auténtica o sin resolver en DNS', 
    !str_contains($r6_1['ip_resuelto'] ?? '', '185.220.101') && 
    !str_contains($r6_1['hosting'] ?? '', 'Bulletproof')
);

echo "\n=======================================================================\n";
echo " RESUMEN FINAL: {$passedTests} de {$totalTests} pruebas superadas (" . round(($passedTests / max(1, $totalTests)) * 100, 1) . "% éxito)\n";
if ($failedTests === 0) {
    echo " RESULTADO: TODOS LOS SISTEMAS OPERAN CONFORME A LOS ESTÁNDARES PERICIALES.\n";
} else {
    echo " RESULTADO: SE DETECTARON {$failedTests} FALLOS QUE REQUIEREN ATENCIÓN.\n";
}
echo "=======================================================================\n";
