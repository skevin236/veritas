<?php

declare(strict_types=1);

namespace VeritasWeb\Security\PhishingDetection;

require_once __DIR__ . '/HomoglyphDetector.php';

/**
 * Clase UrlUnmasker - Desenmascarador Forense de URLs, Redirecciones y Acortadores
 *
 * Motor pericial de grado perimetral (estándar Kaspersky / IronPort) para:
 * - Detección de servicios de acortamiento de enlaces (bit.ly, tinyurl, t.co, etc.)
 * - Rastreo seguro de cadenas de redirección HTTP 301/302/303/307/308 mediante HEAD
 * - Mitigación estricta de ataques SSRF y exfiltración de metadatos Cloud (169.254.169.254)
 * - Identificación de Cloaking y discrepancia de dominios
 * - Detección de homóglifos en el destino final desenmascarado
 *
 * @version 1.1.0
 * @author Veritas Web Security Team
 */
class UrlUnmasker
{
    /**
     * Servicios globales conocidos de acortamiento y ofuscación de URLs
     */
    private const SHORTENER_DOMAINS = [
        'bit.ly',
        'tinyurl.com',
        't.co',
        'is.gd',
        'bit.do',
        'j.mp',
        'tiny.cc',
        'ow.ly',
        'short.io',
        'rebrandly.com',
        'cutt.ly',
        'goo.gl',
        'v.gd',
        'tr.im',
        'shorte.st',
        'trib.al',
        'buff.ly',
        'qr.net',
        '1url.com',
        'bc.vc',
        'rb.gy',
        's.id'
    ];

