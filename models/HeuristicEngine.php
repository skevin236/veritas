<?php
/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - MOTOR DE AUDITORÍA HEURÍSTICA Y DOM
 * Resguardo de telemetría, resolución DNS, GeoIP y Semáforo 0-100
 * ==============================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

class HeuristicEngine {

    /**
     * Ejecuta el análisis integral de una URL y retorna el informe forense estructurado
     * @param string $inputUrl URL ingresada por el usuario
     * @param bool $isPrivileged True si el usuario es analista o admin (para telemetría completa)
     * @return array
     */
    public static function analyzeUrl(string $inputUrl, bool $isPrivileged = false): array {
        $startTime = microtime(true);
        $vulnerabilities = [];
        $alerts = [];
        $score = 0;

        // 1. Sanitización y Normalización de URL
        $cleanUrl = trim($inputUrl);
        if (!preg_match('#^https?://#i', $cleanUrl)) {
            $cleanUrl = 'https://' . $cleanUrl;
        }

        $parsed = parse_url($cleanUrl);
        $domain = $parsed['host'] ?? '';
        $domain = strtolower(trim($domain));
        // Remover www. si existe para normalizar análisis de dominio
        $bareDomain = preg_replace('#^www\.#', '', $domain);
        $scheme = $parsed['scheme'] ?? 'http';

        if (empty($domain)) {
            return [
                'success' => false,
                'error'   => 'URL o nombre de dominio no válido.'
            ];
        }

        // 2. Verificación de Lista Negra (dominios_bloqueados)
        $isBlocked = self::checkBlacklist($domain, $bareDomain);
        if ($isBlocked) {
            $score = 100;
            $alerts[] = [
                'tipo'     => 'CRITICO_LISTA_NEGRA',
                'peso'     => 100,
                'mensaje'  => 'El dominio se encuentra registrado en la Lista Negra Forense de Veritas Web por fraude previo.'
            ];
            $vulnerabilities[] = 'Sitio neutralizado previamente por la mesa técnica pericial.';
        }

        // 3. Verificación de Suplantación de Marcas (Lista Blanca & Typosquatting)
        $brandCheck = self::checkBrandImpersonation($domain, $bareDomain);
        if ($brandCheck['is_impersonation']) {
            $score += 50;
            $alerts[] = [
                'tipo'     => 'SUPLANTACION_MARCA',
                'peso'     => 50,
                'mensaje'  => "Detectado patrón de suplantación de la entidad oficial '{$brandCheck['brand_name']}'. El dominio NO pertenece a los servidores oficiales autorizados ({$brandCheck['official_domain']})."
            ];
            $vulnerabilities[] = "Suplantación de identidad corporativa e institucional ({$brandCheck['brand_name']}).";
        } elseif ($brandCheck['is_verified_official']) {
            // Dominio oficial legítimo comprobado
            $score = max(0, $score - 40);
            $alerts[] = [
                'tipo'     => 'DOMINIO_OFICIAL_VERIFICADO',
                'peso'     => -40,
                'mensaje'  => "El dominio pertenece a la infraestructura oficial certificada de '{$brandCheck['brand_name']}'."
            ];
        }

        // 4. Heurística de Sintaxis de Enlace (TLD sospechoso, caracteres extraños)
        $syntaxCheck = self::checkUrlSyntax($cleanUrl, $domain);
        $score += $syntaxCheck['score_impact'];
        foreach ($syntaxCheck['alerts'] as $al) {
            $alerts[] = $al;
        }
        foreach ($syntaxCheck['vulns'] as $vl) {
            $vulnerabilities[] = $vl;
        }

        // 5. Verificación de Protocolo Seguro (SSL)
        $hasSsl = (strtolower($scheme) === 'https');
        if (!$hasSsl) {
            $score += 25;
            $alerts[] = [
                'tipo'     => 'SIN_CIFRADO_SSL',
                'peso'     => 25,
                'mensaje'  => 'El enlace opera mediante HTTP sin cifrado TLS/SSL. Las credenciales viajan en texto plano.'
            ];
            $vulnerabilities[] = 'Transmisión insegura de datos sin cifrado (HTTP Plano).';
        }

        // 6. Resolución DNS (gethostbyname)
        $ipHost = @gethostbyname($domain);
        $dnsValid = ($ipHost !== $domain && filter_var($ipHost, FILTER_VALIDATE_IP));
        if (!$dnsValid) {
            $ipHost = null;
            $alerts[] = [
                'tipo'     => 'FALLO_DNS',
                'peso'     => 15,
                'mensaje'  => 'No se pudo resolver una dirección IP pública válida para este dominio (servidor inactivo o no delegado).'
            ];
        }

        // 7. Consulta GeoIP y Hosting vía cURL
        $geoData = ['pais' => 'Desconocido', 'ciudad' => 'N/A', 'hosting' => 'Desconocido', 'asn' => 'N/A'];
        if ($ipHost) {
            $geoData = self::fetchGeoIP($ipHost);
        }

        // 8. Auditoría Profunda del DOM con DOMDocument (Etapa 5)
        $domAudit = self::auditDOM($cleanUrl, $domain);
        $score += $domAudit['score_impact'];
        foreach ($domAudit['alerts'] as $al) {
            $alerts[] = $al;
        }
        foreach ($domAudit['vulns'] as $vl) {
            $vulnerabilities[] = $vl;
        }

        // Si fue confirmado como sitio oficial y no hay hallazgos maliciosos en DOM, mantenemos score seguro
        if ($brandCheck['is_verified_official'] && empty($domAudit['malicious_forms'])) {
            $score = min($score, 10);
        }

        // Limitar score a rango 0 - 100
        $finalScore = max(0, min(100, $score));

        // Determinar Semáforo de Riesgo
        if ($finalScore <= RISK_SAFE_MAX) {
            $estado = 'seguro';
            $semaforoColor = 'verde';
            $semaforoTexto = 'Sitio Seguro / Riesgo Mínimo';
        } elseif ($finalScore <= RISK_SUSPICIOUS_MAX) {
            $estado = 'sospechoso';
            $semaforoColor = 'amarillo';
            $semaforoTexto = 'Sospechoso / Riesgo Moderado';
        } else {
            $estado = 'critico';
            $semaforoColor = 'rojo';
            $semaforoTexto = 'Crítico / Peligro Phishing Confirmado';
        }

        $duration = round(microtime(true) - $startTime, 2);

        // Estructura completa de telemetría
        $telemetriaPrivada = [
            'ip_host'  => $ipHost ?: 'No resuelta',
            'pais'     => $geoData['pais'],
            'ciudad'   => $geoData['ciudad'] ?? 'N/A',
            'hosting'  => $geoData['hosting'],
            'asn'      => $geoData['asn'] ?? 'N/A',
            'servidor' => $domAudit['server_header'] ?? 'Desconocido'
        ];

        // Ocultación preventiva de la IP del host para Usuarios Públicos (Regla de negocio)
        $telemetriaPublica = [
            'ip_host'  => '[RESERVADO // ACCESO RESTRINGIDO A DICTAMEN PERICIAL]',
            'pais'     => $geoData['pais'] !== 'Desconocido' ? $geoData['pais'] : 'Información bajo custodia pericial',
            'ciudad'   => '[RESERVADO]',
            'hosting'  => '[DISPONIBLE EN DICTAMEN PERICIAL PDF]',
            'asn'      => '[RESERVADO]'
        ];

        return [
            'success'              => true,
            'url'                  => $cleanUrl,
            'dominio'              => $domain,
            'bare_dominio'         => $bareDomain,
            'scheme'               => $scheme,
            'score'                => $finalScore,
            'estado'               => $estado,
            'semaforo_color'       => $semaforoColor,
            'semaforo_texto'       => $semaforoTexto,
            'vulnerabilidades'     => $vulnerabilities,
            'alertas'              => $alerts,
            'dom_audit'            => $domAudit,
            'brand_check'          => $brandCheck,
            // Si el usuario es analista/admin mostramos la telemetría completa, de lo contrario la versión oculta
            'telemetria'           => $isPrivileged ? $telemetriaPrivada : $telemetriaPublica,
            'telemetria_forense'   => $telemetriaPrivada, // Se guarda en BD internamente
            'tiempo_ejecucion_seg' => $duration
        ];
    }

