<?php
/**
 * Motor Forense Automatizado - Veritas Web
 * Analiza dominios en tiempo real antes de bloquearlos combinando:
 * - DNS e IP/Hosting
 - SSL/TLS Certificate
 - RDAP/WHOIS Historial
 - Diseño y estructura DOM/HTML
 * 
 * SIN datos falsos, SIN emojis, SOLO consultas reales.
 */

namespace VeritasWeb\Security\PhishingDetection;

use PDO;
use Exception;

require_once __DIR__ . '/ThreatIntelligenceService.php';
require_once __DIR__ . '/HomoglyphDetector.php';
require_once __DIR__ . '/DomainForensicsService.php';

/**
 * Resultados del análisis forense completado
 */
class ForensicEngineResult {
    public int $overallScore;     // 0-100, mayor = más riesgo
    public bool $isMalicious;     // true si es claramente malicioso
    public bool $isLegitimate;  // true si es consolidado legítimo
    public string $verdict;     // "malicioso", "legitimo", "indeterminado"
    public string $reason;      // Explicación detallada
    public array $dnsData;      // Registros DNS
    public array $sslData;      // Datos del certificado
    public array $rdapData;     // Datos RDAP/WHOIS
    public array $domAnalysis;  // Análisis DOM/HTML
    public bool $needsRetrain;  // Si hay que disparar reentrenamiento
    public string $victim = ''; // Marca o entidad suplantada si aplica
}

/**
 * Motor Forense Automatizado
 * Realiza análisis completo de un dominio antes de bloquearlo
 */
class ForensicEngine {
    
    /** @var PDO */
    private ?PDO $pdo = null;
    
    /** @var array Configuración de dominios seguros conocidos */
    private array $knownSafeBrands = [];
    
    public function __construct(?PDO $pdo = null) {
        $this->pdo = $pdo;
        $this->knownSafeBrands = $this->loadKnownSafeBrands();
    }
    
    /**
     * Carga marcas conocidas de threat_intelligence_global.json
     */
    private function loadKnownSafeBrands(): array {
        $path = __DIR__ . '/../../config/threat_intelligence_global.json';
        if (!file_exists($path)) return [];
        $data = json_decode(file_get_contents($path), true);
        $brands = [];
        foreach ($data['marcas_blancas'] ?? [] as $brand) {
            foreach ($brand['dominio_oficial'] ?? [] as $domain) {
                $brands[strtolower($domain)] = true;
            }
            foreach ($brand['dominios_secundarios'] ?? [] as $domain) {
                $brands[strtolower($domain)] = true;
            }
        }
        return $brands;
    }
    
    /**
     * análisis forense completo de un dominio
     */
    public function analyzeDomain(string $domain, string $fullUrl = ''): ForensicEngineResult {
        $result = new ForensicEngineResult();
        $result->overallScore = 0;
        $result->isMalicious = false;
        $result->isLegitimate = false;
        $result->verdict = 'indeterminado';
        $result->reason = '';
        $result->dnsData = [];
        $result->sslData = [];
        $result->rdapData = [];
        $result->domAnalysis = [];
        $result->needsRetrain = false;
        
        // Limpiar dominio
        $domain = trim($domain);
        if (empty($domain)) {
            $result->overallScore = 100;
            $result->victim = 'dominio vacío';
            return $result;
        }
        
        $lowerDomain = strtolower($domain);
        
        // 1. ANÁLISIS DNS e IP/Hosting
        $this->analyzeDns($lowerDomain, $result);
        
        // 2. ANÁLISIS SSL/TLS Certificate
        $this->analyzeSsl($lowerDomain, $result, $fullUrl);
        
        // 3. HISTORIAL RDAP/WHOIS
        $this->analyzeRdap($lowerDomain, $result);
        
        // 4. ANÁLISIS DOM/HTML
        $this->analyzeDom($fullUrl, $result);
        
        // 5. Determinar veredicto final
        $this->determineVerdict($result);
        
        return $result;
    }
    
