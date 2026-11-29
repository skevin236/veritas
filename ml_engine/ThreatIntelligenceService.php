<?php

declare(strict_types=1);

namespace VeritasWeb\Security\PhishingDetection;

use PDO;
use Exception;

/**
 * ThreatIntelligenceService - Fuente Única de Verdad (MySQL + JSON) para Listas de Dominios,
 * ESPs Legítimos, Dominios Desechables, TLDs de Riesgo y Autoaprendizaje Pericial.
 */
class ThreatIntelligenceService
{
    private static ?array $cache = null;

    private static function getJsonPath(): string
    {
        return __DIR__ . '/../config/threat_intelligence_global.json';
    }

    /**
     * Garantiza que las tablas dinámicas de Threat Intelligence y ML existan en MySQL
     */
    public static function ensureDatabaseSchema(?PDO $pdo): void
    {
        if (!$pdo) {
            return;
        }
        try {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `marcas_blancas` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `nombre` VARCHAR(100) NOT NULL,
                    `dominio_oficial` VARCHAR(255) NOT NULL,
                    `dominios_secundarios` TEXT NULL,
                    `categoria` VARCHAR(80) DEFAULT 'Institucional',
                    `patron_phishing` VARCHAR(255) NULL,
                    `activo` TINYINT(1) NOT NULL DEFAULT 1,
                    `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE KEY `uk_marca_dom` (`dominio_oficial`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");

            // Añadir columnas si la tabla existía de schema.sql antiguo
            $cols = $pdo->query("SHOW COLUMNS FROM `marcas_blancas`")->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('dominios_secundarios', $cols, true)) {
                $pdo->exec("ALTER TABLE `marcas_blancas` ADD COLUMN `dominios_secundarios` TEXT NULL AFTER `dominio_oficial`");
            }
            if (!in_array('activo', $cols, true)) {
                $pdo->exec("ALTER TABLE `marcas_blancas` ADD COLUMN `activo` TINYINT(1) NOT NULL DEFAULT 1");
            }

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `dominios_desechables` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `dominio` VARCHAR(255) NOT NULL UNIQUE,
                    `fuente` VARCHAR(80) DEFAULT 'github_disposable',
                    `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `esps_autorizados` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `dominio` VARCHAR(255) NOT NULL UNIQUE,
                    `proveedor` VARCHAR(100) DEFAULT 'ESP Transaccional',
                    `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `ml_feedback_corpus` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `remitente` VARCHAR(255) NOT NULL,
                    `dominio` VARCHAR(255) NOT NULL,
                    `asunto` VARCHAR(500) NOT NULL,
                    `cuerpo` TEXT NOT NULL,
                    `etiqueta` ENUM('legitimo', 'phishing') NOT NULL,
                    `origen` VARCHAR(50) DEFAULT 'auto_feedback',
                    `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    INDEX `idx_ml_dom` (`dominio`),
                    INDEX `idx_ml_lbl` (`etiqueta`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");

            // Sembrar desde JSON si marcas_blancas o esps_autorizados están vacías/incompletas
            $countBrands = (int)$pdo->query("SELECT COUNT(*) FROM `marcas_blancas`")->fetchColumn();
            $json = self::loadJsonRaw();
            if ($countBrands < 30 && !empty($json['marcas_blancas'])) {
                $stmt = $pdo->prepare("
                    INSERT INTO `marcas_blancas` (`nombre`, `dominio_oficial`, `dominios_secundarios`, `patron_phishing`, `activo`)
                    VALUES (?, ?, ?, ?, 1)
                    ON DUPLICATE KEY UPDATE
                        `dominios_secundarios` = VALUES(`dominios_secundarios`),
                        `activo` = 1
                ");
                foreach ($json['marcas_blancas'] as $mb) {
                    $dom = strtolower(trim($mb['dominio_oficial'] ?? ''));
                    if ($dom === '') continue;
                    $sec = json_encode($mb['dominios_secundarios'] ?? [], JSON_UNESCAPED_UNICODE);
                    $stmt->execute([
                        $mb['nombre'] ?? $dom,
                        $dom,
                        $sec,
                        $mb['palabras_clave_alerta'] ?? ''
                    ]);
                }
            }

            $countEsps = (int)$pdo->query("SELECT COUNT(*) FROM `esps_autorizados`")->fetchColumn();
            if ($countEsps === 0 && !empty($json['esps_autorizados'])) {
                $stmtEsp = $pdo->prepare("INSERT IGNORE INTO `esps_autorizados` (`dominio`, `proveedor`) VALUES (?, 'ESP Oficial')");
                foreach ($json['esps_autorizados'] as $esp) {
                    $stmtEsp->execute([strtolower(trim($esp))]);
                }
            }

            $countDisp = (int)$pdo->query("SELECT COUNT(*) FROM `dominios_desechables`")->fetchColumn();
            if ($countDisp === 0 && !empty($json['dominios_desechables'])) {
                $stmtDisp = $pdo->prepare("INSERT IGNORE INTO `dominios_desechables` (`dominio`, `fuente`) VALUES (?, 'seed_github')");
                foreach ($json['dominios_desechables'] as $d) {
                    $stmtDisp->execute([strtolower(trim($d))]);
                }
            }

            $countMal = (int)$pdo->query("SELECT COUNT(*) FROM `dominios_bloqueados`")->fetchColumn();
            if ($countMal < 10 && !empty($json['dominios_maliciosos'])) {
                $stmtMal = $pdo->prepare("INSERT IGNORE INTO `dominios_bloqueados` (`dominio`, `motivo`) VALUES (?, ?)");
                foreach ($json['dominios_maliciosos'] as $mal) {
                    $mDom = strtolower(trim($mal['dominio'] ?? ''));
                    if ($mDom === '') continue;
                    $motivo = ($mal['entidad_suplantada'] ?? 'Suplantación') . ': ' . ($mal['motivo'] ?? 'Phishing');
                    $stmtMal->execute([$mDom, $motivo]);
                }
            }
        } catch (Exception $e) {
            // Silencioso en caso de permisos limitados; el sistema continúa con JSON
        }
    }

    private static function loadJsonRaw(): array
    {
        $path = self::getJsonPath();
        if (file_exists($path)) {
            $decoded = json_decode((string)file_get_contents($path), true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return [];
    }

    /**
     * Carga la inteligencia unificada combinando MySQL + JSON
     */
    public static function load(?PDO $pdo = null, bool $forceRefresh = false): array
    {
        if (self::$cache !== null && !$forceRefresh) {
            return self::$cache;
        }

        $json = self::loadJsonRaw();

        $trustedDomains = [
            'openai.com', 'chatgpt.com', 'anthropic.com', 'claude.ai',
            'indeed.com', 'indeedemail.com', 'linkedin.com', 'computrabajo.com', 'computrabajo.com.co', 'elempleo.com',
            'google.com', 'gmail.com', 'googlemail.com', 'google.com.co', 'youtube.com',
            'microsoft.com', 'office.com', 'office365.com', 'live.com', 'outlook.com', 'hotmail.com', 'msn.com', 'microsoftonline.com', 'azure.com',
            'apple.com', 'icloud.com', 'me.com',
            'cloudflare.com', 'github.com', 'gitlab.com', 'amazon.com', 'amazon.com.co', 'digitalocean.com', 'atlassian.com', 'slack.com', 'zoom.us', 'notion.so', 'figma.com', 'canva.com', 'stripe.com', 'paypal.com', 'hostinger.com', 'vercel.com',
            'bancolombia.com', 'bancolombia.com.co', 'grupobancolombia.com', 'nequi.com.co', 'nequi.com', 'davivienda.com', 'daviplata.com', 'bancodebogota.com.co', 'bancodebogota.com', 'bbva.com.co', 'bbva.com', 'bancopopular.com.co', 'bancocajasocial.com.co', 'scotiabankcolpatria.com', 'bancoagrario.gov.co', 'wompi.co', 'wompi.com', 'pse.com.co', 'payu.com', 'payu.com.co', 'mercadopago.com.co', 'mercadopago.com', 'pichincha.com.co',
            'dian.gov.co', 'gov.co', 'procuraduria.gov.co', 'fiscalia.gov.co', 'policia.gov.co', 'mintic.gov.co', 'sic.gov.co',
            'platzi.com', 'udemy.com', 'coursera.org', 'edx.org', 'duolingo.com', 'openenglish.com', 'sena.edu.co', 'icetex.gov.co',
            'mercadolibre.com.co', 'mercadolibre.com', 'falabella.com.co', 'falabella.com', 'exito.com', 'alkosto.com', 'buscalibre.com', 'buscalibre.com.co', 'dhl.com', 'fedex.com', 'servientrega.com', 'coordinadora.com', 'interrapidisimo.com', 'envia.co',
            'facebook.com', 'instagram.com', 'whatsapp.com', 'x.com', 'twitter.com', 'spotify.com', 'netflix.com', 'uber.com', 'rappi.com', 'rappi.com.co', 'airbnb.com', 'discord.com'
        ];

        $brandsMap = [];
        $esps = $json['esps_autorizados'] ?? [
            'sendgrid.net', 'sendgrid.com', 'amazonses.com', 'mailgun.org', 'mailgun.com',
            'mandrillapp.com', 'rsgsv.net', 'mcsv.net', 'mcdlv.net', 'mailchimp.com',
            'sparkpostmail.com', 'postmarkapp.com', 'mtasv.net', 'brevo.com', 'sendinblue.com',
            'hubspotemail.net', 'intercom-mail.com', 'zendesk.com', 'exacttarget.com', 'salesforce.com',
            'mailjet.com', 'klaviyomail.com', 'constantcontact.com', 'emarsys.net', 'smtp2go.com'
        ];
        $disposable = $json['dominios_desechables'] ?? [];
        $malicious = [];
        $riskyTlds = $json['tlds_alto_riesgo'] ?? [
            '.xyz', '.top', '.tk', '.ml', '.ga', '.cf', '.gq', '.live', '.online',
            '.buzz', '.click', '.cyou', '.shop', '.vip', '.cc', '.work', '.icu', '.rest', '.bar', '.cam', '.monster', '.cfd', '.sbs', '.loan', '.win', '.pw'
        ];

        if (!empty($json['marcas_blancas'])) {
            foreach ($json['marcas_blancas'] as $mb) {
                $dom = strtolower(trim($mb['dominio_oficial'] ?? ''));
                if ($dom === '') continue;
                $trustedDomains[] = $dom;
                $brandsMap[$dom] = $mb['nombre'] ?? $dom;
                if (!empty($mb['dominios_secundarios']) && is_array($mb['dominios_secundarios'])) {
                    foreach ($mb['dominios_secundarios'] as $sdom) {
                        $sd = strtolower(trim($sdom));
                        if ($sd !== '') {
                            $trustedDomains[] = $sd;
                            $brandsMap[$sd] = $mb['nombre'] ?? $dom;
                        }
                    }
                }
            }
        }

        if (!empty($json['dominios_maliciosos'])) {
            foreach ($json['dominios_maliciosos'] as $mal) {
                $mDom = strtolower(trim($mal['dominio'] ?? ''));
                if ($mDom !== '') {
                    $malicious[$mDom] = [
                        'dominio' => $mDom,
                        'entidad_suplantada' => $mal['entidad_suplantada'] ?? 'Marca Oficial',
                        'motivo' => $mal['motivo'] ?? 'Phishing / Suplantación'
                    ];
                }
            }
        }

        // Enriquecer en vivo desde MySQL si está disponible
        if ($pdo) {
            self::ensureDatabaseSchema($pdo);
            try {
                $rows = $pdo->query("SELECT nombre, dominio_oficial, dominios_secundarios FROM `marcas_blancas` WHERE activo = 1")->fetchAll(PDO::FETCH_ASSOC);
                foreach ($rows as $r) {
                    $dom = strtolower(trim($r['dominio_oficial']));
                    if ($dom !== '') {
                        $trustedDomains[] = $dom;
                        $brandsMap[$dom] = $r['nombre'];
                        $secArr = json_decode($r['dominios_secundarios'] ?? '[]', true);
                        if (is_array($secArr)) {
                            foreach ($secArr as $sd) {
                                $sd = strtolower(trim((string)$sd));
                                if ($sd !== '') {
                                    $trustedDomains[] = $sd;
                                    $brandsMap[$sd] = $r['nombre'];
                                }
                            }
                        }
                    }
                }

                $espRows = $pdo->query("SELECT dominio FROM `esps_autorizados`")->fetchAll(PDO::FETCH_COLUMN);
                if (!empty($espRows)) {
                    $esps = array_merge($esps, array_map('strtolower', $espRows));
                }

                $dispRows = $pdo->query("SELECT dominio FROM `dominios_desechables`")->fetchAll(PDO::FETCH_COLUMN);
                if (!empty($dispRows)) {
                    $disposable = array_merge($disposable, array_map('strtolower', $dispRows));
                }

                $malRows = $pdo->query("SELECT dominio, motivo FROM `dominios_bloqueados`")->fetchAll(PDO::FETCH_ASSOC);
                foreach ($malRows as $mr) {
                    $mDom = strtolower(trim($mr['dominio']));
                    if ($mDom !== '' && !isset($malicious[$mDom])) {
                        $malicious[$mDom] = [
                            'dominio' => $mDom,
                            'entidad_suplantada' => 'Threat Intel DB',
                            'motivo' => $mr['motivo']
                        ];
                    }
                }
            } catch (Exception $e) {}
        }

        self::$cache = [
            'trusted_domains' => array_values(array_unique(array_filter($trustedDomains))),
            'brands_map'      => $brandsMap,
            'esps'            => array_values(array_unique(array_filter(array_map('strtolower', $esps)))),
            'disposable'      => array_values(array_unique(array_filter(array_map('strtolower', $disposable)))),
            'malicious'       => $malicious,
            'risky_tlds'      => $riskyTlds,
        ];

        return self::$cache;
    }

    public static function cleanDomain(string $domain): string
    {
        $domain = strtolower(trim($domain));
        $domain = preg_replace('~^https?://~i', '', $domain);
        $domain = explode('/', $domain)[0];
        $domain = explode(':', $domain)[0];
        return trim($domain, " \t\n\r\0\x0B<>\"'.");
    }

    public static function isTrustedDomain(string $domain, ?PDO $pdo = null): bool
    {
        $domain = self::cleanDomain($domain);
        if ($domain === '') return false;

        if (str_ends_with($domain, '.edu.co') || str_ends_with($domain, '.gov.co') || str_ends_with($domain, '.mil.co')) {
            return true;
        }

        $intel = self::load($pdo);
        foreach ($intel['trusted_domains'] as $td) {
            if ($domain === $td || str_ends_with($domain, '.' . $td)) {
                return true;
            }
        }
        return false;
    }

    public static function isAuthorizedEsp(string $domain, ?PDO $pdo = null): bool
    {
        $domain = self::cleanDomain($domain);
        if ($domain === '') return false;
        $intel = self::load($pdo);
        foreach ($intel['esps'] as $esp) {
            if ($domain === $esp || str_ends_with($domain, '.' . $esp)) {
                return true;
            }
        }
        return false;
    }

    public static function isDisposableDomain(string $domain, ?PDO $pdo = null): bool
    {
        $domain = self::cleanDomain($domain);
        if ($domain === '') return false;
        $intel = self::load($pdo);
        foreach ($intel['disposable'] as $disp) {
            if ($domain === $disp || str_ends_with($domain, '.' . $disp)) {
                return true;
            }
        }
        return false;
    }

    public static function checkBlacklist(string $domain, string $sender = '', ?PDO $pdo = null): ?array
    {
        $domain = self::cleanDomain($domain);
        if ($domain === '') return null;
        $intel = self::load($pdo);
        foreach ($intel['malicious'] as $mDom => $info) {
            if ($domain === $mDom || str_ends_with($domain, '.' . $mDom) || ($sender !== '' && stripos($sender, $mDom) !== false)) {
                return $info;
            }
        }
        return null;
    }

    public static function isHighRiskTld(string $domain, ?PDO $pdo = null): bool
    {
        $domain = self::cleanDomain($domain);
        if ($domain === '') return false;
        $intel = self::load($pdo);
        foreach ($intel['risky_tlds'] as $tld) {
            if (str_ends_with($domain, $tld)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Autoaprendizaje: registra retroalimentación en MySQL + JSON + Dataset ML
     */
    public static function recordFeedback(string $sender, string $subject, string $body, string $label, ?PDO $pdo = null): array
    {
        $label = ($label === 'phishing') ? 'phishing' : 'legitimo';
        $domain = '';
        if (preg_match('/@([a-z0-9.-]+)/i', $sender, $m)) {
            $domain = self::cleanDomain($m[1]);
        }

        if ($pdo) {
            self::ensureDatabaseSchema($pdo);
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO `ml_feedback_corpus` (`remitente`, `dominio`, `asunto`, `cuerpo`, `etiqueta`, `origen`)
                    VALUES (?, ?, ?, ?, ?, 'user_feedback')
                ");
                $stmt->execute([$sender, $domain, $subject, $body, $label]);

                if ($domain !== '') {
                    if ($label === 'legitimo') {
                        $stmtB = $pdo->prepare("
                            INSERT INTO `marcas_blancas` (`nombre`, `dominio_oficial`, `dominios_secundarios`, `activo`)
                            VALUES (?, ?, '[]', 1)
                            ON DUPLICATE KEY UPDATE `activo` = 1
                        ");
                        $stmtB->execute([ucfirst(explode('.', $domain)[0]), $domain]);
                        $pdo->prepare("DELETE FROM `dominios_bloqueados` WHERE `dominio` = ?")->execute([$domain]);
                    } else {
                        $stmtM = $pdo->prepare("
                            INSERT IGNORE INTO `dominios_bloqueados` (`dominio`, `motivo`)
                            VALUES (?, ?)
                        ");
                        $stmtM->execute([$domain, 'Reportado como phishing mediante retroalimentación pericial']);
                    }
                }
            } catch (Exception $e) {}
        }

        // Sincronizar con threat_intelligence_global.json
        if ($domain !== '') {
            $json = self::loadJsonRaw();
            if ($label === 'legitimo') {
                $exists = false;
                foreach ($json['marcas_blancas'] ?? [] as $mb) {
                    if (strtolower($mb['dominio_oficial'] ?? '') === $domain) {
                        $exists = true;
                        break;
                    }
                }
                if (!$exists) {
                    $json['marcas_blancas'][] = [
                        'nombre' => ucfirst(explode('.', $domain)[0]),
                        'dominio_oficial' => $domain,
                        'dominios_secundarios' => [],
                        'categoria' => 'Aprendizaje Automático Verificado'
                    ];
                }
            } else {
                $exists = false;
                foreach ($json['dominios_maliciosos'] ?? [] as $mal) {
                    if (strtolower($mal['dominio'] ?? '') === $domain) {
                        $exists = true;
                        break;
                    }
                }
                if (!$exists) {
                    $json['dominios_maliciosos'][] = [
                        'dominio' => $domain,
                        'entidad_suplantada' => 'Auto-aprendizaje SOC',
                        'motivo' => 'Reportado como amenaza confirmada'
                    ];
                }
            }
            @file_put_contents(self::getJsonPath(), json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            self::$cache = null; // Invalidar cache
        }

        return [
            'success' => true,
            'domain'  => $domain,
            'label'   => $label
        ];
    }

    /**
     * Sincroniza la lista pública de dominios desechables de GitHub hacia MySQL y JSON
     */
    public static function syncDisposableFromGithub(?PDO $pdo = null): array
    {
        $url = 'https://raw.githubusercontent.com/disposable/disposable-email-domains/master/domains.txt';
        $ctx = stream_context_create(['http' => ['timeout' => 6, 'user_agent' => 'VeritasWeb-SOC/3.0']]);
        $raw = @file_get_contents($url, false, $ctx);

        if (!$raw) {
            return ['success' => false, 'message' => 'No se pudo conectar con GitHub (modo offline); usando base local integrada.'];
        }

        $lines = array_filter(array_map('trim', explode("\n", $raw)));
        $sample = array_slice($lines, 0, 500); // Primeros 500 para rendimiento inmediato en JSON/DB

        if ($pdo) {
            self::ensureDatabaseSchema($pdo);
            try {
                $stmt = $pdo->prepare("INSERT IGNORE INTO `dominios_desechables` (`dominio`, `fuente`) VALUES (?, 'github_live')");
                foreach ($sample as $dom) {
                    if (filter_var('test@' . $dom, FILTER_VALIDATE_EMAIL)) {
                        $stmt->execute([strtolower($dom)]);
                    }
                }
            } catch (Exception $e) {}
        }

        $json = self::loadJsonRaw();
        $merged = array_values(array_unique(array_merge($json['dominios_desechables'] ?? [], array_map('strtolower', $sample))));
        $json['dominios_desechables'] = $merged;
        $json['actualizado'] = date('Y-m-d');
        @file_put_contents(self::getJsonPath(), json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        self::$cache = null;

        return [
            'success' => true,
            'synced_count' => count($sample),
            'total_disposable' => count($merged)
        ];
    }
}