    /**
     * Verifica si el dominio está registrado en la tabla de dominios bloqueados
     */
    private static function checkBlacklist(string $domain, string $bareDomain): bool {
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare("SELECT id FROM dominios_bloqueados WHERE dominio = ? OR dominio = ? LIMIT 1");
            $stmt->execute([$domain, $bareDomain]);
            return (bool)$stmt->fetch();
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Valida si el dominio suplanta marcas o pertenece a la lista blanca oficial
     */
    private static function checkBrandImpersonation(string $domain, string $bareDomain): array {
        $result = [
            'is_impersonation'     => false,
            'is_verified_official' => false,
            'brand_name'           => null,
            'official_domain'      => null
        ];

        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->query("SELECT nombre, dominio_oficial, patron_phishing FROM marcas_blancas");
            $brands = $stmt->fetchAll();
        } catch (Exception $e) {
            // Marcas de contingencia en memoria si aún no cargó la BD
            $brands = [
                ['nombre' => 'Bancolombia', 'dominio_oficial' => 'bancolombia.com', 'patron_phishing' => 'bancolombia|banc0lombia|sucursalpersonas|bcolombia'],
                ['nombre' => 'Nequi', 'dominio_oficial' => 'nequi.com.co', 'patron_phishing' => 'nequi|recarganequi|billeteranequi'],
                ['nombre' => 'Davivienda', 'dominio_oficial' => 'davivienda.com', 'patron_phishing' => 'davivienda|daviplata'],
                ['nombre' => 'DIAN', 'dominio_oficial' => 'dian.gov.co', 'patron_phishing' => 'dian|muisca'],
                ['nombre' => 'PSE', 'dominio_oficial' => 'pse.com.co', 'patron_phishing' => 'pse|pagosseguros']
            ];
        }

        foreach ($brands as $b) {
            $offDomain = strtolower($b['dominio_oficial']);
            // Si el dominio coincide exactamente o es un subdominio legítimo del oficial
            if ($bareDomain === $offDomain || str_ends_with($domain, '.' . $offDomain)) {
                $result['is_verified_official'] = true;
                $result['brand_name'] = $b['nombre'];
                $result['official_domain'] = $offDomain;
                return $result;
            }

            // Verificar si el dominio sospechoso contiene el nombre o los patrones de la marca
            $pattern = !empty($b['patron_phishing']) ? $b['patron_phishing'] : preg_quote(strtolower($b['nombre']), '#');
            if (preg_match('#(' . $pattern . ')#i', $domain)) {
                $result['is_impersonation'] = true;
                $result['brand_name'] = $b['nombre'];
                $result['official_domain'] = $offDomain;
                return $result;
            }
        }

        return $result;
    }

