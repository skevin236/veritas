<?php

require_once __DIR__ . '/../ml_engine/ThreatIntelligenceService.php';
require_once __DIR__ . '/../ml_engine/HeaderAnomalyDetector.php';
require_once __DIR__ . '/../ml_engine/DnsAuthenticator.php';
require_once __DIR__ . '/../ml_engine/HomoglyphDetector.php';

use VeritasWeb\Security\PhishingDetection\ThreatIntelligenceService;
use VeritasWeb\Security\PhishingDetection\HeaderAnomalyDetector;
use VeritasWeb\Security\PhishingDetection\DnsAuthenticator;
use VeritasWeb\Security\PhishingDetection\HomoglyphDetector;

$passed = 0;
$failed = 0;

function assertTest(string $name, bool $cond, string $detail = ''): void {
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "[PASS] $name\n";
    } else {
        $failed++;
        echo "[FAIL] $name" . ($detail ? " -> $detail" : "") . "\n";
    }
}

echo "=== 1. THREAT INTELLIGENCE SERVICE ===\n";
$intel = ThreatIntelligenceService::load();
assertTest("Trusted domain openai.com", ThreatIntelligenceService::isTrustedDomain("openai.com"));
assertTest("Trusted subdomain tm.openai.com", ThreatIntelligenceService::isTrustedDomain("tm.openai.com"));
assertTest("Trusted subdomain jobalert.indeed.com", ThreatIntelligenceService::isTrustedDomain("jobalert.indeed.com"));
assertTest("Trusted platzi.com", ThreatIntelligenceService::isTrustedDomain("platzi.com"));
assertTest("Trusted buscalibre.com.co", ThreatIntelligenceService::isTrustedDomain("buscalibre.com.co"));
assertTest("Trusted dian.gov.co", ThreatIntelligenceService::isTrustedDomain("dian.gov.co"));
assertTest("Untrusted dian-coactivo-colombia.xyz", !ThreatIntelligenceService::isTrustedDomain("dian-coactivo-colombia.xyz"));
assertTest("Authorized ESP sendgrid.net", ThreatIntelligenceService::isAuthorizedEsp("bounces.sendgrid.net"));
assertTest("Authorized ESP amazonses.com", ThreatIntelligenceService::isAuthorizedEsp("us-east-1.amazonses.com"));
assertTest("Disposable mailinator.com", ThreatIntelligenceService::isDisposableDomain("mailinator.com"));
assertTest("Disposable yopmail.com", ThreatIntelligenceService::isDisposableDomain("yopmail.com"));
assertTest("Risky TLD .xyz", ThreatIntelligenceService::isHighRiskTld("dian-coactivo-colombia.xyz"));

echo "\n=== 2. HEADER ANOMALY DETECTOR (ESP & SPOOFING) ===\n";
$hdrOpenAiEsp = HeaderAnomalyDetector::analyzeHeaders([
    'From'        => 'OpenAI <billing@openai.com>',
    'Return-Path' => 'bounces+12345@sendgrid.net',
    'Message-ID'  => '<abc123@openai.com>'
]);
assertTest("OpenAI via SendGrid NOT spoofed", !$hdrOpenAiEsp['is_spoofed'], json_encode($hdrOpenAiEsp));

$hdrPlatziSes = HeaderAnomalyDetector::analyzeHeaders([
    'From'        => 'Platzi <cursos@platzi.com>',
    'Return-Path' => '0100018a@us-east-1.amazonses.com',
    'Message-ID'  => '<xyz@platzi.com>'
]);
assertTest("Platzi via Amazon SES NOT spoofed", !$hdrPlatziSes['is_spoofed'], json_encode($hdrPlatziSes));

$hdrEvilRp = HeaderAnomalyDetector::analyzeHeaders([
    'From'        => 'Soporte Bancolombia <soporte@bancolombia.com.co>',
    'Return-Path' => 'bounce@evil-phishing.xyz',
    'Message-ID'  => '<fake@evil-phishing.xyz>'
]);
assertTest("Evil Return-Path IS spoofed", $hdrEvilRp['is_spoofed']);

$hdrReplyHijack = HeaderAnomalyDetector::analyzeHeaders([
    'From'        => 'DIAN <comunicaciones@dian.gov.co>',
    'Return-Path' => 'comunicaciones@dian.gov.co',
    'Reply-To'    => 'cobros@estafa-dian.top',
    'Message-ID'  => '<123@dian.gov.co>'
]);
assertTest("Reply-To Hijack IS spoofed", $hdrReplyHijack['is_spoofed']);

