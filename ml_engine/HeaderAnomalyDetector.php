<?php

declare(strict_types=1);

namespace VeritasWeb\Security\PhishingDetection;

/**
 * Clase HeaderAnomalyDetector - Motor Forense de Detección de Anomalías en Cabeceras RFC 5322
 *
 * Motor pericial de grado perimetral (estándar Kaspersky / Cisco IronPort) para:
 * - Detección de Return-Path vs From Mismatch (Envelope vs Header Spoofing)
 * - Identificación de Reply-To Hijacking (Secuestro de canal de respuesta)
 * - Detección de Display Name Deception (CEO Fraud / BEC / Suplantación de Marca)
 * - Inspección de Message-ID ausente o fraudulento
 * - Detección de X-Mailer malicioso o herramientas masivas de spam
 *
 * @version 1.1.0
 * @author Veritas Web Security Team
 */
class HeaderAnomalyDetector
{
    /**
     * Marcas oficiales globales y regionales para detección de Display Name Deception
     */
    private const PROTECTED_ENTITIES = [
        'bancolombia'  => ['bancolombia.com', 'bancolombia.com.co', 'grupobancolombia.com', 'mail.bancolombia.com'],
        'nequi'        => ['nequi.com', 'nequi.com.co'],
        'davivienda'   => ['davivienda.com', 'davivienda.com.co', 'daviplata.com'],
        'bbva'         => ['bbva.com', 'bbva.com.co'],
        'dian'         => ['dian.gov.co', 'muisca.dian.gov.co'],
        'google'       => ['google.com', 'accounts.google.com', 'gmail.com'],
        'paypal'       => ['paypal.com', 'intl.paypal.com'],
        'microsoft'    => ['microsoft.com', 'accountprotection.microsoft.com', 'outlook.com', 'live.com', 'office.com', 'office365.com'],
        'apple'        => ['apple.com', 'id.apple.com', 'icloud.com'],
        'amazon'       => ['amazon.com', 'amazon.com.co', 'amazon.es', 'aws.amazon.com'],
        'netflix'      => ['netflix.com', 'mailer.netflix.com'],
        'dhl'          => ['dhl.com', 'dhl-express.com'],
        'fedex'        => ['fedex.com'],
        'openai'       => ['openai.com', 'chatgpt.com'],
        'chatgpt'      => ['openai.com', 'chatgpt.com'],
        'indeed'       => ['indeed.com', 'indeedemail.com'],
        'platzi'       => ['platzi.com'],
        'buscalibre'   => ['buscalibre.com', 'buscalibre.com.co'],
        'mercadolibre' => ['mercadolibre.com', 'mercadolibre.com.co', 'mercadopago.com.co', 'mercadopago.com'],
        'github'       => ['github.com'],
        'cloudflare'   => ['cloudflare.com'],
        'wompi'        => ['wompi.co', 'wompi.com'],
        'pse'          => ['pse.com.co', 'achcolombia.com.co'],
        'rappi'        => ['rappi.com', 'rappi.com.co'],
        'servientrega' => ['servientrega.com'],
    ];

    /**
     * Clientes de correo y herramientas de envío típicamente asociadas a spam/phishing
     */
    private const SUSPICIOUS_MAILERS = [
        'smtpmail2phps',
        'phpsmtp',
        'custom smtp',
        'python smtplib',
        'darkmailer',
        'massmail',
        'super email sender',
        'direct mail',
        'atomic mailer',
        'turbo-smtp',
        'mailer-daemon-script'
    ];

    /**
     * TLDs compuestos comunes de segundo nivel (ccTLD)
     */
    private const TWO_LEVEL_TLDS = [
        'com.co', 'gov.co', 'edu.co', 'org.co', 'net.co',
        'com.mx', 'gob.mx', 'edu.mx',
        'co.uk', 'gov.uk', 'ac.uk',
        'com.br', 'gov.br',
        'com.ar', 'gob.ar',
        'com.es', 'gob.es'
    ];

    private function __construct() {}