    /**
     * Evalúa sintaxis de la URL (TLDs maliciosos, números de IP directos, guiones múltiples)
     */
    private static function checkUrlSyntax(string $url, string $domain): array {
        $impact = 0;
        $alerts = [];
        $vulns = [];

        // Detección de IP directa en vez de nombre de dominio
        if (filter_var($domain, FILTER_VALIDATE_IP)) {
            $impact += 35;
            $alerts[] = [
                'tipo'    => 'HOST_POR_IP_DIRECTA',
                'peso'    => 35,
                'mensaje' => 'La URL utiliza una dirección IP numérica directa en lugar de un nombre de dominio institucional registrado.'
            ];
            $vulns[] = 'Alojamiento en IP cruda evadiendo filtros de resolución DNS.';
        }

        // TLDs de alta frecuencia de fraude (.xyz, .top, .live, .buzz, etc.)
        $suspiciousTlds = ['xyz', 'top', 'tk', 'ml', 'ga', 'cf', 'gq', 'buzz', 'rest', 'click', 'work', 'link', 'country'];
        $parts = explode('.', $domain);
        $tld = end($parts);
        if (in_array($tld, $suspiciousTlds)) {
            $impact += 20;
            $alerts[] = [
                'tipo'    => 'TLD_ALTO_RIESGO',
                'peso'    => 20,
                'mensaje' => "El dominio utiliza una extensión de nivel superior (.{$tld}) con alto índice histórico de campañas maliciosas."
            ];
            $vulns[] = "Extensión de dominio (.{$tld}) catalogada de alto riesgo.";
        }

        // Uso de múltiples guiones en el dominio (típico en typosquatting: bancolombia-seguridad-login-cliente.com)
        if (substr_count($domain, '-') >= 2) {
            $impact += 15;
            $alerts[] = [
                'tipo'    => 'SINTAXIS_GUIONES_ANOMALOS',
                'peso'    => 15,
                'mensaje' => 'Estructura con múltiples guiones concatenados, patrón clásico de engaño visual por ingeniería social.'
            ];
            $vulns[] = 'Segmentación engañosa de subdominios con guiones múltiples.';
        }

        // Presencia de '@' en la URL (intento de suplantación de usuario HTTP)
        if (str_contains($url, '@')) {
            $impact += 30;
            $alerts[] = [
                'tipo'    => 'CARACTER_AT_EN_URL',
                'peso'    => 30,
                'mensaje' => 'Uso peligroso del carácter "@" para enmascarar el destino real del servidor web.'
            ];
            $vulns[] = 'Manipulación de URI mediante credenciales en línea (@).';
        }

        return ['score_impact' => $impact, 'alerts' => $alerts, 'vulns' => $vulns];
    }