    /**
     * 1. DNS e IP/Hosting
     */
    private function analyzeDns(string $domain, ForensicEngineResult &$result): void {
        $result->dnsData = [];
        
        // Registros A
        $aIp = @gethostbyname($domain);
        if ($aIp && $aIp !== $domain && filter_var($aIp, FILTER_VALIDATE_IP)) {
            $result->dnsData['a_ip'] = $aIp;
            $result->dnsData['a_resolved'] = true;
        } else {
            $result->dnsData['a_resolved'] = false;
            $result->dnsData['a_ip'] = 'No resuelta';
        }
        
        // Registros MX
        try {
            $mxRecords = @dns_get_record($domain, DNS_MX);
            $result->dnsData['mx'] = is_array($mxRecords) ? $mxRecords : [];
            $result->dnsData['mx_count'] = count($result->dnsData['mx']);
        } catch (\Throwable $e) {
            $result->dnsData['mx'] = [];
            $result->dnsData['mx_count'] = 0;
        }
        
        // Registros TXT (SPF/DMARC)
        try {
            $txtRecords = @dns_get_record($domain, DNS_TXT);
            $result->dnsData['txt'] = is_array($txtRecords) ? $txtRecords : [];
        } catch (\Throwable $e) {
            $result->dnsData['txt'] = [];
        }
        
        // Detector de IP directa (no detrás de CDN/anónimo)
        if (!empty($result->dnsData['a_ip']) && $result->dnsData['a_ip'] !== 'No resuelta') {
            // IP privadas/no publicas son sospechosas para phishing
            if (filter_var($result->dnsData['a_ip'], FILTER_VALIDATE_IP)) {
                // Verificar si es rango privado
                $privateRanges = [
                    '10.0.0.0/8',
                    '172.16.0.0/12', 
                    '192.168.0.0/16',
                    '169.254.0.0/16'
                ];
                $isPrivate = false;
                foreach ($privateRanges as $range) {
                    list($start, $end) = explode('/', $range);
                    // Simplified check - if first octet matches private ranges
                    $firstOctet = intval(explode('.', $result->dnsData['a_ip'])[0]);
                    if (($firstOctet === 10) || ($firstOctet >= 172 && $firstOctet <= 162) || ($firstOctet === 192 && intval(explode('.', $result->dnsData['a_ip'])[1]) === 168)) {
                        $isPrivate = true;
                    }
                }
                if ($isPrivate) {
                    $result->dnsData['ip_tipo'] = 'IP privada/directa - hosting propio o datacenter';
                    $result->overallScore += 20;
                } else {
                    $result->dnsData['ip_tipo'] = 'IP pública normal';
                }
            }
        }
        
        // Detectar hosting conocido vs anómalo
        if (!empty($result->dnsData['a_ip']) && $result->dnsData['a_ip'] !== 'No resuelta') {
            // Verificar contra IPs de hosting conocidas (lista simplificada)
            $knownHostingPrefixes = ['104.', '107.', '162.', '185.', '198.'];
            foreach ($knownHostingPrefixes as $prefix) {
                if (str_starts_with($result->dnsData['a_ip'], $prefix)) {
                    $result->dnsData['hosting_tipo'] = 'Hosting conocido (CDN/proveedor)';
                    break;
                }
            }
            if (!isset($result->dnsData['hosting_tipo'])) {
                $result->dnsData['hosting_tipo'] = 'IP directa - hosting propio o sospechoso';
                $result->overallScore += 15;
            }
        }
    }
    
    /**
     * 2. SSL/TLS Certificate Analysis (rápido, <= 2s, sin bloqueo SMTP)
     */
    private function analyzeSsl(string $domain, ForensicEngineResult &$result, string $fullUrl = ''): void {
        $intel = DomainForensicsService::investigate($domain, true);
        $ssl = $intel['ssl'] ?? [];
        $result->sslData = $ssl;

        $isValid = !empty($ssl['present']) && empty($ssl['is_expired']) && empty($ssl['is_self_signed']);
        $result->sslData['isValid'] = $isValid;

        if ($isValid) {
            $result->overallScore -= 10;
        } else {
            $result->overallScore += 25;
            $result->sslData['reason'] = !empty($ssl['is_expired'])
                ? 'Certificado SSL/TLS expirado'
                : (!empty($ssl['is_self_signed']) ? 'Certificado SSL/TLS autofirmado' : 'Sin certificado SSL/TLS válido');
        }
    }
    
    /**
     * 3. Historial RDAP/WHOIS (rápido con caché de 6h y timeout <= 2s)
     */
    private function analyzeRdap(string $domain, ForensicEngineResult &$result): void {
        $intel = DomainForensicsService::investigate($domain, true);
        $rdap = $intel['rdap'] ?? [];
        $result->rdapData = $rdap;
        $result->rdapData['success'] = !empty($rdap['created_at']);

        if (isset($rdap['age_days']) && $rdap['age_days'] !== null) {
            if ($rdap['age_days'] < 30) {
                $result->overallScore += 28;
                $result->rdapData['isNew'] = true;
            } elseif ($rdap['age_days'] >= 365) {
                $result->overallScore -= 10;
            }
        }
    }
    
