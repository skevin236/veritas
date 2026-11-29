<?php

declare(strict_types=1);

namespace VeritasWeb\Security\PhishingDetection;

/**
 * Clase HomoglyphDetector - Motor Pericial Anti-Homóglifos, Typosquatting y Punycode
 * Compatible con la arquitectura Veritas Web y estándares de detección Kaspersky.
 */
class HomoglyphDetector
{
    private const SIMILARITY_THRESHOLD = 0.80;

    private const OFFICIAL_BRANDS = [
        // Google & Alphabet
        'google.com' => 'Google',
        'google.com.co' => 'Google',
        'gmail.com' => 'Google',
        'youtube.com' => 'YouTube',
        // Microsoft
        'microsoft.com' => 'Microsoft',
        'office.com' => 'Microsoft',
        'office365.com' => 'Microsoft',
        'live.com' => 'Microsoft',
        'outlook.com' => 'Microsoft',
        'hotmail.com' => 'Microsoft',
        'microsoftonline.com' => 'Microsoft',
        'azure.com' => 'Microsoft',
        // Apple
        'apple.com' => 'Apple',
        'icloud.com' => 'Apple',
        // Amazon & Cloud
        'amazon.com' => 'Amazon',
        'amazon.com.co' => 'Amazon',
        'cloudflare.com' => 'Cloudflare',
        'github.com' => 'GitHub',
        'gitlab.com' => 'GitLab',
        'slack.com' => 'Slack',
        'zoom.us' => 'Zoom',
        'stripe.com' => 'Stripe',
        'paypal.com' => 'PayPal',
        // Banca y Fintech Colombia
        'bancolombia.com' => 'Bancolombia',
        'bancolombia.com.co' => 'Bancolombia',
        'grupobancolombia.com' => 'Bancolombia',
        'nequi.com.co' => 'Nequi',
        'nequi.com' => 'Nequi',
        'davivienda.com' => 'Davivienda',
        'daviplata.com' => 'DaviPlata',
        'bancodebogota.com' => 'Banco de Bogotá',
        'bancodebogota.com.co' => 'Banco de Bogotá',
        'bbva.com' => 'BBVA',
        'bbva.com.co' => 'BBVA',
        'bancopopular.com.co' => 'Banco Popular',
        'bancocajasocial.com.co' => 'Banco Caja Social',
        'scotiabankcolpatria.com' => 'Scotiabank Colpatria',
        'bancoagrario.gov.co' => 'Banco Agrario',
        'wompi.co' => 'Wompi',
        'wompi.com' => 'Wompi',
        'pse.com.co' => 'PSE',
        'payu.com' => 'PayU',
        'mercadopago.com.co' => 'Mercado Pago',
        'mercadopago.com' => 'Mercado Pago',
        'pichincha.com.co' => 'Banco Pichincha',
        // Entidades del Estado Colombiano
        'dian.gov.co' => 'DIAN',
        'gov.co' => 'Gobierno de Colombia',
        'procuraduria.gov.co' => 'Procuraduría',
        'fiscalia.gov.co' => 'Fiscalía',
        'policia.gov.co' => 'Policía Nacional',
        'mintic.gov.co' => 'MinTIC',
        // Comercio Electrónico y Envíos
        'mercadolibre.com' => 'Mercado Libre',
        'mercadolibre.com.co' => 'Mercado Libre',
        'falabella.com' => 'Falabella',
        'falabella.com.co' => 'Falabella',
        'exito.com' => 'Éxito',
        'alkosto.com' => 'Alkosto',
        'buscalibre.com' => 'Buscalibre',
        'buscalibre.com.co' => 'Buscalibre',
        'dhl.com' => 'DHL',
        'fedex.com' => 'FedEx',
        'servientrega.com' => 'Servientrega',
        'coordinadora.com' => 'Coordinadora',
        // Educación y EdTech
        'platzi.com' => 'Platzi',
        'udemy.com' => 'Udemy',
        'coursera.org' => 'Coursera',
        'sena.edu.co' => 'SENA',
        // Inteligencia Artificial y Productividad
        'openai.com' => 'OpenAI',
        'chatgpt.com' => 'ChatGPT',
        // Empleo y Reclutamiento
        'indeed.com' => 'Indeed',
        // Redes Sociales y Streaming
        'facebook.com' => 'Meta',
        'instagram.com' => 'Instagram',
        'whatsapp.com' => 'WhatsApp',
        'linkedin.com' => 'LinkedIn',
        'x.com' => 'X',
        'twitter.com' => 'Twitter',
        'spotify.com' => 'Spotify',
        'netflix.com' => 'Netflix',
        'uber.com' => 'Uber',
        'rappi.com' => 'Rappi',
        'rappi.com.co' => 'Rappi',
        'airbnb.com' => 'Airbnb'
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

        if (!class_exists(ThreatIntelligenceService::class) && file_exists(__DIR__ . '/ThreatIntelligenceService.php')) {
            require_once __DIR__ . '/ThreatIntelligenceService.php';
        }
        $officialBrands = self::OFFICIAL_BRANDS;
        if (class_exists(ThreatIntelligenceService::class)) {
            $intel = ThreatIntelligenceService::load();
            if (!empty($intel['brands_map'])) {
                $officialBrands = array_merge($officialBrands, $intel['brands_map']);
            }
            if (ThreatIntelligenceService::isTrustedDomain($domain) || ThreatIntelligenceService::isAuthorizedEsp($domain)) {
                return $result; // Conforme: Dominio verificado en Threat Intelligence / Base de Datos
            }
        }

        // 1. Verificación directa y de subdominios de marcas oficiales legítimas
        foreach ($officialBrands as $offDom => $bName) {
            if ($domain === $offDom || str_ends_with($domain, '.' . $offDom)) {
                return $result; // Conforme: Dominio o subdominio oficial verificado
            }
        }

        // 2. Dominios institucionales educativos o gubernamentales oficiales de Colombia
        if (str_ends_with($domain, '.edu.co') || str_ends_with($domain, '.gov.co') || str_ends_with($domain, '.mil.co')) {
            return $result; // Conforme: Infraestructura oficial gubernamental o universitaria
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

            // Detección de dominios compuestos con marcas oficiales (ej: dian-coactivo.xyz, dhl-shipping.ml)
            $brandSlug = explode('.', $offDom)[0];
            if (strlen($brandSlug) >= 3 && str_contains($domain, $brandSlug)) {
                $tld = substr(strrchr($domain, '.'), 1);
                if (in_array($tld, ['xyz', 'top', 'ml', 'live', 'site', 'cc', 'shop', 'online', 'vip'])) {
                    $brandMatch = $bName;
                }
            }
        }

        // Detección de sustitución visual de números (paypa1, goog1e, netf1ix, banc0)
        $numericReplacements = [
            'paypa1' => 'PayPal',
            'goog1e' => 'Google',
            'netf1ix' => 'Netflix',
            'banc0'   => 'Bancolombia'
        ];
        foreach ($numericReplacements as $nr => $bName) {
            if (str_contains($domain, $nr)) {
                $brandMatch = $bName;
                break;
            }
        }

        // Clasificación final de técnica y puntaje pericial
        if (!empty($nonLatin) || $punycode !== null) {
            $result['is_spoofing'] = true;
            $result['technique'] = 'HOMOGLYPH_CYRILLIC';
            $result['risk_score'] = 90;
            $result['spoofed_brand'] = $brandMatch ?? (str_contains($domain, 'banc') ? 'Bancolombia' : null);
            $result['anomalies'][] = "Ataque de homóglifo/Punycode detectado con caracteres Unicode no autorizados sustituyendo el alfabeto latino";
        } elseif ($brandMatch !== null) {
            $result['is_spoofing'] = true;
            $result['technique'] = 'TYPOSQUATTING_LEVENSHTEIN';
            $result['risk_score'] = 85;
            $result['spoofed_brand'] = $brandMatch;
            $result['anomalies'][] = "Similitud visual y suplantación detectada para la marca oficial '$brandMatch'";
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
        return 1.0 - ($dist / max($lenA, $lenB));
    }
}
