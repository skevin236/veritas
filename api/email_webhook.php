<?php
/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - WEBHOOK DE INGESTA DE CORREO: api/email_webhook.php
 * ==============================================================================
 * Receptor automatizado de correos entrantes para SendGrid Inbound Parse, Mailgun,
 * Postmark, Cloudflare Email Routing o reglas de reenvío automático de Gmail/Outlook.
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../cron/mail_agent.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido. Solo peticiones POST.']);
    exit;
}

// Obtener payload (JSON o Multipart Form)
$inputRaw = file_get_contents('php://input');
$data = json_decode($inputRaw, true);

$from = $data['from'] ?? ($_POST['from'] ?? ($_POST['sender'] ?? ''));
$subject = $data['subject'] ?? ($_POST['subject'] ?? '');
$body = $data['html'] ?? ($data['text'] ?? ($_POST['html'] ?? ($_POST['text'] ?? '')));

if (empty($from) || empty($body)) {
    http_response_code(400);
    echo json_encode(['error' => 'Faltan parámetros requeridos (from, body).']);
    exit;
}

$agent = new MailSentinelAgent();
$result = $agent->analyzeIncomingEmail($from, $subject, $body);

http_response_code(200);
echo json_encode([
    'success'  => true,
    'mensaje'  => 'Correo procesado y auditado por el Agente PhishGuard AI.',
    'radicado' => $result['radicado'],
    'score'    => $result['score'],
    'estado'   => $result['estado'],
    'accion'   => ($result['score'] >= 70) ? 'CUARENTENA_Y_ALERTA_WHATSAPP' : 'ENTREGA_SEGURA'
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
exit;