    /**
     * Desenmascara e inspecciona pericialmente una URL sospechosa
     *
     * @param string $url URL completa a inspeccionar
     * @param int $maxHops Máximo de saltos de redirección a seguir (por defecto 5)
     * @param int $timeoutSeconds Tiempo límite de conexión por salto en segundos
     * @return array
     */
    public static function unmaskUrl(string $url, int $maxHops = 5, int $timeoutSeconds = 3): array
    {
        $result = [
            'original_url'   => $url,
            'final_url'      => $url,
            'is_shortener'   => false,
            'redirect_count' => 0,
            'redirect_chain' => [],
            'is_cloaked'     => false,
            'risk_score'     => 0,
            'anomalies'      => [],
            'final_domain'   => null,
            'ssrf_detected'  => false,
        ];

        $url = trim($url);
        if ($url === '') {
            $result['anomalies'][] = 'URL vacía proporcionada.';
            $result['risk_score'] = 100;
            return $result;
        }

        // Si no tiene esquema, anteponer https://
        if (!preg_match('~^[a-zA-Z][a-zA-Z0-9+\-.]*://~', $url)) {
            $url = 'https://' . $url;
            $result['original_url'] = $url;
            $result['final_url'] = $url;
        }

        $parsed = parse_url($url);
        if ($parsed === false || !isset($parsed['host'])) {
            $result['anomalies'][] = 'URL inválida: no fue posible estructurar el dominio de destino.';
            $result['risk_score'] = 100;
            return $result;
        }

        $initialHost = strtolower($parsed['host']);
        $result['final_domain'] = $initialHost;

        // 1. Detección preventiva de SSRF en el host original
        if (self::isPrivateOrReservedHost($initialHost)) {
            $result['anomalies'][] = sprintf('Ataque SSRF bloqueado: el enlace apunta a infraestructura privada/local (%s)', $initialHost);
            $result['risk_score'] = 100;
            $result['ssrf_detected'] = true;
            $result['is_cloaked'] = true;
            return $result;
        }

        // 2. Detección de acortador en el dominio inicial
        $isShortener = self::isKnownShortener($initialHost);
        $result['is_shortener'] = $isShortener;
        if ($isShortener) {
            $result['anomalies'][] = sprintf('Servicio acortador de enlaces detectado (%s)', $initialHost);
            $result['risk_score'] = max($result['risk_score'], 25);
        }

        // 3. Seguimiento controlado de redirecciones con cURL
        if (function_exists('curl_init')) {
            $currentUrl = $url;
            $currentHost = $initialHost;
            $hops = 0;
            $redirectChain = [];

            while ($hops < $maxHops) {
                $step = self::fetchHeadStep($currentUrl, $timeoutSeconds);

                if (!$step['success']) {
                    if (!empty($step['error'])) {
                        $result['anomalies'][] = 'Inspección de enlace: ' . $step['error'];
                    }
                    break;
                }

                $httpCode = $step['http_code'];
                $location = $step['location'];

                // Si es código de redirección y contiene encabezado Location
                if (in_array($httpCode, [301, 302, 303, 307, 308], true) && !empty($location)) {
                    $hops++;
                    $resolvedNextUrl = self::resolveRelativeUrl($currentUrl, $location);

                    $redirectChain[] = [
                        'hop'         => $hops,
                        'status_code' => $httpCode,
                        'from_url'    => $currentUrl,
                        'to_url'      => $resolvedNextUrl,
                    ];

                    $nextParsed = parse_url($resolvedNextUrl);
                    $nextHost = strtolower($nextParsed['host'] ?? '');

                    // Comprobar SSRF en destino de redirección
                    if (self::isPrivateOrReservedHost($nextHost)) {
                        $result['anomalies'][] = sprintf('Salto %d: Redirección maliciosa hacia IP privada/local detectada (SSRF): %s', $hops, $nextHost);
                        $result['risk_score'] = 100;
                        $result['ssrf_detected'] = true;
                        $result['is_cloaked'] = true;
                        $currentUrl = $resolvedNextUrl;
                        break;
                    }

                    // Cloaking: salto a un dominio diferente no relacionado
                    if ($nextHost !== '' && $nextHost !== $currentHost && !$isShortener) {
                        $result['is_cloaked'] = true;
                        $result['anomalies'][] = sprintf('Salto %d: Salto de dominio no autorizado (Cloaking) de %s hacia %s', $hops, $currentHost, $nextHost);
                        $result['risk_score'] = max($result['risk_score'], 70);
                    }

                    $currentUrl = $resolvedNextUrl;
                    $currentHost = $nextHost;
                } else {
                    // No hay más redirecciones
                    break;
                }
            }

            $result['redirect_count'] = count($redirectChain);
            $result['redirect_chain'] = $redirectChain;
            $result['final_url'] = $currentUrl;

            $finalParsed = parse_url($currentUrl);
            if (isset($finalParsed['host'])) {
                $result['final_domain'] = strtolower($finalParsed['host']);
            }
        }

        // 4. Auditoría de Homóglifos / Typosquatting sobre el dominio final descubierto
        if (!empty($result['final_domain']) && !$result['ssrf_detected']) {
            $hgResult = HomoglyphDetector::analyzeDomain($result['final_domain']);
            if ($hgResult['is_spoofing']) {
                $result['risk_score'] = max($result['risk_score'], (int)$hgResult['risk_score']);
                $result['is_cloaked'] = true;
                foreach ($hgResult['anomalies'] as $hga) {
                    $result['anomalies'][] = 'Destino desenmascarado: ' . $hga;
                }
            }
        }

        // 5. Ajuste del puntaje de riesgo global
        if ($result['redirect_count'] > 0 && !$result['is_shortener']) {
            $result['risk_score'] = max($result['risk_score'], min(80, 20 + ($result['redirect_count'] * 15)));
        }

        if ($result['is_shortener'] && $result['redirect_count'] > 0) {
            $result['risk_score'] = max($result['risk_score'], 35);
        }

        $result['risk_score'] = min(100, max(0, $result['risk_score']));

        return $result;
    }

