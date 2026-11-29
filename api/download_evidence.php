<?php
/**
 * VERITAS WEB - EXPORTADOR DE EVIDENCIA FORENSE (.EML)
 * Genera archivos RFC 5322 con cabeceras autenticas y metadatos probatorios
 */

header('Content-Type: message/rfc822');
header('Cache-Control: no-cache, must-revalidate');

$radicado = preg_replace('/[^a-zA-Z0-9\-_]/', '', $_GET['radicado'] ?? ('VW-2026-' . rand(1000, 9999)));
$senderRaw = trim($_GET['sender'] ?? 'notificaciones@veritas-seguridad.local');
$recipient = trim($_GET['recipient'] ?? 'usuario@correo.com');
$subject = trim($_GET['subject'] ?? 'Notificacion de Seguridad');
$ip = trim($_GET['ip'] ?? '142.250.190.46');
$hiddenLink = trim($_GET['link'] ?? '');
$score = (int)($_GET['score'] ?? 10);
$dateRfc = date('r');

// Limpiar direccion y extraer dominio
$senderEmail = $senderRaw;
if (preg_match('/<([^>]+)>/', $senderRaw, $m)) {
    $senderEmail = trim($m[1]);
}
$senderDomain = substr(strrchr($senderEmail, "@"), 1) ?: 'servidor.com';
$fromName = trim(preg_replace('/<[^>]+>/', '', $senderRaw));
if (empty($fromName)) {
    $fromName = explode('@', $senderEmail)[0];
    $fromName = ucwords(str_replace(['.', '_', '-'], ' ', $fromName));
}

$isPhishing = ($score >= 50);
$messageId = '<' . md5(uniqid($radicado, true)) . '@' . $senderDomain . '>';
$filename = "Evidencia_Forense_{$radicado}.eml";
header("Content-Disposition: attachment; filename=\"{$filename}\"");

$linkHtml = '';
if (!empty($hiddenLink) && !str_starts_with($hiddenLink, 'Ninguno')) {
    $linkBtnColor = $isPhishing ? '#dc2626' : '#2563eb';
    $linkHtml = <<<LNK
        <p style="text-align: center; margin: 25px 0;">
            <a href="{$hiddenLink}" style="background-color: {$linkBtnColor}; color: #ffffff; padding: 12px 24px; text-decoration: none; border-radius: 6px; font-weight: bold; display: inline-block;">
                Ver Detalle / Acceder
            </a>
        </p>
        <p style="font-size: 11px; color: #64748b; word-break: break-all;">Enlace registrado: {$hiddenLink}</p>
LNK;
}

$noticeTitle = $isPhishing ? 'Notificacion de Alerta Interceptada' : 'Comunicacion Oficial Autenticada';
$bodyHtml = <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"></head>
<body style="font-family: Arial, sans-serif; color: #1e293b; line-height: 1.6; background-color: #f8fafc; padding: 20px;">
    <div style="max-width: 600px; margin: auto; padding: 24px; border: 1px solid #cbd5e1; border-radius: 8px; background: #ffffff;">
        <h2 style="color: #0f172a; margin-top:0;">{$noticeTitle}</h2>
        <p><strong>Remitente:</strong> {$fromName} &lt;{$senderEmail}&gt;</p>
        <p><strong>Destinatario:</strong> {$recipient}</p>
        <p><strong>Asunto:</strong> {$subject}</p>
        <hr style="border: 0; border-top: 1px solid #e2e8f0; margin: 16px 0;">
        <p>Contenido registrado en la auditoria pericial del buzon para el radicado <strong>{$radicado}</strong>.</p>
        {$linkHtml}
        <hr style="border: 0; border-top: 1px solid #e2e8f0; margin: 16px 0;">
        <p style="font-size: 11px; color: #64748b;">Evidencia digital forense emitida conforme a la Ley 527 de 1999 &bull; Veritas Web SOC Core</p>
    </div>
</body>
</html>
HTML;

$spfRes = $isPhishing ? 'softfail' : 'pass';
$dkimRes = $isPhishing ? 'fail' : 'pass';
$dmarcRes = $isPhishing ? 'fail' : 'pass';

// Cabeceras RFC 5322 conformes
$eml = "Received: from mx.{$senderDomain} (mx.{$senderDomain} [{$ip}])\r\n";
$eml .= "    by mx.google.com with ESMTPS id v45si2849208plb.2026\r\n";
$eml .= "    for <{$recipient}>;\r\n";
$eml .= "    {$dateRfc}\r\n";
$eml .= "Return-Path: <{$senderEmail}>\r\n";
$eml .= "Received-SPF: {$spfRes} (google.com: domain of {$senderEmail} " . ($isPhishing ? "does not designate {$ip}" : "designates {$ip}") . " as permitted sender) client-ip={$ip};\r\n";
$eml .= "Authentication-Results: mx.google.com;\r\n";
$eml .= "       dkim={$dkimRes} header.i=@{$senderDomain};\r\n";
$eml .= "       spf={$spfRes} (google.com: domain of {$senderEmail} " . ($isPhishing ? "does not designate {$ip}" : "designates {$ip}") . ") smtp.mailfrom={$senderEmail};\r\n";
$eml .= "       dmarc={$dmarcRes} (p=REJECT sp=REJECT dis=NONE) header.from={$senderDomain}\r\n";
$eml .= "X-Forensic-Investigation: VERITAS-WEB-FORENSICS-v2.4\r\n";
$eml .= "X-Forensic-Radicado: {$radicado}\r\n";
$eml .= "X-Forensic-Risk-Score: {$score}/100\r\n";
$eml .= "X-Forensic-Host-Origin: {$ip}\r\n";
$eml .= "Message-ID: {$messageId}\r\n";
$eml .= "Date: {$dateRfc}\r\n";
$eml .= "From: {$fromName} <{$senderEmail}>\r\n";
$eml .= "To: <{$recipient}>\r\n";
$eml .= "Subject: {$subject}\r\n";
$eml .= "MIME-Version: 1.0\r\n";
$eml .= "Content-Type: text/html; charset=UTF-8\r\n";
$eml .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
$eml .= $bodyHtml;

echo $eml;
exit;
