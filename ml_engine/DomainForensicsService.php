<?php
namespace VeritasWeb\Security\PhishingDetection;

/**
 * Servicio Forense de Dominio en Tiempo Real:
 * Investiga DNS (A/AAAA/MX/TXT SPF-DMARC), IP/Hosting (PTR/CDN),
 * Certificado SSL/TLS (emisor, vigencia, autofirmado) e Historial/Antigüedad (RDAP).
 */
class DomainForensicsService
{
    private const CACHE_FILE = __DIR__ . '/../config/domain_forensics_cache.json';
    private const CACHE_TTL_SECONDS = 21600; // 6 horas

    private const KNOWN_HOSTING_PATTERNS = [
        'cloudflare'    => 'Cloudflare CDN',
        'amazonaws'     => 'Amazon AWS',
        'cloudfront'    => 'Amazon CloudFront',
        'googleusercontent' => 'Google Cloud',
        '1e100.net'     => 'Google Infrastructure',
        'azure'         => 'Microsoft Azure',
        'akamai'        => 'Akamai CDN',
        'fastly'        => 'Fastly CDN',
        'digitalocean'  => 'DigitalOcean',
        'linode'        => 'Akamai / Linode',
        'ovh'           => 'OVHcloud',
        'hetzner'       => 'Hetzner Online',
        'hostinger'     => 'Hostinger',
        'secureserver'  => 'GoDaddy Hosting',
    ];

    public static function investigate(string $domain, bool $useCache = true): array
    {
        $host = strtolower(trim($domain));
        $host = preg_replace('/^www\./i', '', $host);
        $host = explode(':', $host)[0];

        if ($host === '' || $host === 'localhost' || $host === '127.0.0.1') {
            return self::emptyResult($host);
        }

        if ($useCache) {
            $cached = self::readCache($host);
            if ($cached !== null) {
                return $cached;
            }
        }

        $dns  = self::inspectDnsAndHosting($host);
        $ssl  = self::inspectSsl($host);
        $rdap = self::inspectRdap($host);

        $riskDelta   = 0;
        $riskSignals = [];
        $trustSignals = [];

        if (empty($dns['ip'])) {
            $riskDelta += 20;
            $riskSignals[] = "Sin resolución DNS IPv4 activa para {$host}.";
        } else {
            $trustSignals[] = "Resolución DNS activa ({$dns['ip']} · {$dns['hosting_provider']}).";
        }

        if ($dns['has_spf'] && $dns['mx_count'] > 0) {
            $riskDelta -= 5;
            $trustSignals[] = 'Infraestructura de correo configurada (MX + SPF' . ($dns['has_dmarc'] ? ' + DMARC' : '') . ').';
        }

        if (!$ssl['present']) {
            $riskDelta += 22;
            $riskSignals[] = 'Sin certificado SSL/TLS válido en puerto 443.';
        } elseif ($ssl['is_expired']) {
            $riskDelta += 25;
            $riskSignals[] = 'Certificado SSL/TLS expirado.';
        } elseif ($ssl['is_self_signed']) {
            $riskDelta += 24;
            $riskSignals[] = 'Certificado SSL/TLS autofirmado (no emitido por autoridad confiable).';
        } else {
            $riskDelta -= 5;
            $trustSignals[] = "Certificado SSL/TLS vigente emitido por {$ssl['issuer']}.";
        }

        if ($rdap['age_days'] !== null) {
            if ($rdap['age_days'] < 30) {
                $riskDelta += 28;
                $riskSignals[] = "Dominio recién registrado hace {$rdap['age_days']} días (alto riesgo de campaña temporal).";
            } elseif ($rdap['age_days'] < 90) {
                $riskDelta += 12;
                $riskSignals[] = "Dominio joven ({$rdap['age_days']} días desde su registro).";
            } elseif ($rdap['age_days'] >= 365) {
                $riskDelta -= 10;
                $trustSignals[] = "Historial de dominio consolidado ({$rdap['age_days']} días de antigüedad" . ($rdap['registrar'] ? " · {$rdap['registrar']}" : '') . ').';
            }
        }

        $result = [
            'domain'           => $host,
            'ip'               => $dns['ip'],
            'hosting_ptr'      => $dns['ptr'],
            'hosting_provider' => $dns['hosting_provider'],
            'dns'              => $dns,
            'ssl'              => $ssl,
            'rdap'             => $rdap,
            'risk_delta'       => $riskDelta,
            'risk_signals'     => $riskSignals,
            'trust_signals'    => $trustSignals,
            'checked_at'       => date('Y-m-d H:i:s'),
        ];

        self::writeCache($host, $result);
        return $result;
    }

