<?php

declare(strict_types=1);

namespace VeritasWeb\Security\PhishingDetection;

use PDO;
use Exception;

require_once __DIR__ . '/ThreatIntelligenceService.php';
require_once __DIR__ . '/ForensicEngine.php';
require_once __DIR__ . '/../config/Mailer.php';
require_once __DIR__ . '/../config/WhatsAppNotifier.php';

/**
 * PaymentGatewayGuard - Escudo Pericial Pre-Pago para Pasarelas (Wompi, Nequi, PSE, PayU, Banca)
 * Intercede antes de cualquier redirección o transacción para verificar autenticidad criptográfica,
 * detectar páginas clonadas/estafas y bloquear automáticamente el pago explicando la causa exacta.
 */
class PaymentGatewayGuard
{
    private const OFFICIAL_GATEWAYS = [
        'wompi'       => ['checkout.wompi.co', 'wompi.co', 'wompi.com', 'sandbox.wompi.co'],
        'nequi'       => ['nequi.com.co', 'recarga.nequi.com.co', 'clientes.nequi.com.co', 'nequi.com'],
        'pse'         => ['pse.com.co', 'registro.pse.com.co', 'transacciones.pse.com.co', 'achcolombia.com.co'],
        'payu'        => ['payu.com.co', 'payu.com', 'checkout.payulatam.com', 'payulatam.com'],
        'mercadopago' => ['mercadopago.com.co', 'mercadopago.com', 'mercadolibre.com.co'],
        'paypal'      => ['paypal.com', 'www.paypal.com'],
        'stripe'      => ['stripe.com', 'checkout.stripe.com'],
        'bancolombia' => ['bancolombia.com', 'bancolombia.com.co', 'grupobancolombia.com', 'sucursalpersonas.bancolombia.com'],
        'davivienda'  => ['davivienda.com', 'daviplata.com'],
        'bogota'      => ['bancodebogota.com', 'bancodebogota.com.co'],
        'bbva'        => ['bbva.com.co', 'bbva.com'],
        'dian'        => ['dian.gov.co', 'muisca.dian.gov.co']
    ];

    private const PAYMENT_INTENT_KEYWORDS = [
        'wompi', 'nequi', 'pse', 'payu', 'mercadopago', 'paypal', 'stripe',
        'bancolombia', 'davivienda', 'daviplata', 'checkout', 'pagar', 'pago',
        'pasarela', 'recarga', 'factura', 'tarjeta', 'cvv', 'clave', 'sucursal'
    ];