    /**
     * Ejecuta una petición HTTP HEAD segura mediante cURL
     */
    private static function fetchHeadStep(string $url, int $timeoutSeconds): array
    {
        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_NOBODY, true);             // Método HEAD estricto
        curl_setopt($ch, CURLOPT_HEADER, true);             // Incluir encabezados de respuesta
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);     // Capturar salida como string
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);    // Desactivar saltos automáticos
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeoutSeconds);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $timeoutSeconds);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);    // Inspeccionar incluso con certificados inválidos
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) VeritasWeb/2.0 Forensics');

        $response = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($response === false || !empty($curlErr)) {
            return [
                'success'   => false,
                'http_code' => $httpCode,
                'location'  => null,
                'error'     => !empty($curlErr) ? $curlErr : 'Fallo de conexión o tiempo de espera agotado'
            ];
        }

        $location = null;
        if (is_string($response) && preg_match('/^Location:\s*(.+)$/im', $response, $matches)) {
            $location = trim($matches[1]);
        }

        return [
            'success'   => true,
            'http_code' => $httpCode,
            'location'  => $location,
            'error'     => null
        ];
    }

    /**
     * Resuelve una URL relativa frente a la URL base
     */
    public static function resolveRelativeUrl(string $baseUrl, string $location): string
    {
        $location = trim($location);

        // Si ya es absoluta (http:// o https://)
        if (preg_match('~^[a-zA-Z][a-zA-Z0-9+\-.]*://~', $location)) {
            return $location;
        }

        $base = parse_url($baseUrl);
        $scheme = $base['scheme'] ?? 'https';
        $host = $base['host'] ?? '';
        $port = isset($base['port']) ? ':' . $base['port'] : '';

        // Protocol-relative (//example.com/path)
        if (str_starts_with($location, '//')) {
            return $scheme . ':' . $location;
        }

        // Ruta absoluta desde la raíz (/path)
        if (str_starts_with($location, '/')) {
            return $scheme . '://' . $host . $port . $location;
        }

        // Ruta relativa al directorio base
        $path = $base['path'] ?? '/';
        $dir = rtrim(dirname($path), '/\\');
        $dir = ($dir === '' || $dir === '.') ? '' : '/' . ltrim($dir, '/');

        return $scheme . '://' . $host . $port . $dir . '/' . $location;
    }

    /**
     * Comprueba si un host representa una IP privada, enlace local o vector SSRF
     */
    public static function isPrivateOrReservedHost(string $host): bool
    {
        $host = trim(strtolower($host));
        $host = explode(':', $host)[0]; // Quitar puerto si lo trae

        // Nombres conocidos de loopback y metadatos
        if (in_array($host, ['localhost', 'loopback', '127.0.0.1', '::1', '0.0.0.0'], true)) {
            return true;
        }

        // Metadatos de proveedores Cloud (AWS / GCP / Azure: 169.254.169.254)
        if ($host === '169.254.169.254' || str_starts_with($host, '169.254.')) {
            return true;
        }

        // Notaciones especiales usadas en SSRF (0177.0.0.1, 2130706433, 0x7f000001)
        if (preg_match('/^(0x[0-9a-f]+|[0-9]+)$/i', $host)) {
            return true;
        }

        // Si es una dirección IPv4 directa
        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return !filter_var(
                $host,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            );
        }

        // Si es una dirección IPv6 directa
        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return !filter_var(
                $host,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_IPV6 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            );
        }

        // Terminaciones de dominios locales o de pruebas
        if (str_ends_with($host, '.local') || str_ends_with($host, '.localhost') || str_ends_with($host, '.internal')) {
            return true;
        }

        return false;
    }

    /**
     * Comprueba si el host corresponde a un servicio acortador conocido
     */
    public static function isKnownShortener(string $host): bool
    {
        $normalized = strtolower(preg_replace('~^www\.~i', '', trim($host)));

        foreach (self::SHORTENER_DOMAINS as $shortener) {
            $shortener = strtolower($shortener);
            if ($normalized === $shortener || str_ends_with($normalized, '.' . $shortener)) {
                return true;
            }
        }

        return false;
    }
}
