<?php
/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - CLIENTE SMTP DE ENVÍO DE CORREO REAL
 * Archivo: config/Mailer.php
 * ==============================================================================
 * Conexión nativa SMTP sobre sockets SSL/TLS (sin dependencias externas pesadas).
 * Compatible con Gmail, Outlook, cPanel y servidores corporativos.
 */

require_once __DIR__ . '/config.php';

class VeritasMailer {

    /**
     * Envía un correo electrónico en formato HTML mediante API REST o SMTP seguro
     */
    public static function sendMail(string $toEmail, string $toName, string $subject, string $htmlBody, string $textAlt = ''): bool {
        // 1. Si hay una API Key de Brevo configurada, enviar vía API REST HTTPS (300 envíos/día gratis a cualquier correo)
        if (defined('BREVO_API_KEY') && !empty(BREVO_API_KEY)) {
            return self::sendViaBrevoApi($toEmail, $toName, $subject, $htmlBody);
        }

        // 2. Si hay una API Key de Resend configurada
        if (defined('RESEND_API_KEY') && !empty(RESEND_API_KEY)) {
            return self::sendViaResendApi($toEmail, $toName, $subject, $htmlBody);
        }

        $host       = defined('SMTP_HOST') ? SMTP_HOST : 'smtp.gmail.com';
        $port       = defined('SMTP_PORT') ? SMTP_PORT : 465;
        $secure     = defined('SMTP_SECURE') ? SMTP_SECURE : 'ssl';
        $user       = defined('SMTP_USER') ? SMTP_USER : 'veritasweb83@gmail.com';
        $pass       = defined('SMTP_PASS') ? SMTP_PASS : '';
        $fromName   = defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'Veritas Web Security';

        // Si no hay contraseña SMTP configurada aún, intenta mail() local o fallback
        if (empty($pass)) {
            $headers  = "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            $headers .= "From: $fromName <$user>\r\n";
            $headers .= "Reply-To: $user\r\n";
            $headers .= "X-Mailer: Veritas Web Sentinel v2.4\r\n";
            @mail($toEmail, $subject, $htmlBody, $headers);
            return false; // Indica que se usó fallback local
        }

        try {
            $socketHost = ($secure === 'ssl') ? 'ssl://' . $host : $host;
            $timeout = 10;
            $errno = 0;
            $errstr = '';

            $socket = @fsockopen($socketHost, $port, $errno, $errstr, $timeout);
            if (!$socket) {
                error_log("VeritasMailer: No se pudo conectar a $socketHost:$port - $errstr");
                return false;
            }

            stream_set_timeout($socket, $timeout);

            // Leer saludo inicial del servidor
            $response = fgets($socket, 515);

            // Enviar EHLO
            fputs($socket, "EHLO " . gethostname() . "\r\n");
            self::readResponse($socket);

            // Si es TLS en puerto 587
            if ($secure === 'tls') {
                fputs($socket, "STARTTLS\r\n");
                $resp = fgets($socket, 515);
                stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                fputs($socket, "EHLO " . gethostname() . "\r\n");
                self::readResponse($socket);
            }

            // Autenticación AUTH LOGIN
            fputs($socket, "AUTH LOGIN\r\n");
            $resp = fgets($socket, 515);

            fputs($socket, base64_encode($user) . "\r\n");
            $resp = fgets($socket, 515);

            fputs($socket, base64_encode(str_replace(' ', '', $pass)) . "\r\n");
            $authResp = fgets($socket, 515);

            if (!str_starts_with(trim($authResp), '235')) {
                error_log("VeritasMailer: Falló la autenticación SMTP: " . trim($authResp));
                fclose($socket);
                return false;
            }

            // MAIL FROM
            fputs($socket, "MAIL FROM: <$user>\r\n");
            $resp = fgets($socket, 515);

            // RCPT TO
            fputs($socket, "RCPT TO: <$toEmail>\r\n");
            $resp = fgets($socket, 515);

            // DATA
            fputs($socket, "DATA\r\n");
            $resp = fgets($socket, 515);

            // Cabeceras y Mensaje MIME
            $boundary = "----=_Veritas_" . md5(uniqid(time()));
            $headers  = "From: =?UTF-8?B?" . base64_encode($fromName) . "?= <$user>\r\n";
            $headers .= "To: =?UTF-8?B?" . base64_encode($toName) . "?= <$toEmail>\r\n";
            $headers .= "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";
            $headers .= "MIME-Version: 1.0\r\n";
            $headers .= "Date: " . date('r') . "\r\n";
            $headers .= "Message-ID: <" . time() . "." . uniqid() . "@veritasweb.co>\r\n";
            $headers .= "Content-Type: multipart/alternative; boundary=\"$boundary\"\r\n";
            $headers .= "X-Priority: 1 (Highest)\r\n";
            $headers .= "X-Mailer: Veritas Web SOC Sentinel\r\n\r\n";

            // Cuerpo texto plano
            $content  = "--$boundary\r\n";
            $content .= "Content-Type: text/plain; charset=UTF-8\r\n";
            $content .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
            $content .= ($textAlt ?: strip_tags($htmlBody)) . "\r\n\r\n";

            // Cuerpo HTML
            $content .= "--$boundary\r\n";
            $content .= "Content-Type: text/html; charset=UTF-8\r\n";
            $content .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
            $content .= $htmlBody . "\r\n\r\n";
            $content .= "--$boundary--\r\n";

            fputs($socket, $headers . $content . "\r\n.\r\n");
            $sendResp = fgets($socket, 515);

            // QUIT
            fputs($socket, "QUIT\r\n");
            fclose($socket);

            return str_starts_with(trim($sendResp), '250');
        } catch (Exception $e) {
            error_log("VeritasMailer Excepción: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Envío mediante API REST de Brevo (Sendinblue)
     * Compatible 100% nativo con PHP sin requerir extensión curl
     */
    public static function sendViaBrevoApi(string $toEmail, string $toName, string $subject, string $htmlBody): bool {
        $apiKey = defined('BREVO_API_KEY') ? BREVO_API_KEY : '';
        if (empty($apiKey)) return false;

        $url = 'https://api.brevo.com/v3/smtp/email';
        $payload = json_encode([
            'sender'      => ['name' => 'Veritas Web Security', 'email' => 'veritasweb83@gmail.com'],
            'to'          => [['email' => $toEmail, 'name' => $toName]],
            'subject'     => $subject,
            'htmlContent' => $htmlBody
        ], JSON_UNESCAPED_UNICODE);

        // Si la función curl_init existe, la usamos
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'accept: application/json',
                'api-key: ' . $apiKey,
                'content-type: application/json'
            ]);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return ($httpCode >= 200 && $httpCode < 300);
        }

        // Fallback nativo universal: file_get_contents con stream context HTTP/HTTPS
        $options = [
            'http' => [
                'method'        => 'POST',
                'header'        => "accept: application/json\r\n" .
                                   "api-key: " . $apiKey . "\r\n" .
                                   "content-type: application/json\r\n" .
                                   "Content-Length: " . strlen($payload) . "\r\n",
                'content'       => $payload,
                'timeout'       => 10,
                'ignore_errors' => true
            ],
            'ssl' => [
                'verify_peer'      => false,
                'verify_peer_name' => false
            ]
        ];

        $context = stream_context_create($options);
        $result = @file_get_contents($url, false, $context);

        if (isset($http_response_header)) {
            foreach ($http_response_header as $header) {
                if (preg_match('#HTTP/\S+\s+20[0-9]#i', $header)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Envío mediante API REST de Resend
     */
    public static function sendViaResendApi(string $toEmail, string $toName, string $subject, string $htmlBody): bool {
        $apiKey = defined('RESEND_API_KEY') ? RESEND_API_KEY : '';
        if (empty($apiKey)) return false;

        $url = 'https://api.resend.com/emails';
        $payload = [
            'from'    => 'Veritas Web <onboarding@resend.dev>',
            'to'      => [$toEmail],
            'subject' => $subject,
            'html'    => $htmlBody
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return ($httpCode >= 200 && $httpCode < 300);
    }

    private static function readResponse($socket): string {
        $response = "";
        while ($line = fgets($socket, 515)) {
            $response .= $line;
            if (substr($line, 3, 1) === " ") break;
        }
        return $response;
    }

    /**
     * Envía plantilla HTML de Código OTP de Seguridad de Veritas Web
     */
    public static function sendOTPEmail(string $toEmail, string $nombre, string $otpCode): bool {
        $subject = "Tu código de verificación de seguridad Veritas Web: $otpCode";

        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Código de Seguridad Veritas Web</title>
        </head>
        <body style="margin:0; padding:0; background-color:#070a12; font-family:-apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; color:#f8fafc;">
            <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#070a12; padding:30px 10px;">
                <tr>
                    <td align="center">
                        <table width="100%" max-width="540px" cellpadding="0" cellspacing="0" style="max-width:540px; background-color:#0d1322; border:1px solid #1e293b; border-radius:14px; overflow:hidden; box-shadow:0 10px 30px rgba(0,0,0,0.5);">
                            <!-- Header -->
                            <tr>
                                <td style="padding:24px 30px; background:linear-gradient(135deg, #0284c7, #0369a1); text-align:center;">
                                    <div style="font-size:22px; font-weight:800; letter-spacing:-0.5px; color:#ffffff;">VERITAS WEB</div>
                                    <div style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:2px; color:#bae6fd; margin-top:2px;">Next-Gen PhishGuard AI Forensics</div>
                                </td>
                            </tr>
                            <!-- Body -->
                            <tr>
                                <td style="padding:32px 30px;">
                                    <h2 style="margin:0 0 12px; font-size:18px; color:#ffffff; font-weight:700;">Código de Verificación en 2 Pasos</h2>
                                    <p style="margin:0 0 20px; font-size:14px; line-height:1.55; color:#94a3b8;">
                                        Hola <strong>' . htmlspecialchars($nombre) . '</strong>,<br>
                                        Has solicitado registrar o acceder a tu cuenta en <strong>Veritas Web</strong>. Por directiva de ciberdefensa, ingresa el siguiente código de 6 dígitos para validar tu identidad:
                                    </p>

                                    <!-- OTP BOX -->
                                    <div style="text-align:center; margin:28px 0; padding:20px; background-color:#070a12; border:2px dashed #0284c7; border-radius:10px;">
                                        <div style="font-size:11px; text-transform:uppercase; letter-spacing:1.5px; color:#38bdf8; font-weight:700; margin-bottom:8px;">CÓDIGO DE SEGURIDAD TEMPORAL</div>
                                        <div style="font-size:36px; font-weight:900; letter-spacing:8px; font-family:\'Courier New\', Courier, monospace; color:#ffffff;">' . htmlspecialchars($otpCode) . '</div>
                                        <div style="font-size:12px; color:#ef4444; margin-top:8px; font-weight:600;">⏱ Expira en 10 minutos (3 intentos máximos)</div>
                                    </div>

                                    <p style="margin:0 0 16px; font-size:13px; line-height:1.5; color:#64748b;">
                                        [ADVERTENCIA] <strong>Nota de Seguridad:</strong> Si tú no solicitaste este código, ignora este mensaje. Ningún analista de Veritas Web te pedirá este código por llamada, chat o correo.
                                    </p>
                                </td>
                            </tr>
                            <!-- Footer -->
                            <tr>
                                <td style="padding:20px 30px; background-color:#070a12; border-top:1px solid #1e293b; text-align:center; font-size:11px; color:#64748b;">
                                    Centro de Operaciones de Ciberseguridad (SOC) · Veritas Web<br>
                                    Ciberdefensa Heurística & Dictámenes Periciales Forenses.
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </body>
        </html>
        ';

        return self::sendMail($toEmail, $nombre, $subject, $html);
    }

    /**
     * Envía una notificación pericial inmediata al correo del Administrador SOC
     * cuando se intercepta una amenaza crítica de phishing.
     */
    public static function sendSocThreatAlert(string $radicado, string $threatSender, string $threatSubject, int $score, array $anomalies, string $clientEmail): bool {
        $adminEmail = 'veritasweb83@gmail.com';
        $adminName  = 'Super Administrador Veritas SOC';
        $subject    = "[ALERTA] [ALERTA SOC] Amenaza Crítica Detectada - Score $score/100 [$radicado]";

        $anomHtml = '';
        foreach ($anomalies as $a) {
            $anomHtml .= '<li style="color:#ef4444; margin-bottom:5px;"><strong>' . htmlspecialchars($a) . '</strong></li>';
        }
        if (empty($anomHtml)) {
            $anomHtml = '<li style="color:#ef4444;">Patrón de suplantación de identidad o enlace malicioso pre-clic.</li>';
        }

        $dateStr = date('d/m/Y H:i:s');
        $html = "
        <!DOCTYPE html>
        <html>
        <head><meta charset='UTF-8'></head>
        <body style='margin:0; padding:20px; background:#070a12; font-family:Arial,Helvetica,sans-serif; color:#f8fafc;'>
            <div style='max-width:620px; margin:0 auto; background:#0d1322; border:1px solid #ef4444; border-radius:12px; overflow:hidden; box-shadow:0 10px 40px rgba(239,68,68,0.25);'>
                <div style='background:linear-gradient(90deg, #991b1b, #ef4444); padding:16px 24px; display:flex; justify-content:space-between; align-items:center;'>
                    <span style='font-size:12px; font-weight:bold; letter-spacing:1px; text-transform:uppercase; color:#fff;'>[RED] CENTRO DE OPERACIONES SOC · VERITAS WEB</span>
                </div>
                <div style='padding:25px;'>
                    <div style='display:inline-block; background:rgba(239,68,68,0.2); border:1px solid #ef4444; color:#f87171; font-size:11px; font-weight:bold; padding:4px 10px; border-radius:4px; margin-bottom:12px;'>
                        AMENAZA CRÍTICA PRE-CLIC
                    </div>
                    <h2 style='margin:0 0 10px; color:#ffffff; font-size:1.35rem;'>[ALERTA] Alerta Automática de Incidente de Seguridad</h2>
                    <p style='color:#94a3b8; font-size:14px; margin:0 0 18px; line-height:1.5;'>
                        El motor heurístico Sentinel AI ha neutralizado un ataque de suplantación/phishing en tiempo real durante la auditoría del buzón del cliente <strong>" . htmlspecialchars($clientEmail) . "</strong>.
                    </p>

                    <div style='background:#161f33; border:1px solid #1e293b; border-left:4px solid #ef4444; border-radius:8px; padding:16px; margin-bottom:20px;'>
                        <table style='width:100%; border-collapse:collapse; font-size:13px;'>
                            <tr>
                                <td style='padding:4px 0; color:#64748b; width:130px;'>Radicado:</td>
                                <td style='padding:4px 0; color:#38bdf8; font-weight:bold;'>$radicado</td>
                            </tr>
                            <tr>
                                <td style='padding:4px 0; color:#64748b;'>Remitente Hostil:</td>
                                <td style='padding:4px 0; color:#f87171; font-weight:bold;'>" . htmlspecialchars($threatSender) . "</td>
                            </tr>
                            <tr>
                                <td style='padding:4px 0; color:#64748b;'>Asunto:</td>
                                <td style='padding:4px 0; color:#ffffff;'>" . htmlspecialchars($threatSubject) . "</td>
                            </tr>
                            <tr>
                                <td style='padding:4px 0; color:#64748b;'>Puntaje de Riesgo:</td>
                                <td style='padding:4px 0; color:#ef4444; font-weight:bold;'>$score / 100 [CRÍTICO]</td>
                            </tr>
                            <tr>
                                <td style='padding:4px 0; color:#64748b;'>Fecha de Detección:</td>
                                <td style='padding:4px 0; color:#cbd5e1;'>$dateStr</td>
                            </tr>
                        </table>
                    </div>

                    <h4 style='color:#cbd5e1; font-size:13px; margin:0 0 8px; text-transform:uppercase; letter-spacing:0.5px;'>Anomalías Forenses Detectadas:</h4>
                    <ul style='margin:0 0 22px; padding-left:18px; font-size:13px; line-height:1.6;'>
                        $anomHtml
                    </ul>

                    <div style='text-align:center; padding-top:10px;'>
                        <a href='http://localhost/veritas/admin.php' style='display:inline-block; background:#ef4444; color:#ffffff; font-weight:bold; font-size:13px; text-decoration:none; padding:12px 24px; border-radius:6px;'>
                            Abrir Consola SOC del Administrador &rarr;
                        </a>
                    </div>
                </div>
                <div style='background:#070a12; padding:15px; text-align:center; font-size:11px; color:#64748b; border-top:1px solid #1e293b;'>
                    Notificación automática de telemetría · Veritas Web SOC Monitoreo 24/7
                </div>
            </div>
        </body>
        </html>";

        return self::sendMail($adminEmail, $adminName, $subject, $html);
    }

    /**
     * Envía un correo automático al usuario afectado explicando por qué se bloqueó
     * su correo electrónico o página/pasarela de pago por una amenaza de seguridad.
     *
     * Flujo:
     * - Envía un correo claro y legible al usuario indicando el motivo del bloqueo,
     *   el tipo de amenaza, el origen/radicado y los detalles del incidente.
     * - El correo incluye recomendaciones de seguridad y canales de contacto.
     *
     * @param string $userEmail Correo electrónico del usuario afectado
     * @param string $radicado Identificador único del incidente (ej. VW-2024-1234)
     * @param string $tipoAmenaza Tipo de amenaza ('phishing', 'fraude_pasarela', 'malware', etc.)
     * @param string $origen Origen del mensaje (ej. 'buzón principal', 'spam', 'adjunto')
     * @param string $motivoBloqueo Explicación clara del motivo por el cual se bloqueó
     * @param float|null $score Puntaje de riesgo (0-100), null si no aplica
     * @return bool true si el correo se envió exitosamente, false en caso de error
     */
    public static function sendUserThreatAlert(string $userEmail, string $radicado, string $tipoAmenaza, string $origen, string $motivoBloqueo, ?float $score = null): bool {
        $userName = 'Usuario Veritas Web';
        $supportEmail = 'soporte@veritasweb.co';
        $adminUrl = 'http://localhost/veritas/admin.php';

        // Construir el score string para incluir en el correo
        $scoreTxt = '';
        if ($score !== null) {
            $scoreTxt = " (Puntaje de riesgo: {$score}/100)";
        }

        $subject = "Veritas Web — Alertas de Seguridad: Incidente Bloqueado [{$radicado}]";

        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Alertas de Seguridad Veritas Web</title>
        </head>
        <body style="margin:0; padding:0; background-color:#070a12; font-family:-apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; color:#f8fafc;">
            <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#070a12; padding:30px 10px;">
                <tr>
                    <td align="center">
                        <table width="100%" max-width="600px" cellpadding="0" cellspacing="0" style="max-width:600px; background-color:#0d1322; border:1px solid #1e293b; border-radius:14px; overflow:hidden; box-shadow:0 10px 30px rgba(0,0,0,0.5);">
                            <!-- Header -->
                            <tr>
                                <td style="padding:24px 30px; background:linear-gradient(135deg, #0284c7, #0369a1); text-align:center;">
                                    <div style="font-size:22px; font-weight:800; letter-spacing:-0.5px; color:#ffffff;">VERITAS WEB</div>
                                    <div style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:2px; color:#bae6fd; margin-top:2px;">Next-Gen PhishGuard AI Forensics</div>
                                </td>
                            </tr>
                            <!-- Body -->
                            <tr>
                                <td style="padding:32px 30px;">
                                    <h2 style="margin:0 0 12px; font-size:18px; color:#ffffff; font-weight:700;">Amenaza de Seguridad Detectada y Bloqueada</h2>

                                    <p style="margin:0 0 20px; font-size:14px; line-height:1.5; color:#94a3b8;">
                                        Hola <strong>Usuario Veritas Web</strong>,<br>
                                        Como parte de nuestras políticas de ciberdefensa proactiva, su correo electrónico o página de pago ha sido analizado y <strong>bloqueado automáticamente</strong> por el motor heurístico Sentinel AI por razones de seguridad.
                                    </p>

                                    <div style="background:#161f33; border:1px solid #3b4252; border-radius:8px; padding:20px; margin-bottom:20px;">
                                        <h3 style="margin-top:0; color:#88c0d0; font-size:14px; font-weight:600;">Motivo del Bloqueo</h3>
                                        <p style="margin:0; font-size:13px; line-height:1.5; color:#e2e8f0;">
                                            <strong>Tipo de Amenaza:</strong> ' . htmlspecialchars($tipoAmenaza) . '</p>
                                        <p style="margin:4px 0 0; font-size:13px; line-height:1.5; color:#e2e8f0;">
                                            <strong>Origen del Mensaje:</strong> ' . htmlspecialchars($origen) . '</p>
                                        <p style="margin:4px 0 0; font-size:13px; line-height:1.5; color:#e2e8f0;">
                                            <strong>' . htmlspecialchars($motivoBloqueo) . '</strong>' . ($scoreTxt !== '' ? "<p style=\"margin:4px 0 0; font-size:13px; line-height:1.5; color:#e2e8f0;\"><strong>Puntuación de Riesgo:</strong> {$score}/100</p>" : '') . '</p>
                                    </div>

                                    <div style="background:#161f33; border:1px solid #3b4252; border-radius:8px; padding:20px; margin-bottom:20px;">
                                        <h3 style="margin-top:0; color:#88c0d0; font-size:14px; font-weight:600;">Qué significa esto</h3>
                                        <p style="margin:0; font-size:13px; line-height:1.5; color:#e2e8f0;">
                                            Se ha impedido el acceso a este correo o a la página de pago para proteger sus datos sensibles y su integridad financiera. Las amenazas de phishing, suplantación de identidad y fraude de pasarelas de pago son tratadas con el máximo nivel de prioridad por nuestro sistema de seguridad.
                                        </p>
                                    </div>

                                    <div style="background:#161f33; border:1px solid #3b4252; border-radius:8px; padding:20px; margin-bottom:20px;">
                                        <h3 style="margin-top:0; color:#88c0d0; font-size:14px; font-weight:600;">Recomendaciones de Seguridad</h3>
                                        <ul style="margin:0; padding-left:20px; font-size:13px; line-height:1.6; color:#e2e8f0;">
                                            <li>Verifique que sus credenciales de cuenta sean únicas y no se hayan utilizado en otros sitios.</li>
                                            <li>Si recibió este correo inesperadamente, verifique la legitimidad del remitente antes de hacer clic en cualquier enlace.</li>
                                            <li>Considere activar la verificación en dos pasos (2FA) en sus cuentas críticas.</li>
                                            <li>Mantenga actualizado su sistema operativo y software de seguridad.</li>
                                        </ul>
                                    </div>

                                    <div style="background:#161f33; border:1px solid #3b4252; border-radius:8px; padding:20px; margin-bottom:20px;">
                                        <h3 style="margin-top:0; color:#88c0d0; font-size:14px; font-weight:600;">Contacto</h3>
                                        <p style="margin:0; font-size:13px; line-height:1.5; color:#e2e8f0;">
                                            Si tiene preguntas sobre este bloqueo o cree que fue un error, por favor contacte al equipo de soporte en <a href="mailto:soporte@veritasweb.co" style="color:#88c0d0;">soporte@veritasweb.co</a>.
                                        </p>
                                    </div>

                                    <p style="margin:20px 0 0; font-size:12px; line-height:1.5; color:#64748b;">
                                        — <strong>Centro de Operaciones de Ciberseguridad (SOC)</strong><br>
                                        Veritas Web · SAS Enterprise Cyber Defense
                                    </p>
                                </td>
                            </tr>
                            <!-- Footer -->
                            <tr>
                                <td style="padding:20px 30px; background-color:#070a12; border-top:1px solid #1e293b; text-align:center; font-size:11px; color:#64748b;">
                                    Centro de Operaciones de Ciberseguridad (SOC) · Veritas Web<br>
                                    Ciberdefensa Heurística & Dictámenes Periciales Forenses · Versión 1.0
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </body>
        </html>';

        return self::sendMail($userEmail, $userName, $subject, $html);
    }
}