    /**
     * Analiza las cabeceras RFC 5322 de un correo en busca de anomalías y suplantaciones
     *
     * @param array $headers Array asociativo de cabeceras ('From', 'Return-Path', etc.)
     * @return array
     */
    public static function analyzeHeaders(array $headers): array
    {
        $result = [
            'is_spoofed'    => false,
            'risk_score'    => 0,
            'spoofing_type' => 'NONE',
            'anomalies'     => [],
            'telemetry'     => [
                'from_address'       => null,
                'from_display_name'  => null,
                'return_path_domain' => null,
                'reply_to_address'   => null,
                'domain_alignment'   => false,
            ],
        ];

        if (empty($headers)) {
            $result['anomalies'][] = 'Array de cabeceras vacío proporcionado';
            $result['risk_score'] = 50;
            return $result;
        }

        // Normalizar claves de cabeceras para ser insensible a mayúsculas/minúsculas
        $normalizedHeaders = [];
        foreach ($headers as $k => $v) {
            $normalizedHeaders[strtolower(trim((string)$k))] = is_string($v) ? trim($v) : '';
        }

        $fromRaw       = $normalizedHeaders['from'] ?? '';
        $returnPathRaw = $normalizedHeaders['return-path'] ?? '';
        $replyToRaw    = $normalizedHeaders['reply-to'] ?? '';
        $mailerRaw     = $normalizedHeaders['x-mailer'] ?? '';
        $messageIdRaw  = $normalizedHeaders['message-id'] ?? '';
        $dateRaw       = $normalizedHeaders['date'] ?? '';

        // 1. Extracción limpia de telemetría
        $fromEmail = self::extractEmailAddress($fromRaw);
        $fromName  = self::extractDisplayName($fromRaw);
        $rpEmail   = self::extractEmailAddress($returnPathRaw);
        $rpDomain  = self::extractDomain($rpEmail ?: $returnPathRaw);
        $replyToEmail = self::extractEmailAddress($replyToRaw);

        $result['telemetry']['from_address']       = $fromEmail ?: null;
        $result['telemetry']['from_display_name']  = $fromName ?: null;
        $result['telemetry']['return_path_domain'] = $rpDomain ?: null;
        $result['telemetry']['reply_to_address']   = $replyToEmail ?: null;

        $fromDomain = self::extractDomain($fromEmail);
        $fromOrgDomain = self::getOrganizationalDomain($fromDomain);
        $rpOrgDomain   = self::getOrganizationalDomain($rpDomain);

        // 2. Validación de Alineación de Dominio (Return-Path vs From)
        $domainAlignment = false;
        if (!empty($fromOrgDomain) && !empty($rpOrgDomain)) {
            if (strcasecmp($fromOrgDomain, $rpOrgDomain) === 0) {
                $domainAlignment = true;
            }
        }
        $result['telemetry']['domain_alignment'] = $domainAlignment;

        $isSpoofed = false;
        $riskScore = 0;
        $spoofingType = 'NONE';
        $anomalies = [];

        // 3. Verificación de Return-Path Mismatch (Envelope vs Header Sender)
        // Permitir ESPs autorizados (SendGrid, Amazon SES, Mailgun, Mandrill, Postmark, etc.)
        if (!empty($fromOrgDomain) && !empty($rpOrgDomain) && !$domainAlignment) {
            if (!class_exists(ThreatIntelligenceService::class) && file_exists(__DIR__ . '/ThreatIntelligenceService.php')) {
                require_once __DIR__ . '/ThreatIntelligenceService.php';
            }
            $isEspReturnPath = class_exists(ThreatIntelligenceService::class)
                && (ThreatIntelligenceService::isAuthorizedEsp($rpDomain) || ThreatIntelligenceService::isAuthorizedEsp($rpOrgDomain));

            if ($isEspReturnPath) {
                $anomalies[] = sprintf('Infraestructura de envío legítima vía ESP autorizado (%s)', $rpOrgDomain);
            } else {
                $isSpoofed = true;
                $spoofingType = 'RETURN_PATH_MISMATCH';
                $riskScore = max($riskScore, 75);
                $anomalies[] = sprintf(
                    'Mismatch de Return-Path (Spoofing de Envelope): From indica [%s] pero el servidor de rebote es [%s]',
                    $fromDomain,
                    $rpDomain
                );
            }
        }

        // 4. Verificación de Reply-To Hijack (Secuestro del canal de respuesta)
        if (!empty($fromEmail) && !empty($replyToEmail)) {
            $replyToDomain = self::extractDomain($replyToEmail);
            $replyToOrg = self::getOrganizationalDomain($replyToDomain);

            if (!empty($fromOrgDomain) && !empty($replyToOrg) && strcasecmp($fromOrgDomain, $replyToOrg) !== 0) {
                $isSpoofed = true;
                if ($spoofingType === 'NONE') {
                    $spoofingType = 'REPLY_TO_HIJACK';
                }
                $riskScore = max($riskScore, 85);
                $anomalies[] = sprintf(
                    'Secuestro de respuesta detectado (Reply-To Trap): Las respuestas serán dirigidas a [%s], diferente al remitente legítimo [%s]',
                    $replyToEmail,
                    $fromEmail
                );
            }
        }

        // 5. Verificación de Display Name Deception (CEO Fraud / BEC)
        if (!empty($fromName) && !empty($fromDomain)) {
            $nameLower = strtolower($fromName);
            foreach (self::PROTECTED_ENTITIES as $entityKey => $officialDomains) {
                if (str_contains($nameLower, $entityKey)) {
                    $matchesEntity = false;
                    foreach ($officialDomains as $offDom) {
                        if (strcasecmp($fromDomain, $offDom) === 0 || str_ends_with($fromDomain, '.' . $offDom)) {
                            $matchesEntity = true;
                            break;
                        }
                    }

                    if (!$matchesEntity) {
                        $isSpoofed = true;
                        if ($spoofingType === 'NONE') {
                            $spoofingType = 'DISPLAY_NAME_DECEPTION';
                        }
                        $riskScore = max($riskScore, 80);
                        $anomalies[] = sprintf(
                            'Suplantación de identidad en Display Name (BEC/Fraude): El nombre visual afirma ser "%s" pero proviene de la dirección [%s]',
                            $fromName,
                            $fromEmail
                        );
                        break;
                    }
                }
            }
        }

        // 6. Verificación de X-Mailer malicioso o sospechoso
        if (!empty($mailerRaw)) {
            $mailerLower = strtolower($mailerRaw);
            foreach (self::SUSPICIOUS_MAILERS as $sm) {
                if (str_contains($mailerLower, $sm)) {
                    $isSpoofed = true;
                    if ($spoofingType === 'NONE') {
                        $spoofingType = 'MALICIOUS_XMAILER';
                    }
                    $riskScore = max($riskScore, 70);
                    $anomalies[] = sprintf('Herramienta de envío sospechosa / masiva detectada en X-Mailer: "%s"', $mailerRaw);
                    break;
                }
            }
        }

        // 7. Verificación de Message-ID RFC 5322
        if (empty($messageIdRaw)) {
            $riskScore = max($riskScore, 20);
            $anomalies[] = 'Cabecera Message-ID ausente: no conforme con el estándar RFC 5322 para servidores de correo legítimos';
        } elseif (!preg_match('/^<[^@\s]+@[^@\s>]+>$/', $messageIdRaw)) {
            $riskScore = max($riskScore, 30);
            $anomalies[] = sprintf('Formato de Message-ID anómalo o manipulado: "%s"', $messageIdRaw);
        }

        // 8. Consolidación de resultados
        $result['is_spoofed']    = $isSpoofed;
        $result['risk_score']    = min(100, max(0, $riskScore));
        $result['spoofing_type'] = $spoofingType;
        $result['anomalies']     = $anomalies;

        return $result;
    }

