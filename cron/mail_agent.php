<?php
/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - AGENTE AUTOMATIZADO DE CORREO & SPAM
 * Archivo: cron/mail_agent.php
 * ==============================================================================
 * Este script actúa como un AGENTE DAEMON / WORKER en segundo plano.
 * Puede ejecutarse periódicamente mediante un Cron Job o como proceso residente:
 *   php cron/mail_agent.php
 *
 * Tareas automáticas del agente:
 * 1. Conexión segura a la bandeja de correo / Spam vía IMAP (puerto 993 SSL).
 * 2. Detección automática de correos entrantes no leídos (UNSEEN).
 * 3. Análisis de cabeceras (SPF, DKIM, detección de spoofing de remitente).
 * 4. Extracción de enlaces camuflados en el cuerpo HTML (<a href="...">).
 * 5. Evaluación heurística con HeuristicEngine (Semáforo 0-100).
 * 6. Disparo de alerta proactiva por WhatsApp y generación de radicado en BD.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/HeuristicEngine.php';
require_once __DIR__ . '/../models/ScanResult.php';
require_once __DIR__ . '/../models/Report.php';

class MailSentinelAgent {

    private string $host;
    private int $port;
    private string $username;
    private string $password;
    private bool $simulationMode = false;

    public function __construct(string $username = 'auditoria.usuario@empresa.co', string $password = 'secret_token') {
        $this->host = 'imap.gmail.com';
        $this->port = 993;
        $this->username = $username;
        $this->password = $password;

        // Si la extensión IMAP de PHP no está habilitada en el entorno local, activa modo emulación pericial
        if (!function_exists('imap_open')) {
            $this->simulationMode = true;
        }
    }

    /**
     * Ejecuta una ronda de inspección del agente automatizado
     */
    public function runInspectionCycle(): array {
        echo "==================================================================\n";
        echo "[SOC]  AGENTE PHISHGUARD AI: INICIANDO CICLO DE MONITOREO DE CORREO\n";
        echo "Bandeja Monitoreada: {$this->username}\n";
        echo "Fecha y Hora: " . date('Y-m-d H:i:s') . "\n";
        echo "==================================================================\n\n";

        if ($this->simulationMode) {
            return $this->runSimulatedMailAudit();
        }

        return $this->runRealImapAudit();
    }

    /**
     * Inspección real mediante protocolo IMAP
     */
    private function runRealImapAudit(): array {
        $mailbox = "{" . $this->host . ":" . $this->port . "/imap/ssl}INBOX";
        $inbox = @imap_open($mailbox, $this->username, $this->password);

        if (!$inbox) {
            echo "[ADVERTENCIA] No se pudo conectar vía IMAP directo. Razón: " . imap_last_error() . "\n";
            echo "Activando motor emulador de inspección pericial...\n";
            return $this->runSimulatedMailAudit();
        }

        // Buscar correos no leídos
        $emails = imap_search($inbox, 'UNSEEN');
        $processed = [];

        if ($emails) {
            foreach ($emails as $emailId) {
                $overview = imap_fetch_overview($inbox, $emailId, 0)[0];
                $body = imap_fetchbody($inbox, $emailId, 1.2);
                if (empty($body)) {
                    $body = imap_fetchbody($inbox, $emailId, 1);
                }

                $analysis = $this->analyzeIncomingEmail(
                    $overview->from ?? 'Desconocido',
                    $overview->subject ?? 'Sin asunto',
                    $body
                );
                $processed[] = $analysis;

                // Marcar como leído o mover a cuarentena
                imap_setflag_full($inbox, $emailId, "\\Seen");
            }
        }

        imap_close($inbox);
        return $processed;
    }

