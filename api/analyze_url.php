<?php
/**
 * VERITAS WEB - SANDBOX DE ENLACES PRE-CLIC (URL TRACE ENGINE)
 * Integrado con los 4 pilares periciales:
 * - UrlUnmasker (Trazabilidad HTTP, redirecciones y detección de acortadores)
 * - HomoglyphDetector (Punycode, Typosquatting y suplantación de marcas)
 * - DnsAuthenticator (Validación DNS y reputación de dominio)
 * - HeuristicEngine (GeoIP real, SSL y verificación institucional)
 */

header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/HeuristicEngine.php';
require_once __DIR__ . '/../ml_engine/HomoglyphDetector.php';
require_once __DIR__ . '/../ml_engine/UrlUnmasker.php';
require_once __DIR__ . '/../ml_engine/DnsAuthenticator.php';

use VeritasWeb\Security\PhishingDetection\HomoglyphDetector;
use VeritasWeb\Security\PhishingDetection\UrlUnmasker;
use VeritasWeb\Security\PhishingDetection\DnsAuthenticator;

$rawInput = file_get_contents('php://input');
$input = !empty($rawInput) ? json_decode($rawInput, true) : null;
if (!is_array($input)) {
    $input = !empty($_POST) ? $_POST : $_GET;
}
$rawUrl = trim($input['url'] ?? '');