$hdrBec = HeaderAnomalyDetector::analyzeHeaders([
    'From'        => 'Bancolombia Seguridad <alerta@gmail-seguridad.xyz>',
    'Return-Path' => 'alerta@gmail-seguridad.xyz',
    'Message-ID'  => '<123@gmail-seguridad.xyz>'
]);
assertTest("BEC Display Name Deception IS spoofed", $hdrBec['is_spoofed']);

echo "\n=== 3. DNS AUTHENTICATOR (SUBDOMAINS & DISPOSABLE) ===\n";
$dnsOpenAi = DnsAuthenticator::authenticateDomain("tm.openai.com");
assertTest("DNS subdomain tm.openai.com PASS", $dnsOpenAi['status'] === 'PASS', json_encode($dnsOpenAi));

$dnsIndeed = DnsAuthenticator::authenticateDomain("jobalert.indeed.com");
assertTest("DNS subdomain jobalert.indeed.com PASS", $dnsIndeed['status'] === 'PASS', json_encode($dnsIndeed));

$dnsDisp = DnsAuthenticator::authenticateDomain("mailinator.com");
assertTest("DNS disposable mailinator.com FAIL", $dnsDisp['status'] === 'FAIL' && $dnsDisp['is_disposable']);

echo "\n=== 4. HOMOGLYPH DETECTOR ===\n";
$hgLegit = HomoglyphDetector::analyzeDomain("tm.openai.com");
assertTest("Homoglyph tm.openai.com CLEAN", !$hgLegit['is_spoofing']);

$hgDian = HomoglyphDetector::analyzeDomain("dian-coactivo-colombia.xyz");
assertTest("Homoglyph dian-coactivo-colombia.xyz FLAGGED", $hgDian['is_spoofing'], json_encode($hgDian));

$hgBanco = HomoglyphDetector::analyzeDomain("banc0lombia.xyz");
assertTest("Homoglyph banc0lombia.xyz FLAGGED", $hgBanco['is_spoofing'], json_encode($hgBanco));

echo "\n=== 5. PYTHON SCIKIT-LEARN ENSEMBLE BATCH ===\n";
$pythonBin = 'C:\\Users\\Admin\\AppData\\Local\\Programs\\Python\\Python310\\python.exe';
$batch = [
    ['id' => 'legit_openai', 'text' => 'billing@openai.com Your OpenAI invoice is now available for ChatGPT Plus https://platform.openai.com/account/billing'],
    ['id' => 'legit_indeed', 'text' => 'donotreply@jobalert.indeed.com Nuevas alertas de empleo Desarrollador Web https://co.indeed.com'],
    ['id' => 'legit_platzi', 'text' => 'cursos@platzi.com Nueva ruta de aprendizaje en Ciberseguridad https://platzi.com/cursos'],
    ['id' => 'legit_buscalibre', 'text' => 'info@buscalibre.com CyberBooks precios especiales en libros https://www.buscalibre.com.co'],
    ['id' => 'legit_dian', 'text' => 'comunicaciones@dian.gov.co Expedición de Copia de RUT Digital https://muisca.dian.gov.co/WebRut'],
    ['id' => 'phish_dian', 'text' => 'notificaciones-embargos@dian-coactivo-colombia.xyz Mandamiento de embargo preventivo https://dian-coactivo-colombia.xyz/descargar-orden'],
    ['id' => 'phish_banco', 'text' => 'soporte@banc0lombia-alerta.top Su cuenta sera bloqueada urgente ingrese clave https://banc0lombia-alerta.top/login'],
    ['id' => 'phish_nequi', 'text' => 'seguridad@nequi-verificacion.live Tu cuenta Nequi ha sido suspendida verifica tu clave ya'],
];
$tmp = sys_get_temp_dir() . '/test_ml_batch.json';
file_put_contents($tmp, json_encode($batch));
$mlOut = shell_exec(escapeshellarg($pythonBin) . ' ' . escapeshellarg(__DIR__ . '/../ml_engine/predict_api.py') . ' --batch-file ' . escapeshellarg($tmp));
@unlink($tmp);
$mlRes = json_decode($mlOut, true);
assertTest("ML batch execution success", !empty($mlRes['success']), $mlOut ?? '');
if (!empty($mlRes['batch'])) {
    foreach ($batch as $b) {
        $id = $b['id'];
        $expected = str_starts_with($id, 'legit_') ? 'legitimo' : 'phishing';
        $actual = $mlRes['batch'][$id]['prediction'] ?? 'unknown';
        assertTest("ML $id == $expected", $actual === $expected, "got $actual (" . ($mlRes['batch'][$id]['confidence'] ?? 0) . "%)");
    }
}

echo "\n=== SUMMARY: PASSED=$passed, FAILED=$failed ===\n";
exit($failed > 0 ? 1 : 0);