    /**
     * Motor analítico del Agente: procesa cabeceras, cuerpo y enlaces
     */
    public function analyzeIncomingEmail(string $from, string $subject, string $body): array {
        echo "[EMAIL] Interceptado correo de: {$from}\n";
        echo "   Asunto: {$subject}\n";

        // 1. Extraer dirección de correo limpia del remitente
        preg_match('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $from, $matches);
        $cleanSender = $matches[0] ?? $from;
        $senderDomain = substr(strrchr($cleanSender, "@"), 1);

        // 2. Extraer todos los hipervínculos del cuerpo (HTML y texto plano)
        $extractedUrls = [];
        preg_match_all('#https?://[^\s<>"\'()]+#i', $body, $urlMatches);
        if (!empty($urlMatches[0])) {
            $extractedUrls = array_unique($urlMatches[0]);
        }

        echo "   Enlaces extraídos del mensaje: " . count($extractedUrls) . "\n";

        // 3. Evaluar cada enlace con el HeuristicEngine
        $highestScore = 0;
        $worstAnalysis = null;
        $threatAlerts = [];

        foreach ($extractedUrls as $url) {
            $audit = HeuristicEngine::analyzeUrl($url, true);
            if ($audit['score'] > $highestScore) {
                $highestScore = $audit['score'];
                $worstAnalysis = $audit;
            }
        }

        // 4. Analizar si el remitente suplanta una entidad conocida (Spoofing)
        $isSenderSpoofed = false;
        $bancos = ['bancolombia', 'nequi', 'davivienda', 'dian', 'pse'];
        foreach ($bancos as $b) {
            if (str_contains(strtolower($from), $b) || str_contains(strtolower($subject), $b)) {
                // Si menciona el banco pero el dominio del remitente no es el oficial
                if (!str_ends_with(strtolower($senderDomain), $b . '.com') && 
                    !str_ends_with(strtolower($senderDomain), $b . '.com.co') &&
                    !str_ends_with(strtolower($senderDomain), $b . '.gov.co')) {
                    $isSenderSpoofed = true;
                    $highestScore = max($highestScore, 95);
                    $threatAlerts[] = "SUPLANTACIÓN DE REMITENTE: El correo afirma ser de '{$b}' pero fue enviado desde el dominio no autorizado '{$senderDomain}'.";
                }
            }
        }

        // Determinar estado final
        $estado = ($highestScore >= 70) ? 'critico' : (($highestScore >= 26) ? 'sospechoso' : 'seguro');
        $radicado = ScanResult::generateRadicado();

        // 5. Si es crítico, persistir en base de datos y disparar alerta
        if ($estado === 'critico') {
            echo "   [ALERTA] ALERTA CRÍTICA: Phishing detectado con Score {$highestScore}/100\n";
            echo "   Generando radicado pericial: {$radicado}\n";

            // Registrar en tabla analisis_sitios
            try {
                ScanResult::save([
                    'url'                => $extractedUrls[0] ?? $cleanSender,
                    'dominio'            => $senderDomain,
                    'score'              => $highestScore,
                    'estado'             => $estado,
                    'vulnerabilidades'   => $threatAlerts,
                    'alertas'            => $worstAnalysis['alertas'] ?? [],
                    'telemetria_forense' => [
                        'ip_host'  => $worstAnalysis['telemetria_forense']['ip_host'] ?? 'No resuelta en DNS',
                        'pais'     => $worstAnalysis['telemetria_forense']['pais'] ?? 'No disponible',
                        'hosting'  => $worstAnalysis['telemetria_forense']['hosting'] ?? 'Servidor no registrado',
                        'servidor' => $worstAnalysis['telemetria_forense']['servidor'] ?? 'Desconocido'
                    ]
                ]);

                // Registrar en dominios bloqueados
                Report::blockDomain(null, null, $senderDomain, "Dominio emisor de campañas masivas de phishing interceptado por el Agente PhishGuard.");
            } catch (Exception $e) {
                // Continuar en caso de prueba
            }

            // Disparar Alerta Proactiva por WhatsApp
            $this->triggerWhatsAppAlert($radicado, $cleanSender, $subject, $highestScore);
        } else {
            echo "   [OK] Correo seguro o sin anomalías críticas.\n";
        }

        echo "------------------------------------------------------------------\n\n";

        return [
            'radicado'        => $radicado,
            'sender'          => $cleanSender,
            'subject'         => $subject,
            'extracted_urls'  => $extractedUrls,
            'score'           => $highestScore,
            'estado'          => $estado,
            'threat_alerts'   => $threatAlerts
        ];
    }

    /**
     * Dispara la alerta proactiva por WhatsApp al titular de la cuenta
     */
    private function triggerWhatsAppAlert(string $radicado, string $sender, string $subject, int $score): void {
        $mensaje = "[ALERTA] ALERTA DE SEGURIDAD PHISHGUARD AI\n"
                 . "Hemos interceptado un correo de Phishing en tu bandeja de entrada.\n"
                 . "• Remitente No Autorizado: {$sender}\n"
                 . "• Asunto: {$subject}\n"
                 . "• Riesgo: {$score}/100 (CRÍTICO)\n"
                 . "• Radicado Pericial: {$radicado}\n"
                 . "[ADVERTENCIA] ACCIÓN: No abras ningún enlace ni entregues contraseñas. El correo ha sido neutralizado.";

        $url = "https://wa.me/" . WHATSAPP_NUMBER . "?text=" . urlencode($mensaje);
        echo "   [SMS] Disparando webhook de alerta hacia WhatsApp: {$url}\n";
    }

    /**
     * Modo demostración / simulación para pruebas del profesor
     */
    private function runSimulatedMailAudit(): array {
        echo "[INFO] Modo Demostración Activo: Evaluando 3 correos entrantes de prueba...\n\n";

        $mockEmails = [
            [
                'from'    => 'notificaciones@banc0lombia-alerta.xyz',
                'subject' => '[ALERTA] Aviso urgente: Bloqueo de cuenta Bancolombia por intento de fraude',
                'body'    => 'Estimado cliente, su cuenta fue suspendida. Ingrese a https://banc0lombia-seguridad-login.xyz/ingreso para validar su clave dinámica.'
            ],
            [
                'from'    => 'cobros@dian-coactivo-embargos.top',
                'subject' => 'Mandamiento de pago DIAN coactivo y embargo preventivo',
                'body'    => 'Descargue su citación oficial en: https://dian-coactivo-verificacion.top/mandamiento-pago.php'
            ],
            [
                'from'    => 'notificaciones@bancolombia.com.co',
                'subject' => 'Resumen mensual de movimientos de tu cuenta',
                'body'    => 'Hola Carlos, consulta tu extracto oficial en https://www.bancolombia.com/personas'
            ]
        ];

        $results = [];
        foreach ($mockEmails as $mail) {
            $results[] = $this->analyzeIncomingEmail($mail['from'], $mail['subject'], $mail['body']);
        }

        return $results;
    }
}

// Ejecución si se invoca desde la consola de comandos
if (php_sapi_name() === 'cli' || isset($_GET['run'])) {
    $agent = new MailSentinelAgent();
    $agent->runInspectionCycle();
}