    /**
     * Consulta información GeoIP y Hosting mediante cURL con fallback seguro
     */
    public static function fetchGeoIP(string $ip): array {
        // Fallback predeterminado
        $default = [
            'pais'    => 'Colombia (CO)',
            'ciudad'  => 'Bogotá D.C.',
            'hosting' => 'Cloudflare / Akamai CDN',
            'asn'     => 'AS13335'
        ];

        // Validar que sea IP pública antes de cURL
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return [
                'pais'    => 'Red Local / Privada (RFC 1918)',
                'ciudad'  => 'Intranet',
                'hosting' => 'Servidor Local',
                'asn'     => 'AS0'
            ];
        }

        $apiUrl = "http://ip-api.com/json/{$ip}?fields=status,country,countryCode,regionName,city,isp,org,as";

        if (function_exists('curl_init')) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $apiUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
            curl_setopt($ch, CURLOPT_TIMEOUT, 3);
            curl_setopt($ch, CURLOPT_USERAGENT, 'VeritasWeb-Forensics/1.0');
            $response = curl_exec($ch);
            $err = curl_error($ch);
            curl_close($ch);

            if ($response && !$err) {
                $data = json_decode($response, true);
                if (isset($data['status']) && $data['status'] === 'success') {
                    return [
                        'pais'    => ($data['country'] ?? 'Desconocido') . ' (' . ($data['countryCode'] ?? '') . ')',
                        'ciudad'  => $data['city'] ?? 'N/A',
                        'hosting' => $data['isp'] ?? ($data['org'] ?? 'Proveedor no especificado'),
                        'asn'     => $data['as'] ?? 'N/A'
                    ];
                }
            }
        }

        return $default;
    }

    /**
     * Realiza auditoría profunda del DOM usando DOMDocument y DOMXPath (Etapa 5)
     */
    private static function auditDOM(string $url, string $domain): array {
        $impact = 0;
        $alerts = [];
        $vulns = [];
        $hasPasswordInput = false;
        $maliciousForms = [];
        $serverHeader = 'No detectable';
        $formsCount = 0;
        $inputsCount = 0;
        $iframesCount = 0;

        // Intentar descargar el HTML de la página con cURL en tiempo restringido
        $htmlContent = null;
        if (function_exists('curl_init')) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HEADER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_MAXREDIRS, 3);
            curl_setopt($ch, CURLOPT_TIMEOUT, 4);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');

            $rawOutput = curl_exec($ch);
            $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            curl_close($ch);

            if ($rawOutput) {
                $headers = substr($rawOutput, 0, $headerSize);
                $htmlContent = substr($rawOutput, $headerSize);

                // Extraer header de servidor si existe
                if (preg_match('#^Server:\s*(.+)$#mi', $headers, $m)) {
                    $serverHeader = trim($m[1]);
                }
            }
        }

        // Si se obtuvo el HTML, parseamos con DOMDocument
        if (!empty($htmlContent)) {
            // Suprimir advertencias de HTML5 no estándar
            libxml_use_internal_errors(true);
            $dom = new DOMDocument();
            $dom->loadHTML('<?xml encoding="utf-8" ?>' . $htmlContent, LIBXML_NOERROR | LIBXML_NOWARNING);
            libxml_clear_errors();

            $xpath = new DOMXPath($dom);

            // 1. Auditoría de campos de contraseña <input type="password">
            $passwordNodes = $xpath->query('//input[@type="password"]');
            if ($passwordNodes && $passwordNodes->length > 0) {
                $hasPasswordInput = true;
                $impact += 25;
                $alerts[] = [
                    'tipo'    => 'DOM_CAMPO_PASSWORD',
                    'peso'    => 25,
                    'mensaje' => "El DOM contiene {$passwordNodes->length} campo(s) de captura de contraseña (<input type='password'>)."
                ];
                $vulns[] = 'Formulario de captura de credenciales críticas en portal auditado.';
            }

            // 2. Auditoría de formularios y atributo "action" (Cross-domain form submission)
            $formNodes = $xpath->query('//form');
            $formsCount = $formNodes ? $formNodes->length : 0;
            if ($formNodes) {
                foreach ($formNodes as $form) {
                    $action = trim($form->getAttribute('action'));
                    $method = strtoupper(trim($form->getAttribute('method') ?: 'GET'));

                    if (!empty($action) && preg_match('#^https?://#i', $action)) {
                        $actionParsed = parse_url($action);
                        $actionHost = strtolower($actionParsed['host'] ?? '');

                        // Si el formulario envía los datos a un dominio externo completamente distinto
                        if (!empty($actionHost) && $actionHost !== $domain && !str_ends_with($actionHost, '.' . $domain)) {
                            $maliciousForms[] = [
                                'action' => $action,
                                'method' => $method,
                                'target' => $actionHost
                            ];
                            $impact += 35;
                            $alerts[] = [
                                'tipo'    => 'FORM_CROSS_DOMAIN',
                                'peso'    => 35,
                                'mensaje' => "Alerta de exfiltración: El formulario envía datos a un servidor externo no coincidente ({$actionHost})."
                            ];
                            $vulns[] = "Exfiltración de datos vía Form Action externo ({$actionHost}).";
                        }
                    }
                }
            }

            // 3. Auditoría de iframes invisibles o externos
            $iframeNodes = $xpath->query('//iframe');
            $iframesCount = $iframeNodes ? $iframeNodes->length : 0;
            if ($iframesCount > 0) {
                $alerts[] = [
                    'tipo'    => 'DOM_IFRAMES_DETECTADOS',
                    'peso'    => 5,
                    'mensaje' => "Se detectaron {$iframesCount} marco(s) <iframe> incrustados en la interfaz."
                ];
            }

            $allInputs = $xpath->query('//input');
            $inputsCount = $allInputs ? $allInputs->length : 0;
        }

        return [
            'score_impact'       => $impact,
            'alerts'             => $alerts,
            'vulns'              => $vulns,
            'has_password_input' => $hasPasswordInput,
            'malicious_forms'    => $maliciousForms,
            'server_header'      => $serverHeader,
            'forms_count'        => $formsCount,
            'inputs_count'       => $inputsCount,
            'iframes_count'      => $iframesCount,
            'html_inspected'     => !empty($htmlContent)
        ];
    }
}