if (empty($rawUrl)) {
    echo json_encode(['success' => false, 'error' => 'Por favor introduce una dirección URL o enlace para auditar.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!preg_match('#^https?://#i', $rawUrl)) {
    $rawUrl = 'https://' . $rawUrl;
}

$parsed = parse_url($rawUrl);
$host = strtolower($parsed['host'] ?? '');
if (empty($host)) {
    echo json_encode(['success' => false, 'error' => 'Formato de URL no válido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

// 1. Ejecutar Pilar 2: UrlUnmasker (Desenmascarar saltos, redirecciones y acortadores reales)
$unmask = UrlUnmasker::unmaskUrl($rawUrl, 5, 3);
$finalUrl = $unmask['final_url'] ?? $rawUrl;
$finalDomain = strtolower($unmask['final_domain'] ?? $host);

// 2. Ejecutar Pilar 1: HomoglyphDetector sobre el dominio de aterrizaje
$homoglyph = HomoglyphDetector::analyzeDomain($finalDomain);

// 3. Ejecutar Pilar 4: DnsAuthenticator sobre el dominio
$dnsAuth = DnsAuthenticator::authenticateDomain($finalDomain);

// 4. Verificación de listas en Base de Datos (Marcas Blancas / Listas Negras)
$pdo = null;
try {
    $pdo = Database::getConnection();
} catch (Exception $e) {}

require_once __DIR__ . '/../ml_engine/ThreatIntelligenceService.php';
require_once __DIR__ . '/../ml_engine/PaymentGatewayGuard.php';

$isWhitelisted = \VeritasWeb\Security\PhishingDetection\ThreatIntelligenceService::isTrustedDomain($finalDomain, $pdo)
    || \VeritasWeb\Security\PhishingDetection\ThreatIntelligenceService::isTrustedDomain($host, $pdo);
$matchedBrand = '';
$intelData = \VeritasWeb\Security\PhishingDetection\ThreatIntelligenceService::load($pdo);
$bareFinal = preg_replace('#^www\.#i', '', $finalDomain);
foreach ($intelData['brands_map'] ?? [] as $bDom => $bName) {
    if ($bareFinal === $bDom || str_ends_with($bareFinal, '.' . $bDom)) {
        $matchedBrand = $bName;
        break;
    }
}

$malCheck = \VeritasWeb\Security\PhishingDetection\ThreatIntelligenceService::checkBlacklist($finalDomain, $rawUrl, $pdo);
$isBlacklisted = ($malCheck !== null);
$paymentAudit = \VeritasWeb\Security\PhishingDetection\PaymentGatewayGuard::inspectPaymentOrUrl($finalUrl, null);

// 5. Resolución DNS Real
$ip = @gethostbyname($finalDomain);
$dnsResolved = ($ip !== $finalDomain && filter_var($ip, FILTER_VALIDATE_IP));

$pais = 'No disponible';
$hosting = 'Servidor no registrado';
$geoData = null;

if ($dnsResolved) {
    $geoData = HeuristicEngine::fetchGeoIP($ip);
    if (!empty($geoData['pais']) && $geoData['pais'] !== 'Desconocido') {
        $pais = $geoData['pais'];
    } else {
        $pais = 'Identificado en red IP pública';
    }
    if (!empty($geoData['hosting']) && $geoData['hosting'] !== 'Desconocido') {
        $hosting = $geoData['hosting'];
    } else {
        $hosting = 'Proveedor de red ' . $ip;
    }
} else {
    $ip = 'No resuelta (Sin registros A en DNS público)';
    $pais = 'No disponible / Dominio inactivo';
    $hosting = 'Sin servidor web detectado';
}

// 6. Verificación de SSL
$sslStatus = 'Sin cifrado TLS/SSL (HTTP)';
if (str_starts_with($finalUrl, 'https://')) {
    $sslStatus = 'Conexión HTTPS cifrada con TLS';
}

// 7. Cálculo ponderado de puntuación de riesgo (0 - 100)
$score = 0;
$riskFactors = [];

// Hallazgos de UrlUnmasker
if (!empty($unmask['is_shortener'])) {
    $score += 30;
    $riskFactors[] = 'Enlace ofuscado mediante servicio acortador (' . htmlspecialchars($host) . ') para encubrir el destino real.';
}
if (!empty($unmask['ssrf_detected'])) {
    $score += 100;
    $riskFactors[] = 'Ataque SSRF bloqueado: Intento de acceso a infraestructura interna o reservada.';
}
if (!empty($unmask['anomalies'])) {
    foreach ($unmask['anomalies'] as $anom) {
        if (!in_array($anom, $riskFactors)) {
            $riskFactors[] = $anom;
        }
    }
}

// Hallazgos de HomoglyphDetector
if (!empty($homoglyph['is_homoglyph'])) {
    $score += 55;
    $riskFactors[] = 'Detección pericial de homóglifo o caracteres IDN sustitutos (Punycode: ' . ($homoglyph['punycode'] ?? 'N/A') . ').';
}
if (!empty($homoglyph['is_typosquatting'])) {
    $score += 50;
    $riskFactors[] = 'Suplantación por Typosquatting dirigida a la marca: ' . ($homoglyph['target_brand'] ?? 'Entidad Corporativa');
}
if (!empty($homoglyph['is_hostile_compound'])) {
    $score += 40;
    $riskFactors[] = 'Estructura de dominio compuesta con palabras clave de ingeniería social y fraude.';
}

// Hallazgos de DnsAuthenticator
if (!empty($dnsAuth['is_disposable'])) {
    $score += 45;
    $riskFactors[] = 'Dominio catalogado como servicio temporal o desechable.';
}
if ($dnsAuth['status'] === 'FAIL') {
    $score += 25;
    $riskFactors[] = 'Fallo de autenticación DNS pericial: Registros MX o SPF inexistentes o no autorizados.';
}

// Verificación de Lista Negra / Escudo de Pasarelas / Lista Blanca
if ($isBlacklisted) {
    $score = 100;
    $riskFactors[] = 'El dominio se encuentra expresamente catalogado en la Lista Negra del SOC.';
}

if (!empty($paymentAudit['blocked'])) {
    $score = max($score, (int)$paymentAudit['risk_score']);
    foreach ($paymentAudit['reasons'] as $pr) {
        if (!in_array($pr, $riskFactors, true)) {
            $riskFactors[] = $pr;
        }
    }
}

if ($isWhitelisted && empty($paymentAudit['blocked'])) {
    $score = 0;
    $riskFactors = ['Dominio oficial verificado y certificado en la Lista Blanca corporativa (' . $matchedBrand . ').'];
}

if (!$dnsResolved && !$isWhitelisted) {
    $score = max($score, 75);
    $riskFactors[] = 'Fallo de resolución DNS: El dominio no responde a peticiones públicas o fue dado de baja.';
}

$score = min(100, max(0, $score));
$estado = ($score >= 60) ? 'critico' : (($score >= 25) ? 'sospechoso' : 'seguro');

// 8. Construcción de saltos reales de auditoría (Hops)
$hops = [];
if (!empty($unmask['redirect_chain'])) {
    foreach ($unmask['redirect_chain'] as $rc) {
        $hops[] = [
            'step'   => $rc['hop'],
            'type'   => 'REDIRECT_STEP',
            'url'    => $rc['from_url'],
            'desc'   => 'Redirección HTTP ' . $rc['status_code'] . ' hacia ' . $rc['to_url']
        ];
    }
}

$hops[] = [
    'step'    => count($hops) + 1,
    'type'    => 'TARGET_SERVER',
    'url'     => $finalUrl,
    'host'    => $finalDomain,
    'ip'      => $ip,
    'pais'    => $pais,
    'hosting' => $hosting,
    'estado'  => $estado,
    'score'   => $score
];

// Dictamen pericial
$dictamen = '';
if ($score >= 60) {
    $dictamen = '[AMENAZA CONFIRMADA]: Enlace malicioso con técnicas de engaño o infraestructura hostil.';
} elseif ($score >= 25) {
    $dictamen = '[RIESGO MODERADO]: Dominio con parámetros anómalos o falta de validación corporativa.';
} else {
    $dictamen = '[ENLACE VERIFICADO]: Dominio legítimo y seguro.';
}

echo json_encode([
    'success'         => true,
    'radicado'        => 'VW-URL-' . date('Ymd') . '-' . rand(100, 999),
    'url_analizada'   => $rawUrl,
    'host'            => $finalDomain,
    'ip_resuelto'     => $ip,
    'pais'            => $pais,
    'hosting'         => $hosting,
    'ssl_status'      => $sslStatus,
    'score'           => $score,
    'estado'          => $estado,
    'es_lista_blanca' => $isWhitelisted,
    'es_lista_negra'  => $isBlacklisted,
    'saltos'          => $hops,
    'factores_riesgo' => $riskFactors,
    'dictamen'        => $dictamen
], JSON_UNESCAPED_UNICODE);
exit;
