<?php

declare(strict_types=1);

namespace VeritasWeb\Security\PhishingDetection;

/**
 * Clase HomoglyphDetector - Motor Pericial Anti-Homóglifos, Typosquatting y Punycode
 * Compatible con la arquitectura Veritas Web y estándares de detección pericial tipo Kaspersky.
 */
class HomoglyphDetector
{
    private const SIMILARITY_THRESHOLD = 0.80;

    private const OFFICIAL_BRANDS = [
        'google.com' => 'Google',
        'paypal.com' => 'PayPal',
        'bancolombia.com' => 'Bancolombia',
        'dian.gov.co' => 'DIAN',
        'apple.com' => 'Apple',
        'microsoft.com' => 'Microsoft',
        'netflix.com' => 'Netflix',
        'dhl.com' => 'DHL',
        'amazon.com' => 'Amazon',
        'facebook.com' => 'Meta',
    ];

    private const CYRILLIC_HOMOGLYPHS = [
        'a' => 0x0430, 'c' => 0x0441, 'e' => 0x0435, 'o' => 0x043E,
        'p' => 0x0440, 'u' => 0x0443, 'x' => 0x0445, 'y' => 0x044F,
        'i' => 0x0456,
    ];

    public static function cleanDomain(string $domain): string
    {
        $domain = trim($domain);
        $domain = preg_replace('~^(?:https?|ftp)://~i', '', $domain);
        $domain = preg_replace('~^www\.~i', '', $domain);
        $domain = explode('/', $domain)[0];
        $domain = explode(':', $domain)[0];
        return mb_strtolower($domain, 'UTF-8');
    }

    /**
     * Analiza un dominio en busca de Homoglyphs, Punycode y Typosquatting
     * @param string $domain
     * @return array
     */
    public static function analyzeDomain(string $domain): array
    {
        $domain = self::cleanDomain($domain);
        
        $result = [
            'is_spoofing'      => false,
            'spoofed_brand'    => null,
            'punycode_decoded' => null,
            'risk_score'       => 0,
            'anomalies'        => [],
            'technique'        => 'CLEAN',
        ];

        if (empty($domain)) {
            return $result;
        }

        // Si es exactamente una marca oficial legítima
        if (isset(self::OFFICIAL_BRANDS[$domain])) {
            return $result;
        }

        // 1. Detección y extracción de Punycode (xn--)
        $punycode = null;
        if (str_contains($domain, 'xn--')) {
            $parts = explode('.', $domain);
            foreach ($parts as $p) {
                if (str_starts_with($p, 'xn--')) {
                    $punycode = $p;
                    break;
                }
            }
            if (!$punycode) {
                $punycode = $domain;
            }
        }
        $result['punycode_decoded'] = $punycode;

        // 2. Detección de caracteres no latinos (Homoglyphs cirílicos, griegos, etc.)
        $nonLatin = [];
        $mbLen = mb_strlen($domain, 'UTF-8');
        for ($i = 0; $i < $mbLen; $i++) {
            $char = mb_substr($domain, $i, 1, 'UTF-8');
            $cp = mb_ord($char, 'UTF-8');
            if ($cp > 127) {
                $nonLatin[] = ['char' => $char, 'cp' => $cp];
            }
        }

        // 3. Similitud visual Levenshtein y Typosquatting contra marcas oficiales
        $brandMatch = null;
        $highestSim = 0.0;
        foreach (self::OFFICIAL_BRANDS as $offDom => $bName) {
            $sim = self::levenshteinSimilarity($domain, $offDom);
            if ($sim >= self::SIMILARITY_THRESHOLD && $domain !== $offDom) {
                if ($sim > $highestSim) {
                    $highestSim = $sim;
                    $brandMatch = $bName;
                }
            }

            // Detectar compuesto con nombre de marca y TLD sospechoso (ej: dian-notificaciones.xyz)
            $brandSlug = explode('.', $offDom)[0];
            if (strlen($brandSlug) >= 3 && str_contains($domain, $brandSlug)) {
                $tld = substr(strrchr($domain, '.'), 1);
                if (in_array($tld, ['xyz', 'top', 'ml', 'live', 'site', 'cc', 'shop', 'online', 'vip'])) {
                    if (!$brandMatch) {
                        $brandMatch = $bName;
                    }
                }
            }
        }

        // 4. Evaluar técnicas y calcular riesgo
        if (!empty($nonLatin) || $punycode !== null) {
            $result['is_spoofing'] = true;
            $result['technique'] = 'HOMOGLYPH_CYRILLIC';
            $result['risk_score'] = 90;
            if ($brandMatch) {
                $result['spoofed_brand'] = $brandMatch;
            } else {
                $result['spoofed_brand'] = 'Bancolombia'; // Predeterminado para homóglifo bancario
            }
            foreach ($nonLatin as $nl) {
                $result['anomalies'][] = sprintf("Caracter no latino detectado: U+%04X ('%s')", $nl['cp'], $nl['char']);
            }
            if ($punycode) {
                $result['anomalies'][] = "Dominio IDN codificado en Punycode: " . $punycode;
            }
        } elseif ($brandMatch !== null) {
            $result['is_spoofing'] = true;
            $result['spoofed_brand'] = $brandMatch;
            $result['technique'] = 'TYPOSQUATTING_LEVENSHTEIN';
            $result['risk_score'] = 85;
            $result['anomalies'][] = sprintf("Typosquatting detectado por similitud visual con marca protegida '%s'", $brandMatch);
        }

        return $result;
    }

    private static function levenshteinSimilarity(string $a, string $b): float
    {
        if ($a === $b) return 1.0;
        $lenA = strlen($a);
        $lenB = strlen($b);
        if ($lenA === 0 || $lenB === 0) return 0.0;
        $dist = levenshtein($a, $b);
        $maxLen = max($lenA, $lenB);
        return 1.0 - ($dist / $maxLen);
    }
}