    /**
     * 4. Análisis DOM/HTML
     */
    private function analyzeDom(string $fullUrl, ForensicEngineResult &$result): void {
        $result->domAnalysis = [];
        
        if (empty($fullUrl)) {
            $result->domAnalysis['no_url'] = true;
            $result->overallScore += 20;
            return;
        }
        
        // Parsear el host del URL
        $host = parse_url($fullUrl, PHP_URL_HOST);
        if (empty($host)) return;
        
        $lowerHost = strtolower($host);
        
        // Verificar si el host usa marca conocida pero en dominio ajeno
        foreach ($this->knownSafeBrands as $safeBrand => $unused) {
            // Verificar si el dominio contiene la marca pero no es el dominio oficial
            if (str_contains($lowerHost, $safeBrand) && $lowerHost !== $safeBrand) {
                $result->domAnalysis['brand_in_subdomain'] = true;
                $result->overallScore += 25; // Marca en dominio ajeno = suplantación
                $result->domAnalysis['reason'] = "Marca '" . $safeBrand . "' detectada en dominio no oficial: $host";
                return; // Ya encontramos suplantación mayor
            }
        }
        
        // Verificar patrones de phishing en la estructura
        // Patrones comunes: formas de login, formas de tarjeta, ofuscación
        $result->domAnalysis['has_form'] = false;
        $result->domAnalysis['has_login_form'] = false;
        $result->domAnalysis['has_payment_form'] = false;
        $result->domAnalysis['external_scripts'] = [];
        $result->domAnalysis['logo_mismatch'] = false;
        
        // Nota: El análisis DOM completo requeriría la extensión PHP domdocument
        // cargando el HTML real. Por ahora, marcamos para análisis futuro.
        $result->domAnalysis['analysis_note'] = 'Análisis DOM requiere HTML real de la página visitada por la extensión Veritas Shield';
        
        // Factores de riesgo basados en el host solo
        // Dominios con guiones múltiples son más sospechosos
        $hostnameParts = explode('.', $lowerHost);
        $domainPart = $hostnameParts[count($hostnameParts) - 2] ?? '';
        if (strpos($domainPart, '-') !== false) {
            $result->overallScore += 10;
            $result->domAnalysis['hyphenated_domain'] = true;
        }
        
        // TLDs de riesgo ya fueron analizados en el DNS, pero sumamos un poco más
        $highRiskTlds = ['.xyz', '.top', '.club', '.pw', '.gq', '.ml', '.ga', '.cf'];
        foreach ($highRiskTlds as $tld) {
            if (str_ends_with($lowerHost, $tld)) {
                $result->overallScore += 5;
                break;
            }
        }
    }
    
    /**
     * 5. Determinar veredicto final basado en todos los análisis
     */
    private function determineVerdict(ForensicEngineResult &$result): void {
        $score = $result->overallScore;
        
        // Ajustes finales
        
        // Si tiene SSL válido y dominio antiguo, reducir riesgo
        if (isset($result->sslData['isValid']) && $result->sslData['isValid'] 
            && isset($result->sslData['certAgeDays']) && $result->sslData['certAgeDays'] > 90) {
            $score -= 15;
        }
        
        // Si tiene marca en dominio ajeno = suplantación confirmada
        if (isset($result->domAnalysis['brand_in_subdomain'])) {
            $score += 30; // Already added above, but ensure final score
        }
        
        // IP directa/anónima
        if (isset($result->dnsData['ip_tipo']) && str_contains($result->dnsData['ip_tipo'], 'privada')) {
            $score += 10;
        }
        
        // Sin SSL = alto riesgo
        if (!isset($result->sslData['isValid']) || !$result->sslData['isValid']) {
            $score += 20; // Already added in analyzeSsl, but ensure
        }
        
        // Asignar veredicto final
        if ($score >= 80) {
            $result->victim = 'malicioso';
            $result->isMalicious = true;
            $result->isLegitimate = false;
            $result->verdict = 'malicioso';
            $result->reason = "Dominio con puntuación de riesgo {$score}/100: " . $this->getRiskReasons($result);
            $result->needsRetrain = true;
        } elseif ($score <= 30) {
            $result->victim = 'legitimo';
            $result->isMalicious = false;
            $result->isLegitimate = true;
            $result->verdict = 'legitimo';
            $result->reason = "Dominio consolidado legítimo ({$score}/100): SSL válido, dominio con historial, sin patrones de phishing detectados";
            $result->needsRetrain = false;
        } else {
            $result->victim = 'indeterminado';
            $result->isMalicious = false;
            $result->isLegitimate = false;
            $result->verdict = 'indeterminado';
            $result->reason = "Dominio con puntuación media {$score}/100: análisis mixto, requiere observación continua";
            $result->needsRetrain = false;
        }
    }
    