    /**
     * Evalúa una URL antes de permitir el pago o redirección
     */
    public static function inspectPaymentOrUrl(string $rawUrl, ?PDO $pdo = null, string $userEmail = '', string $userTelefono = ''): array
    {
        $rawUrl = trim($rawUrl);
        if (!preg_match('#^https?://#i', $rawUrl)) {
            $rawUrl = 'https://' . $rawUrl;
        }

        $parsed = parse_url($rawUrl);
        $scheme = strtolower($parsed['scheme'] ?? 'https');
        $host   = strtolower($parsed['host'] ?? '');
        $path   = strtolower(($parsed['path'] ?? '') . '?' . ($parsed['query'] ?? ''));
        $bareHost = preg_replace('/^www\./i', '', $host);

        $reasons = [];
        $riskScore = 5;
        $blocked = false;
        $isPaymentContext = false;
        $gatewayDetected = null;

        if (empty($host)) {
            return [
                'allowed' => false,
                'blocked' => true,
                'risk_score' => 100,
                'status' => 'critico',
                'is_payment_gateway' => true,
                'gateway_name' => 'URL Inválida',
                'reasons' => ['La dirección URL ingresada está malformada o vacía.'],
                'block_explanation' => 'Bloqueado: Dirección web inválida sin host verificable.'
            ];
        }

        // Detectar si el enlace involucra pagos / pasarelas / banca
        $fullLower = strtolower($rawUrl);
        foreach (self::PAYMENT_INTENT_KEYWORDS as $kw) {
            if (str_contains($fullLower, $kw)) {
                $isPaymentContext = true;
                break;
            }
        }

        // 1. Verificar coincidencia exacta con Pasarela Oficial Autorizada
        $isOfficialGateway = false;
        foreach (self::OFFICIAL_GATEWAYS as $gwName => $officialDoms) {
            foreach ($officialDoms as $offDom) {
                if ($bareHost === $offDom || str_ends_with($bareHost, '.' . $offDom)) {
                    $isOfficialGateway = true;
                    $gatewayDetected = strtoupper($gwName);
                    break 2;
                }
            }
        }

        $isTrusted = ThreatIntelligenceService::isTrustedDomain($bareHost, $pdo);
        $malHit    = $isTrusted ? null : ThreatIntelligenceService::checkBlacklist($bareHost, '', $pdo);
        $isRiskyTld = ThreatIntelligenceService::isHighRiskTld($bareHost, $pdo);
        $isDisposable = ThreatIntelligenceService::isDisposableDomain($bareHost, $pdo);
        $hgCheck   = HomoglyphDetector::analyzeDomain($bareHost);

        // 2. Reglas de Bloqueo Automático de Pasarela Fraudulenta
        if ($malHit !== null) {
            $blocked = true;
            $riskScore = max($riskScore, 98);
            $reasons[] = "Dominio reportado en Lista Negra Global por suplantación de " . ($malHit['entidad_suplantada'] ?? 'Pasarela Oficial') . ".";
        }

        if ($hgCheck['is_spoofing']) {
            $blocked = true;
            $riskScore = max($riskScore, (int)$hgCheck['risk_score'], 94);
            foreach ($hgCheck['anomalies'] as $a) {
                $reasons[] = $a;
            }
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $blocked = true;
            $riskScore = max($riskScore, 97);
            $reasons[] = "La pasarela apunta directamente a una dirección IP numérica ({$host}) en lugar de un dominio oficial certificado.";
        }

        if (!empty($parsed['user'])) {
            $blocked = true;
            $riskScore = max($riskScore, 96);
            $reasons[] = "Técnica de engaño con '@' en la URL para ocultar el servidor real de destino.";
        }

        if ($isRiskyTld && !$isOfficialGateway && !$isTrusted) {
            $blocked = true;
            $riskScore = max($riskScore, 93);
            $reasons[] = "Dominio alojado en extensión TLD de alto riesgo criminal ({$bareHost}), no autorizada para pagos financieros.";
        }

        // --- NUEVO: Análisis forense automático para dominios desconocidos/no confiables ---
        if (!$isOfficialGateway && !$isTrusted && !$blocked) {
            try {
                $forensic = new \VeritasWeb\Security\PhishingDetection\ForensicEngine($pdo);
                $forensicResult = $forensic->analyzeDomain($bareHost, $rawUrl);

                if ($forensicResult->isMalicious) {
                    $blocked = true;
                    $riskScore = max($riskScore, (int)$forensicResult->overallScore, 90);
                    $reasons[] = "Análisis forense automático: {$forensicResult->reason}";
                } elseif ($forensicResult->isLegitimate) {
                    $riskScore = min($riskScore, 15);
                    $reasons[] = "Análisis forense: dominio consolidado legítimo ({$forensicResult->overallScore}/100).";
                }
            } catch (\Throwable $e) {
                error_log("ForensicEngine error en PaymentGatewayGuard: " . $e->getMessage());
            }
        }
        // --- FIN ANÁLISIS FORENSE AUTOMÁTICO ---

        if ($isDisposable) {
            $blocked = true;
            $riskScore = max($riskScore, 92);
            $reasons[] = "Dominio asociado a servicios temporales/anónimos no aptos para transacciones.";
        }

        if ($scheme === 'http' && ($isPaymentContext || !$isTrusted)) {
            $blocked = true;
            $riskScore = max($riskScore, 88);
            $reasons[] = "Conexión insegura sin cifrado HTTPS (TLS): sus datos bancarios y contraseñas viajarían en texto plano.";
        }

        // 3. Detección de Suplantación de Pasarela (menciona Wompi/Nequi/PSE/Banco en host no oficial)
        if (!$isOfficialGateway && !$isTrusted) {
            foreach (self::OFFICIAL_GATEWAYS as $gwName => $officialDoms) {
                if (str_contains($bareHost, $gwName) || str_contains($path, $gwName)) {
                    $blocked = true;
                    $riskScore = max($riskScore, 95);
                    $gatewayDetected = strtoupper($gwName);
                    $reasons[] = "Suplantación de Pasarela Detectada: El enlace intenta hacerse pasar por " . strtoupper($gwName) . " desde el dominio no autorizado '{$bareHost}'.";
                    break;
                }
            }
        }

        // 4. Verificación final si es oficial y HTTPS
        if (($isOfficialGateway || $isTrusted) && !$blocked) {
            $riskScore = 4;
            $reasons[] = $isOfficialGateway
                ? "Pasarela oficial {$gatewayDetected} verificada bajo dominio autorizado ({$bareHost}) con cifrado HTTPS."
                : "Dominio institucional verificado en Lista Blanca oficial ({$bareHost}).";
        } elseif (!$blocked && $isPaymentContext && !$isTrusted) {
            // Pasarela desconocida no verificada
            $riskScore = max($riskScore, 62);
            $reasons[] = "Pasarela o sitio de cobro externo no reconocido en la Lista Blanca de entidades autorizadas ({$bareHost}). Se recomienda precaución extrema.";
        }

        $status = $blocked ? 'critico' : ($riskScore >= 40 ? 'sospechoso' : 'seguro');
        $explanation = $blocked
            ? "BLOQUEADO AUTOMÁTICAMENTE: " . implode(' ', $reasons)
            : ($status === 'sospechoso'
                ? "ADVERTENCIA PREVENTIVA: " . implode(' ', $reasons)
                : "VERIFICADO Y SEGURO: " . implode(' ', $reasons));

        // 5. Registrar cada intercepción / movimiento en MySQL para el Panel de Administración
        if ($pdo) {
            try {
                $radicado = 'VW-PAY-' . date('Y') . '-' . rand(1000, 9999);
                $ip = @gethostbyname($bareHost);
                if ($ip === $bareHost || !filter_var($ip, FILTER_VALIDATE_IP)) {
                    $ip = 'No resuelta';
                }
                $stmt = $pdo->prepare("
                    INSERT INTO analisis_sitios (radicado, url, dominio, ip_host, pais, hosting, score, estado, detalles_json)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $radicado,
                    $rawUrl,
                    $bareHost,
                    $ip,
                    $isOfficialGateway ? 'Colombia / Certificado' : 'Verificación Externa',
                    $gatewayDetected ? "Pasarela {$gatewayDetected}" : 'Inspección Pre-Pago',
                    $riskScore,
                    $status,
                    json_encode([
                        'tipo' => 'intercepcion_pago_url',
                        'blocked' => $blocked,
                        'reasons' => $reasons,
                        'explanation' => $explanation
                    ], JSON_UNESCAPED_UNICODE)
                ]);

                if ($blocked) {
                    $stmtAlert = $pdo->prepare("
                        INSERT INTO alertas_seguridad (ip_origen, tipo_evento, descripcion, payload_detectado, nivel, bloqueado)
                        VALUES (?, 'pasarela_fraudulenta_bloqueada', ?, ?, 'critico', 1)
                    ");
                    $stmtAlert->execute([
                        $ip,
                        "Pago fraudulento interceptado y bloqueado en {$bareHost} (Score {$riskScore}/100)",
                        json_encode(['url' => $rawUrl, 'reasons' => $reasons], JSON_UNESCAPED_UNICODE)
                    ]);

                    // --- Enviar alertas automáticas al usuario afectado (Correo + WhatsApp) ---
                    try {
                        $userId = (int)($_SESSION['veritas_user_id'] ?? 0);
                        $userEmail = $_SESSION['veritas_user_email'] ?? '';
                        $userTelefono = $_SESSION['veritas_user_telefono'] ?? '';

                        if ($userId > 0 && (empty($userEmail) || empty($userTelefono))) {
                            $stmtU = $pdo->prepare("SELECT email, telefono FROM usuarios WHERE id = ?");
                            $stmtU->execute([$userId]);
                            $uRow = $stmtU->fetch(PDO::FETCH_ASSOC);
                            if ($uRow) {
                                if (empty($userEmail) && !empty($uRow['email'])) $userEmail = $uRow['email'];
                                if (empty($userTelefono) && !empty($uRow['telefono'])) $userTelefono = $uRow['telefono'];
                            }
                        }

                        if (!empty($userEmail) && filter_var($userEmail, FILTER_VALIDATE_EMAIL)) {
                            require_once __DIR__ . '/../config/Mailer.php';
                            \VeritasMailer::sendUserThreatAlert(
                                $userEmail,
                                $radicado,
                                'Pasarela / Sitio Fraudulento Bloqueado',
                                $rawUrl,
                                $explanation,
                                (float)$riskScore
                            );
                        }

                        if (!empty($userTelefono)) {
                            require_once __DIR__ . '/../config/WhatsAppNotifier.php';
                            \WhatsAppNotifier::sendAlert(
                                $userId,
                                $userTelefono,
                                "ALERTA SEGURIDAD Veritas Web: Se bloqueó una pasarela o página peligrosa en {$bareHost} (Score: {$riskScore}/100). {$explanation} No realice pagos allí.",
                                $pdo
                            );
                        }
                    } catch (Exception $e) {
                        error_log("Error en alertas usuario tras bloqueo pasarela: " . $e->getMessage());
                    }

                    $pdo->prepare("INSERT IGNORE INTO dominios_bloqueados (dominio, motivo) VALUES (?, ?)")
                        ->execute([$bareHost, $explanation]);
                }
            } catch (Exception $e) {}
        }

        return [
            'success'            => true,
            'allowed'            => !$blocked,
            'blocked'            => $blocked,
            'risk_score'         => $riskScore,
            'status'             => $status,
            'is_payment_gateway' => $isPaymentContext || $isOfficialGateway,
            'is_official'        => $isOfficialGateway || $isTrusted,
            'gateway_name'       => $gatewayDetected ?: ($isTrusted ? 'Institucional' : 'Externo'),
            'domain'             => $bareHost,
            'reasons'            => $reasons,
            'block_explanation'  => $explanation
        ];
    }
}