    /**
     * Extrae la dirección de correo limpia (usuario@dominio)
     */
    public static function extractEmailAddress(string $raw): string
    {
        $raw = trim($raw);
        if ($raw === '') return '';

        if (preg_match('/<([^>]+)>/', $raw, $m)) {
            $email = trim($m[1]);
            return filter_var($email, FILTER_VALIDATE_EMAIL) ? strtolower($email) : '';
        }

        $cleaned = trim($raw, "\"' \t\n\r\0\x0B");
        if (filter_var($cleaned, FILTER_VALIDATE_EMAIL)) {
            return strtolower($cleaned);
        }

        if (preg_match('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $raw, $m)) {
            return strtolower($m[0]);
        }

        return '';
    }

    /**
     * Extrae el nombre de visualización (Display Name)
     */
    public static function extractDisplayName(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '') return null;

        // Caso: "Nombre" <email> o 'Nombre' <email>
        if (preg_match('/^(["\'])(.+?)\1\s*</', $raw, $m)) {
            return trim($m[2]);
        }

        // Caso: Nombre sin comillas <email>
        if (preg_match('/^([^<]+)<.+>/', $raw, $m)) {
            $candidate = trim($m[1]);
            if (!empty($candidate) && !str_contains($candidate, '@')) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Extrae el dominio de una dirección o cadena
     */
    public static function extractDomain(string $emailOrDomain): string
    {
        $val = trim($emailOrDomain, " \t\n\r\0\x0B<>\"'");
        if (str_contains($val, '@')) {
            $parts = explode('@', $val);
            return strtolower(trim(end($parts)));
        }
        return strtolower($val);
    }

    /**
     * Obtiene el dominio organizacional raíz respetando ccTLDs (.com.co, .gov.co, etc.)
     */
    public static function getOrganizationalDomain(string $domain): string
    {
        $domain = strtolower(trim($domain));
        if ($domain === '') return '';

        $parts = explode('.', $domain);
        $total = count($parts);
        if ($total <= 2) {
            return $domain;
        }

        // Comprobar si termina en un TLD de dos niveles (ej: gov.co, com.co)
        $lastTwo = $parts[$total - 2] . '.' . $parts[$total - 1];
        if (in_array($lastTwo, self::TWO_LEVEL_TLDS, true) && $total >= 3) {
            return $parts[$total - 3] . '.' . $lastTwo;
        }

        // TLD simple (.com, .org, etc.)
        return $parts[$total - 2] . '.' . $parts[$total - 1];
    }
}
