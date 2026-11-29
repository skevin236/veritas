<?php
/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - API REST: scan_api.php
 * Endpoint de escaneo heurístico de enlaces con resguardo de telemetría
 * ==============================================================================
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/HeuristicEngine.php';
require_once __DIR__ . '/../models/ScanResult.php';
require_once __DIR__ . '/../controllers/AuthController.php';

$url = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw = file_get_contents('php://input');
    $body = json_decode($raw, true);
    $url = $body['url'] ?? ($_POST['url'] ?? '');
} else {
    $url = $_GET['url'] ?? '';
}

$url = trim($url);

if (empty($url)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error'   => 'Parámetro "url" requerido.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Determinar si quien consulta tiene privilegios periciales
$currentUser = AuthController::getCurrentUser();
$isPrivileged = ($currentUser && in_array($currentUser['rol'], ['admin', 'analista']));

// Ejecutar análisis heurístico
$analysis = HeuristicEngine::analyzeUrl($url, $isPrivileged);

if (!$analysis['success']) {
    http_response_code(422);
    echo json_encode($analysis, JSON_UNESCAPED_UNICODE);
    exit;
}

// Guardar en la base de datos
try {
    $userId = $currentUser['id'] ?? null;
    $saved = ScanResult::save($analysis, $userId);
    $analysis['radicado'] = $saved['radicado'] ?? ScanResult::generateRadicado();
    $analysis['id'] = $saved['id'] ?? null;

    // Registrar telemetría de usuario real en alertas_seguridad (Cámara SOC)
    try {
        $pdo = Database::getConnection();
        $ip = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $userLabel = $currentUser ? ($currentUser['nombre'] . ' (' . $currentUser['email'] . ')') : 'Visitante Anónimo';
        $isThreat = ($analysis['estado'] !== 'seguro');
        $level = ($analysis['estado'] === 'critico') ? 'critico' : (($analysis['estado'] === 'sospechoso') ? 'advertencia' : 'info');
        $desc = "Auditoría en vivo: {$userLabel} auditó {$analysis['dominio']} - Resultado: " . strtoupper($analysis['estado']) . " (Score: {$analysis['score']}/100) [Radicado: {$analysis['radicado']}]";

        $stmtAlert = $pdo->prepare("INSERT INTO alertas_seguridad (usuario_id, ip_origen, tipo_evento, descripcion, payload_detectado, nivel, bloqueado) VALUES (?, ?, 'AUDITORIA_URL', ?, ?, ?, ?)");
        $stmtAlert->execute([
            $userId,
            $ip,
            $desc,
            json_encode(['url' => $url, 'score' => $analysis['score'], 'radicado' => $analysis['radicado']], JSON_UNESCAPED_UNICODE),
            $level,
            $isThreat ? 1 : 0
        ]);

        // Si es amenaza crítica, notificar al Administrador por correo
        if ($level === 'critico') {
            require_once __DIR__ . '/../config/Mailer.php';
            $adminEmail = 'veritasweb83@gmail.com';
            $mailSubject = "[ALERTA SOC] Phishing detectado en auditoría de {$userLabel}";
            $mailBody = "
                <div style='font-family:sans-serif; background:#0b1120; color:#ffffff; padding:20px; border-radius:8px;'>
                    <h2 style='color:#ef4444; margin-top:0;'>Amenaza Crítica Interceptada en Tiempo Real</h2>
                    <p>El motor heurístico HeuristicEngine ha bloqueado un enlace peligroso:</p>
                    <table style='width:100%; border-collapse:collapse; color:#cbd5e1; font-size:14px;'>
                        <tr style='border-bottom:1px solid #1e293b;'><th style='text-align:left; padding:8px;'>Usuario:</th><td style='padding:8px;'><strong>{$userLabel}</strong></td></tr>
                        <tr style='border-bottom:1px solid #1e293b;'><th style='text-align:left; padding:8px;'>Dominio:</th><td style='padding:8px;'><code style='color:#38bdf8;'>{$analysis['dominio']}</code></td></tr>
                        <tr style='border-bottom:1px solid #1e293b;'><th style='text-align:left; padding:8px;'>URL Completa:</th><td style='padding:8px;'><code>{$url}</code></td></tr>
                        <tr style='border-bottom:1px solid #1e293b;'><th style='text-align:left; padding:8px;'>Riesgo:</th><td style='padding:8px;'><span style='color:#ef4444; font-weight:bold;'>CRÍTICO ({$analysis['score']}/100)</span></td></tr>
                        <tr style='border-bottom:1px solid #1e293b;'><th style='text-align:left; padding:8px;'>Radicado:</th><td style='padding:8px;'>{$analysis['radicado']}</td></tr>
                        <tr><th style='text-align:left; padding:8px;'>Fecha y Hora:</th><td style='padding:8px;'>" . date('Y-m-d H:i:s') . "</td></tr>
                    </table>
                </div>
            ";
            VeritasMailer::sendMail($adminEmail, 'Administrador Veritas SOC', $mailSubject, $mailBody);
        }
    } catch (Exception $ex) {}

} catch (Exception $e) {
    $analysis['radicado'] = ScanResult::generateRadicado();
    $analysis['db_warning'] = 'Resultado calculado en memoria (Verificar conexión a base de datos).';
}

$analysis['canal_alerta'] = [
    'whatsapp_url' => 'https://wa.me/' . WHATSAPP_NUMBER . '?text=' . urlencode(WHATSAPP_DEFAULT_MSG . " {$url} [Radicado: {$analysis['radicado']}]"),
    'soporte_directo' => '+' . WHATSAPP_NUMBER
];

echo json_encode($analysis, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
exit;
