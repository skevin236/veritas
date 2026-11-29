<?php
/**
 * API REST: Auditoría en Vivo de Navegación, Estudio DOM y Auto-Aprendizaje (Extensión -> Dashboard)
 * - GET ?action=dashboard_feed : Retorna actividad en vivo del usuario y estadísticas para el Dashboard e Informe.
 * - POST : Recibe telemetría DOM en tiempo real de cualquier página visitada, analiza sospechas,
 *          registra en MySQL (analisis_sitios / alertas_seguridad) y retroalimenta el aprendizaje.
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
require_once __DIR__ . '/../ml_engine/ThreatIntelligenceService.php';
require_once __DIR__ . '/../ml_engine/PaymentGatewayGuard.php';
require_once __DIR__ . '/../ml_engine/HomoglyphDetector.php';
require_once __DIR__ . '/../ml_engine/ForensicEngine.php';

use VeritasWeb\Security\PhishingDetection\ThreatIntelligenceService;
use VeritasWeb\Security\PhishingDetection\PaymentGatewayGuard;
use VeritasWeb\Security\PhishingDetection\HomoglyphDetector;
use VeritasWeb\Security\PhishingDetection\ForensicEngine;

$pdo = null;
try {
    $pdo = Database::getConnection();
} catch (\Throwable $e) {}

$action = $_GET['action'] ?? ($_POST['action'] ?? '');

$liveLogFile = __DIR__ . '/../config/live_activity_log.json';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'clear_live_log') {
    @file_put_contents($liveLogFile, '[]');
    echo json_encode(['success' => true, 'cleared' => true]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'dashboard_feed') {
    $events = [];
    $stats = ['total_studied' => 0, 'blocked' => 0, 'suspicious' => 0, 'safe' => 0, 'auto_learned' => 0];

    // Leer exclusivamente eventos reales registrados en vivo por la extensión en el navegador del usuario
    if (file_exists($liveLogFile)) {
        $jsonEvents = json_decode((string)file_get_contents($liveLogFile), true);
        if (is_array($jsonEvents)) {
            foreach ($jsonEvents as $je) {
                if (empty($je['dominio']) || $je['dominio'] === 'localhost') continue;
                $events[] = $je;
            }
        }
    }

    // Ordenar descendente por fecha y calcular estadísticas reales
    usort($events, fn($a, $b) => strcmp((string)($b['fecha'] ?? ''), (string)($a['fecha'] ?? '')));
    $events = array_slice($events, 0, 35);
    foreach ($events as $ev) {
        $stats['total_studied']++;
        if (($ev['estado'] ?? '') === 'critico') $stats['blocked']++;
        elseif (($ev['estado'] ?? '') === 'sospechoso') $stats['suspicious']++;
        else $stats['safe']++;
        if (!empty($ev['auto_learned'])) $stats['auto_learned']++;
    }

    echo json_encode([
        'success' => true,
        'stats'   => $stats,
        'events'  => $events
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// POST: Estudio en vivo de página abierta en el navegador
$rawInput = file_get_contents('php://input');
$input = !empty($rawInput) ? json_decode($rawInput, true) : null;
if (!is_array($input)) {
    $input = $_POST;
}

$url   = trim($input['url'] ?? '');
$title = trim($input['title'] ?? '');
if (empty($url) || !preg_match('#^https?://#i', $url)) {
    echo json_encode(['success' => false, 'error' => 'URL inválida']);
    exit;
}

$parsed = parse_url($url);
$host   = strtolower(preg_replace('/^www\./i', '', $parsed['host'] ?? ''));
if (empty($host) || $host === 'localhost' || $host === '127.0.0.1') {
    echo json_encode(['success' => true, 'ignored' => true]);
    exit;
}

$hasPasswordInput = !empty($input['has_password_input']);
$hasPaymentInput  = !empty($input['has_payment_input']);
$crossDomainForm  = !empty($input['cross_domain_form']);
$hiddenIframes    = (int)($input['hidden_iframes'] ?? 0);
$bodySnippet      = trim($input['body_snippet'] ?? '');
$screenshotData   = trim($input['screenshot_data'] ?? '');
if (!preg_match('#^data:image/(jpeg|jpg|png|webp);base64,[A-Za-z0-9+/=]+$#', $screenshotData) || strlen($screenshotData) > 450000) {
    $screenshotData = '';
}

$isTrusted = ThreatIntelligenceService::isTrustedDomain($host, $pdo);
$malHit    = ThreatIntelligenceService::checkBlacklist($host, $url, $pdo);
$isRiskyTld = ThreatIntelligenceService::isHighRiskTld($host, $pdo);
$isDisp    = ThreatIntelligenceService::isDisposableDomain($host, $pdo);
$hgCheck   = HomoglyphDetector::analyzeDomain($host);

$score   = 5;
$reasons = [];
$blocked = false;
$autoLearned = false;

if (!$isTrusted) {
    try {
        $forensic = new ForensicEngine($pdo);
        $forensicResult = $forensic->analyzeDomain($host, $url);

        if ($forensicResult->isMalicious) {
            $blocked = true;
            $score = max($score, (int)$forensicResult->overallScore, 85);
            $reasons[] = "Análisis forense automático: {$forensicResult->reason}";
        } elseif ($forensicResult->isLegitimate) {
            $score = min($score, 15);
            $reasons[] = "Análisis forense: dominio consolidado legítimo.";
        }

        if ($pdo && ($forensicResult->isMalicious || $forensicResult->isLegitimate)) {
            $stmt = $pdo->prepare("
                INSERT INTO ml_feedback_corpus (remitente, dominio, asunto, cuerpo, etiqueta, origen, creado_en)
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");
            $etiqueta = $forensicResult->isMalicious ? 'phishing' : 'legitimo';
            $stmt->execute([
                'ForensicEngine',
                $host,
                "Análisis forense: {$forensicResult->verdict}",
                "Puntuación: {$forensicResult->overallScore}/100 - {$forensicResult->reason}",
                $etiqueta,
                'live_page_audit'
            ]);
        }
    } catch (\Throwable $e) {
        error_log("ForensicEngine error en live_page_audit: " . $e->getMessage());
    }
}

if ($malHit !== null) {
    $blocked = true;
    $score = max($score, 98);
    $reasons[] = 'Dominio confirmado en Lista Negra Threat Intelligence.';
}
if ($hgCheck['is_spoofing']) {
    $blocked = true;
    $score = max($score, (int)$hgCheck['risk_score'], 94);
    foreach ($hgCheck['anomalies'] as $a) $reasons[] = $a;
}
if ($isRiskyTld && !$isTrusted) {
    $blocked = true;
    $score = max($score, 92);
    $reasons[] = "Dominio bajo TLD de alto riesgo ({$host}).";
}
if ($isDisp) {
    $blocked = true;
    $score = max($score, 90);
    $reasons[] = "Dominio temporal o desechable no confiable.";
}
if (strtolower($parsed['scheme'] ?? '') === 'http' && ($hasPasswordInput || $hasPaymentInput) && !$isTrusted) {
    $blocked = true;
    $score = max($score, 90);
    $reasons[] = 'Formulario de contraseña o pago sin cifrado HTTPS (datos expuestos en texto plano).';
}
if ($crossDomainForm && ($hasPasswordInput || $hasPaymentInput) && !$isTrusted) {
    $blocked = true;
    $score = max($score, 88);
    $reasons[] = 'Formulario sospechoso: envía credenciales o datos de tarjeta hacia un servidor externo diferente.';
}
if ($hiddenIframes > 0 && !$isTrusted) {
    // Los sitios modernos usan iframes técnicos (analytics/chat/consent); solo penalizar levemente si no hay otras señales
    $score = max($score, 15);
    $reasons[] = "Se detectaron {$hiddenIframes} iframes técnicos ocultos en el DOM sin riesgo de exfiltración.";
}

if ($isTrusted && !$blocked) {
    $score = 4;
    $reasons = ["Sitio oficial verificado en Threat Intelligence ({$host}). Sin anomalías en DOM."];
} elseif (empty($reasons)) {
    $reasons[] = ($hasPasswordInput || $hasPaymentInput)
        ? "Página externa con formulario de acceso/pago bajo observación ({$host})."
        : "Navegación estándar sin indicadores de fraude en DOM ({$host}).";
}

$estado = $blocked ? 'critico' : ($score >= 40 ? 'sospechoso' : 'seguro');
$radicado = 'VW-LIVE-' . date('Ymd') . '-' . rand(1000, 9999);

// Auto-aprendizaje bidireccional: retroalimenta Threat Intelligence (lista negra y lista blanca de correos)
if ($blocked && $malHit === null && !$isTrusted) {
    ThreatIntelligenceService::recordFeedback($host, $title ?: $host, $bodySnippet ?: $url, 'phishing', $pdo);
    $autoLearned = true;
    $reasons[] = 'Auto-aprendizaje SOC: dominio bloqueado e incorporado automáticamente a Threat Intelligence (lista negra web y correo).';
} elseif (!$blocked && $score <= 15 && !$isTrusted && strtolower($parsed['scheme'] ?? '') === 'https' && !$crossDomainForm && $hiddenIframes === 0) {
    ThreatIntelligenceService::recordFeedback($host, $title ?: $host, $bodySnippet ?: $url, 'legitimo', $pdo);
    $autoLearned = true;
    $reasons[] = 'Auto-aprendizaje SOC: dominio verificado e incorporado automáticamente a la Lista Blanca de dominios y correos.';
}

// Guardar siempre en el registro en vivo JSON para disponibilidad inmediata en el Dashboard
try {
    $existingLive = file_exists($liveLogFile) ? (json_decode((string)file_get_contents($liveLogFile), true) ?: []) : [];
    array_unshift($existingLive, [
        'radicado'     => $radicado,
        'url'          => substr($url, 0, 500),
        'dominio'      => $host,
        'score'        => $score,
        'estado'       => $estado,
        'titulo'       => $title ?: $host,
        'tipo'         => 'navegacion_en_vivo',
        'motivos'      => $reasons,
        'screenshot'   => $screenshotData,
        'auto_learned' => $autoLearned,
        'fecha'        => date('Y-m-d H:i:s')
    ]);
    @file_put_contents($liveLogFile, json_encode(array_slice($existingLive, 0, 40), JSON_UNESCAPED_UNICODE));
} catch (\Throwable $e) {}

if ($pdo) {
    try {
        $ip = @gethostbyname($host);
        if ($ip === $host || !filter_var($ip, FILTER_VALIDATE_IP)) $ip = 'No resuelta';

        $stmt = $pdo->prepare("
            INSERT INTO analisis_sitios (radicado, url, dominio, ip_host, pais, hosting, score, estado, detalles_json)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $radicado,
            substr($url, 0, 500),
            $host,
            $ip,
            $isTrusted ? 'Verificado' : 'Estudio En Vivo',
            'Extensión Veritas Shield',
            $score,
            $estado,
            json_encode([
                'tipo'               => 'navegacion_en_vivo',
                'title'              => $title,
                'has_password_input' => $hasPasswordInput,
                'has_payment_input'  => $hasPaymentInput,
                'cross_domain_form'  => $crossDomainForm,
                'reasons'            => $reasons,
                'screenshot_data'    => $screenshotData,
                'auto_learned'       => $autoLearned
            ], JSON_UNESCAPED_UNICODE)
        ]);

        if ($blocked) {
            $pdo->prepare("
                INSERT INTO alertas_seguridad (ip_origen, tipo_evento, descripcion, payload_detectado, nivel, bloqueado)
                VALUES (?, 'sitio_en_vivo_bloqueado', ?, ?, 'critico', 1)
            ")->execute([
                $ip,
                "Sitio sospechoso bloqueado en vivo: {$host} (Score {$score}/100)",
                json_encode(['url' => $url, 'reasons' => $reasons], JSON_UNESCAPED_UNICODE)
            ]);
        }
    } catch (\Throwable $e) {}
}

echo json_encode([
    'success'      => true,
    'radicado'     => $radicado,
    'dominio'      => $host,
    'score'        => $score,
    'estado'       => $estado,
    'blocked'      => $blocked,
    'auto_learned' => $autoLearned,
    'reasons'      => $reasons
], JSON_UNESCAPED_UNICODE);