    private static function inspectDnsAndHosting(string $host): array
    {
        $ip = '';
        $aRecords = @dns_get_record($host, DNS_A);
        if (is_array($aRecords) && !empty($aRecords[0]['ip'])) {
            $ip = $aRecords[0]['ip'];
        } else {
            $resolved = @gethostbyname($host);
            if ($resolved !== $host && filter_var($resolved, FILTER_VALIDATE_IP)) {
                $ip = $resolved;
            }
        }

        $ptr = '';
        $provider = 'Hosting No Identificado';
        if ($ip !== '') {
            $rdns = @gethostbyaddr($ip);
            if ($rdns && $rdns !== $ip) {
                $ptr = strtolower($rdns);
                $provider = $ptr;
                foreach (self::KNOWN_HOSTING_PATTERNS as $needle => $label) {
                    if (str_contains($ptr, $needle)) {
                        $provider = $label;
                        break;
                    }
                }
            } else {
                $provider = "IP {$ip}";
            }
        }

        $mxRecords = @dns_get_record($host, DNS_MX);
        $mxCount = is_array($mxRecords) ? count($mxRecords) : 0;

        $hasSpf = false;
        $txtRecords = @dns_get_record($host, DNS_TXT);
        if (is_array($txtRecords)) {
            foreach ($txtRecords as $rec) {
                if (!empty($rec['txt']) && stripos($rec['txt'], 'v=spf1') !== false) {
                    $hasSpf = true;
                    break;
                }
            }
        }

        $hasDmarc = false;
        $dmarcRecords = @dns_get_record('_dmarc.' . $host, DNS_TXT);
        if (is_array($dmarcRecords)) {
            foreach ($dmarcRecords as $rec) {
                if (!empty($rec['txt']) && stripos($rec['txt'], 'v=dmarc1') !== false) {
                    $hasDmarc = true;
                    break;
                }
            }
        }

        return [
            'ip'               => $ip,
            'ptr'              => $ptr,
            'hosting_provider' => $provider,
            'mx_count'         => $mxCount,
            'has_spf'          => $hasSpf,
            'has_dmarc'        => $hasDmarc,
        ];
    }

    private static function inspectSsl(string $host): array
    {
        $out = [
            'present'        => false,
            'issuer'         => '',
            'valid_from'     => '',
            'valid_to'       => '',
            'days_remaining' => null,
            'is_expired'     => false,
            'is_self_signed' => false,
        ];

        $ctx = stream_context_create([
            'ssl' => [
                'capture_peer_cert' => true,
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'SNI_enabled'       => true,
                'peer_name'         => $host,
            ],
        ]);

        $errno = 0;
        $errstr = '';
        $client = @stream_socket_client("ssl://{$host}:443", $errno, $errstr, 1.5, STREAM_CLIENT_CONNECT, $ctx);
        if (!$client) {
            return $out;
        }

        $params = stream_context_get_params($client);
        @fclose($client);

        if (empty($params['options']['ssl']['peer_certificate'])) {
            return $out;
        }

        $parsed = @openssl_x509_parse($params['options']['ssl']['peer_certificate']);
        if (!is_array($parsed)) {
            return $out;
        }

        $issuerArr = $parsed['issuer'] ?? [];
        $subjectArr = $parsed['subject'] ?? [];
        $issuer = (string)($issuerArr['O'] ?? $issuerArr['CN'] ?? 'Autoridad Desconocida');
        $validFromTs = (int)($parsed['validFrom_time_t'] ?? 0);
        $validToTs   = (int)($parsed['validTo_time_t'] ?? 0);
        $now = time();

        $out['present']        = true;
        $out['issuer']         = $issuer;
        $out['valid_from']     = $validFromTs ? date('Y-m-d', $validFromTs) : '';
        $out['valid_to']       = $validToTs ? date('Y-m-d', $validToTs) : '';
        $out['days_remaining'] = $validToTs ? (int)floor(($validToTs - $now) / 86400) : null;
        $out['is_expired']     = ($validToTs > 0 && $validToTs < $now);
        $out['is_self_signed'] = (!empty($issuerArr) && $issuerArr === $subjectArr);

        return $out;
    }