    /**
     * Obtener razones del riesgo formateadas
     */
    private function getRiskReasons(ForensicEngineResult $result): string {
        $reasons = [];
        
        if (!isset($result->sslData['isValid']) || !$result->sslData['isValid']) {
            $reasons[] = "Sin certificado SSL/TLS válido";
        }
        if (isset($result->dnsData['ip_tipo']) && str_contains($result->dnsData['ip_tipo'], 'privada')) {
            $reasons[] = "IP directa/privada detectada";
        }
        if (isset($result->domAnalysis['brand_in_subdomain'])) {
            $reasons[] = "Marca en dominio no oficial (suplantación)";
        }
        if (isset($result->rdapData['success']) && !$result->rdapData['success']) {
            $reasons[] = "No se pudo consultar historial RDAP";
        }
        
        return implode(', ', $reasons);
    }
    
    /**
     * Guardar resultado en BD y JSON para retroalimentación
     */
    public function saveFeedback(string $domain, ForensicEngineResult $result, string $source = 'forensic_engine', string $userId = ''): bool {
        if (!$this->pdo) return false;
        
        try {
            $radicado = 'FW-' . date('Y') . '-' . rand(1000, 9999);
            $ip = @gethostbyname($domain);
            if ($ip === $domain || !filter_var($ip, FILTER_VALIDATE_IP)) {
                $ip = 'No resuelta';
            }
            
            $stmt = $this->pdo->prepare("
                INSERT INTO ml_feedback_corpus (remitente, dominio, asunto, cuerpo, etiqueta, origen, creado_en)
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");
            
            $etiqueta = 'legitimo';
            if ($result->isMalicious) {
                $etiqueta = 'phishing';
            } elseif ($result->isLegitimate) {
                $etiqueta = 'legitimo';
            }
            
            $asunto = "Análisis forense: {$result->verdict}";
            $cuerpo = "Dominio: {$domain}\nVeredicto: {$result->verdict}\nPuntuación: {$result->overallScore}/100\nRazones: {$result->reason}\n\n";
            $cuerpo .= "DNS: " . json_encode($result->dnsData) . "\n";
            $cuerpo .= "SSL: " . json_encode($result->sslData) . "\n";
            $cuerpo .= "RDAP: " . json_encode($result->rdapData) . "\n";
            $cuerpo .= "DOM: " . json_encode($result->domAnalysis) . "\n";
            
            $stmt->execute([
                'ForensicEngine',
                $domain,
                $asunto,
                $cuerpo,
                $etiqueta,
                $source
            ]);
            
            // También actualizar threat_intelligence_global.json
            $this->updateThreatIntelligence($domain, $etiqueta, $result);
            
            return true;
        } catch (Exception $e) {
            error_log("ForensicEngine saveFeedback error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Actualizar threat_intelligence_global.json
     */
    private function updateThreatIntelligence(string $domain, string $etiqueta, ForensicEngineResult $result): void {
        $path = __DIR__ . '/../config/threat_intelligence_global.json';
        if (!file_exists($path)) return;
        
        $data = json_decode(file_get_contents($path), true);
        if (!is_array($data)) return;
        
        // Agregar o actualizar en dominios_maliciosos o mantener como marca blanca
        $existing = array_column($data['dominios_maliciosos'] ?? [], 'dominio');
        
        if ($etiqueta === 'phishing' && !in_array($domain, $existing, true)) {
            $data['dominios_maliciosos'][] = [
                'dominio' => $domain,
                'entidad_suplantada' => 'Desconocida',
                'categoria' => 'Phishing Automatizado',
                'motivo' => "Análisis forense automatizado: {$result->reason}"
            ];
        } elseif ($etiqueta === 'legitimo') {
            $isTrusted = false;
            foreach ($data['marcas_blancas'] ?? [] as $brand) {
                $officialDomain = (string)($brand['dominio_oficial'] ?? '');
                if ($officialDomain !== '' && ($officialDomain === $domain || str_ends_with($domain, '.' . $officialDomain))) {
                    $isTrusted = true;
                    break;
                }
            }
            if (!$isTrusted) {
                $data['marcas_blancas'][] = [
                    'nombre' => $domain,
                    'dominio_oficial' => $domain,
                    'dominios_secundarios' => [],
                    'categoria' => 'Consolidado legítimo',
                    'palabras_clave_alerta' => 'seguro, verificado, consolidado'
                ];
            }
        }
        
        file_put_contents($path, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }
}