    private static function inspectRdap(string $host): array
    {
        $out = [
            'registrable_domain'  => self::extractRegistrableDomain($host),
            'created_at'          => null,
            'age_days'            => null,
            'registrar'           => '',
            'is_newly_registered' => false,
        ];

        $regDom = $out['registrable_domain'];
        if ($regDom === '') {
            return $out;
        }

        $raw = '';
        $url = 'https://rdap.org/domain/' . rawurlencode($regDom);
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT        => 2,
                CURLOPT_CONNECTTIMEOUT => 1,
                CURLOPT_USERAGENT      => 'VeritasWeb-Forensics/1.0',
            ]);
            $res = @curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($code === 200 && is_string($res)) {
                $raw = $res;
            }
        } else {
            $ctx = stream_context_create([
                'http' => ['timeout' => 3, 'user_agent' => 'VeritasWeb-Forensics/1.0'],
            ]);
            $res = @file_get_contents($url, false, $ctx);
            if (is_string($res)) {
                $raw = $res;
            }
        }

        if ($raw === '') {
            return $out;
        }

        $data = json_decode($raw, true);
        if (!is_array($data)) {
            return $out;
        }

        if (!empty($data['events']) && is_array($data['events'])) {
            foreach ($data['events'] as $ev) {
                $action = strtolower((string)($ev['eventAction'] ?? ''));
                if ($action === 'registration' && !empty($ev['eventDate'])) {
                    $ts = strtotime((string)$ev['eventDate']);
                    if ($ts !== false) {
                        $out['created_at'] = date('Y-m-d', $ts);
                        $out['age_days'] = max(0, (int)floor((time() - $ts) / 86400));
                        $out['is_newly_registered'] = ($out['age_days'] < 30);
                    }
                    break;
                }
            }
        }

        if (!empty($data['entities']) && is_array($data['entities'])) {
            foreach ($data['entities'] as $ent) {
                $roles = $ent['roles'] ?? [];
                if (is_array($roles) && in_array('registrar', $roles, true)) {
                    $vcard = $ent['vcardArray'][1] ?? [];
                    if (is_array($vcard)) {
                        foreach ($vcard as $prop) {
                            if (is_array($prop) && ($prop[0] ?? '') === 'fn' && !empty($prop[3])) {
                                $out['registrar'] = (string)$prop[3];
                                break 2;
                            }
                        }
                    }
                }
            }
        }

        return $out;
    }

    private static function extractRegistrableDomain(string $host): string
    {
        $parts = array_values(array_filter(explode('.', $host)));
        $count = count($parts);
        if ($count <= 2) {
            return implode('.', $parts);
        }
        $secondLevelCc = ['com', 'org', 'net', 'gov', 'edu', 'co', 'mil'];
        if (strlen($parts[$count - 1]) === 2 && in_array($parts[$count - 2], $secondLevelCc, true) && $count >= 3) {
            return $parts[$count - 3] . '.' . $parts[$count - 2] . '.' . $parts[$count - 1];
        }
        return $parts[$count - 2] . '.' . $parts[$count - 1];
    }

    private static function readCache(string $host): ?array
    {
        if (!file_exists(self::CACHE_FILE)) {
            return null;
        }
        $cache = json_decode((string)file_get_contents(self::CACHE_FILE), true);
        if (!is_array($cache) || empty($cache[$host])) {
            return null;
        }
        $entry = $cache[$host];
        $checkedTs = strtotime((string)($entry['checked_at'] ?? ''));
        if ($checkedTs === false || (time() - $checkedTs) > self::CACHE_TTL_SECONDS) {
            return null;
        }
        return $entry;
    }

    private static function writeCache(string $host, array $result): void
    {
        try {
            $cache = file_exists(self::CACHE_FILE)
                ? (json_decode((string)file_get_contents(self::CACHE_FILE), true) ?: [])
                : [];
            $cache[$host] = $result;
            if (count($cache) > 250) {
                $cache = array_slice($cache, -250, null, true);
            }
            @file_put_contents(self::CACHE_FILE, json_encode($cache, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        } catch (\Throwable $e) {}
    }

    private static function emptyResult(string $host): array
    {
        return [
            'domain'           => $host,
            'ip'               => '',
            'hosting_ptr'      => '',
            'hosting_provider' => 'Local',
            'dns'              => ['ip' => '', 'ptr' => '', 'hosting_provider' => 'Local', 'mx_count' => 0, 'has_spf' => false, 'has_dmarc' => false],
            'ssl'              => ['present' => false, 'issuer' => '', 'valid_from' => '', 'valid_to' => '', 'days_remaining' => null, 'is_expired' => false, 'is_self_signed' => false],
            'rdap'             => ['registrable_domain' => $host, 'created_at' => null, 'age_days' => null, 'registrar' => '', 'is_newly_registered' => false],
            'risk_delta'       => 0,
            'risk_signals'     => [],
            'trust_signals'    => [],
            'checked_at'       => date('Y-m-d H:i:s'),
        ];
    }
}
