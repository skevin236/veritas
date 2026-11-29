<?php
/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - CONTROLADOR: ScanController
 * Escaneo rápido, semáforo 0-100, ocultación de IP y canal de soporte WhatsApp
 * ==============================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/HeuristicEngine.php';
require_once __DIR__ . '/../models/ScanResult.php';
require_once __DIR__ . '/../models/Report.php';
require_once __DIR__ . '/AuthController.php';

class ScanController {

    /**
     * Muestra la página principal pública (Home) con cajón de escaneo y botón flotante WhatsApp
     */
    public function home(): void {
        $recentScans = [];
        try {
            $recentScans = ScanResult::getRecent(6, true);
        } catch (Exception $e) {
            // Manejo silencioso si la BD aún no ha sido cargada
        }

        require_once VIEWS_PATH . '/layouts/header.php';
        require_once VIEWS_PATH . '/client/home.php';
        require_once VIEWS_PATH . '/layouts/footer.php';
    }

    /**
     * Procesa la solicitud de escaneo de una URL (vía AJAX JSON o Form POST)
     */
    public function scan(): void {
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
               || (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false);

        $url = '';
        if ($isAjax) {
            $rawInput = file_get_contents('php://input');
            $data = json_decode($rawInput, true);
            $url = $data['url'] ?? ($_POST['url'] ?? '');
        } else {
            $url = $_POST['url'] ?? ($_GET['url'] ?? '');
        }

        $url = trim($url);

        if (empty($url)) {
            $response = ['success' => false, 'error' => 'Por favor ingrese un enlace o dominio a verificar.'];
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode($response);
                exit;
            }
            $_SESSION['flash_error'] = $response['error'];
            header("Location: " . BASE_URL . "/index.php?route=home");
            exit;
        }

        // Verificar si el usuario en sesión tiene perfil privilegiado (Analista o Admin)
        $currentUser = AuthController::getCurrentUser();
        $isPrivileged = ($currentUser && in_array($currentUser['rol'], ['admin', 'analista']));

        // Ejecutar Motor de Auditoría Heurística
        $analysis = HeuristicEngine::analyzeUrl($url, $isPrivileged);

        if (!$analysis['success']) {
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode($analysis);
                exit;
            }
            $_SESSION['flash_error'] = $analysis['error'];
            header("Location: " . BASE_URL . "/index.php?route=home");
            exit;
        }

        // Almacenar telemetría e informe en base de datos
        $savedRecord = null;
        try {
            $savedRecord = ScanResult::save($analysis);
        } catch (Exception $e) {
            error_log("Error al guardar escaneo: " . $e->getMessage());
        }

        $radicado = $savedRecord['radicado'] ?? ScanResult::generateRadicado();
        $analysis['radicado'] = $radicado;
        $analysis['analisis_id'] = $savedRecord['id'] ?? null;

        // Construir enlace directo a WhatsApp para asistencia pericial
        $whatsappMsg = urlencode(WHATSAPP_DEFAULT_MSG . " {$url} [Radicado Veritas: {$radicado}]");
        $analysis['whatsapp_url'] = "https://wa.me/" . WHATSAPP_NUMBER . "?text=" . $whatsappMsg;

        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($analysis);
            exit;
        }

        // Si fue una petición tradicional POST, redirigir a vista de detalle
        $_SESSION['last_analysis'] = $analysis;
        header("Location: " . BASE_URL . "/index.php?route=resultado&radicado=" . urlencode($radicado));
        exit;
    }

    /**
     * Muestra la vista de resultado específico por radicado
     */
    public function showResult(): void {
        $radicado = $_GET['radicado'] ?? '';
        $analysis = null;

        if (!empty($radicado)) {
            try {
                $record = ScanResult::findByRadicado($radicado);
                if ($record) {
                    $currentUser = AuthController::getCurrentUser();
                    $isPrivileged = ($currentUser && in_array($currentUser['rol'], ['admin', 'analista']));

                    $analysis = [
                        'radicado'         => $record['radicado'],
                        'analisis_id'      => $record['id'],
                        'url'              => $record['url'],
                        'dominio'          => $record['dominio'],
                        'score'            => (int)$record['score'],
                        'estado'           => $record['estado'],
                        'vulnerabilidades' => $record['detalles']['vulnerabilidades'] ?? [],
                        'alertas'          => $record['detalles']['alertas'] ?? [],
                        'dom_audit'        => $record['detalles']['dom_audit'] ?? null,
                        'telemetria'       => $isPrivileged 
                            ? [
                                'ip_host'  => $record['ip_host'],
                                'pais'     => $record['pais'],
                                'hosting'  => $record['hosting'],
                                'ciudad'   => $record['detalles']['ciudad'] ?? 'N/A',
                                'asn'      => $record['detalles']['asn'] ?? 'N/A'
                              ]
                            : [
                                'ip_host'  => '[RESERVADO // CUSTODIA PERICIAL]',
                                'pais'     => $record['pais'] ?: 'Resguardado',
                                'hosting'  => '[DISPONIBLE EN DICTAMEN PDF]'
                              ]
                    ];
                }
            } catch (Exception $e) {
                // Registro no encontrado
            }
        }

        if (!$analysis && !empty($_SESSION['last_analysis'])) {
            $analysis = $_SESSION['last_analysis'];
        }

        if (!$analysis) {
            $_SESSION['flash_error'] = 'No se encontró el análisis solicitado.';
            header("Location: " . BASE_URL . "/index.php?route=home");
            exit;
        }

        require_once VIEWS_PATH . '/layouts/header.php';
        ?>
        <div class="result-page">
            <div class="result-head">
                <span class="badge-radicado">Radicado Pericial: <strong><?= htmlspecialchars($analysis['radicado']) ?></strong></span>
                <h2>Dictamen Preliminar de Auditoría</h2>
                <p class="target-url"><?= htmlspecialchars($analysis['url']) ?></p>
            </div>

            <div class="semaforo-banner semaforo-<?= htmlspecialchars($analysis['estado']) ?>">
                <div class="score-circle" style="--pct: <?= (int)$analysis['score'] ?>">
                    <span class="score-number"><?= $analysis['score'] ?></span>
                    <span class="score-label">/ 100</span>
                </div>
                <div class="score-meta">
                    <h3><?= strtoupper($analysis['estado']) ?></h3>
                    <p>
                        <?php if ($analysis['estado'] === 'seguro'): ?>
                            El enlace no presenta patrones de suplantación institucional conocidos ni anomalías en el DOM.
                        <?php elseif ($analysis['estado'] === 'sospechoso'): ?>
                            Se detectaron señales atípicas en la estructura del enlace o ausencia de certificados recomendados.
                        <?php else: ?>
                            ¡Peligro inminente! Patrones severos de suplantación de identidad (Phishing) y formularios fraudulentos.
                        <?php endif; ?>
                    </p>
                </div>
            </div>

            <div class="grid-two-columns">
                <!-- Columna Izquierda: Alertas y Vulnerabilidades -->
                <div class="card">
                    <h3>Alertas Técnicas y Heurística</h3>
                    <ul class="vuln-list">
                        <?php if (!empty($analysis['alertas'])): ?>
                            <?php foreach ($analysis['alertas'] as $al): ?>
                                <li class="alert-item">
                                    <strong>[<?= htmlspecialchars($al['tipo'] ?? 'ALERTA') ?>]</strong>
                                    <?= htmlspecialchars($al['mensaje'] ?? '') ?>
                                </li>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <li class="alert-item-safe">No se registraron alertas heurísticas graves.</li>
                        <?php endif; ?>
                    </ul>
                </div>

                <!-- Columna Derecha: Telemetría y Acciones -->
                <div class="card">
                    <h3>Telemetría del Servidor</h3>
                    <div class="telemetry-box">
                        <div class="telemetry-row">
                            <span class="telemetry-label">Dominio:</span>
                            <span class="telemetry-val"><?= htmlspecialchars($analysis['dominio']) ?></span>
                        </div>
                        <div class="telemetry-row">
                            <span class="telemetry-label">Dirección IP:</span>
                            <span class="telemetry-val code-val"><?= htmlspecialchars($analysis['telemetria']['ip_host'] ?? '') ?></span>
                        </div>
                        <div class="telemetry-row">
                            <span class="telemetry-label">País de Alojamiento:</span>
                            <span class="telemetry-val"><?= htmlspecialchars($analysis['telemetria']['pais'] ?? '') ?></span>
                        </div>
                        <div class="telemetry-row">
                            <span class="telemetry-label">Proveedor / Hosting:</span>
                            <span class="telemetry-val"><?= htmlspecialchars($analysis['telemetria']['hosting'] ?? '') ?></span>
                        </div>
                    </div>

                    <?php if (str_contains($analysis['telemetria']['ip_host'] ?? '', 'RESERVADO')): ?>
                        <div class="notice-privacy">
                            <small><em>* Por estándares de seguridad pericial, la IP y ASN de servidores sospechosos se resguardan para entrega exclusiva a la fiscalía o en dictámenes periciales certificados.</em></small>
                        </div>
                    <?php endif; ?>

                    <div class="actions-group">
                        <a href="<?= BASE_URL ?>/index.php?route=solicitar-informe&analisis_id=<?= $analysis['analisis_id'] ?>" class="btn btn-primary btn-block">
                             Solicitar Dictamen Formal en PDF
                        </a>
                        <a href="https://wa.me/<?= WHATSAPP_NUMBER ?>?text=<?= urlencode(WHATSAPP_DEFAULT_MSG . ' ' . $analysis['url'] . ' (Radicado ' . $analysis['radicado'] . ')') ?>" target="_blank" class="btn btn-whatsapp btn-block">
                             Asistencia Inmediata por WhatsApp
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php
        require_once VIEWS_PATH . '/layouts/footer.php';
    }

    /**
     * Procesa la solicitud formal de dictamen en PDF
     */
    public function requestReport(): void {
        $analisisId = (int)($_POST['analisis_id'] ?? ($_GET['analisis_id'] ?? 0));
        $clienteNombre = trim($_POST['cliente_nombre'] ?? '');
        $whatsapp = trim($_POST['whatsapp'] ?? '');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if ($analisisId <= 0 || empty($clienteNombre) || empty($whatsapp)) {
                $_SESSION['flash_error'] = 'Por favor complete todos los datos para la emisión del peritaje.';
                header("Location: " . BASE_URL . "/index.php?route=solicitar-informe&analisis_id={$analisisId}");
                exit;
            }

            try {
                $requestId = Report::createRequest($analisisId, $clienteNombre, $whatsapp);
                $_SESSION['flash_success'] = "Solicitud de dictamen radicada exitosamente bajo el código #{$requestId}. Un analista forense validará los hallazgos.";
                header("Location: " . BASE_URL . "/index.php?route=confirmacion-solicitud&id={$requestId}");
                exit;
            } catch (Exception $e) {
                $_SESSION['flash_error'] = 'Error al registrar solicitud: ' . $e->getMessage();
                header("Location: " . BASE_URL . "/index.php?route=solicitar-informe&analisis_id={$analisisId}");
                exit;
            }
        }

        // Mostrar formulario
        $analysis = ScanResult::findById($analisisId);
        require_once VIEWS_PATH . '/layouts/header.php';
        ?>
        <div class="report-request-container">
            <div class="card form-card">
                <h2>Solicitud Formal de Dictamen Pericial en PDF</h2>
                <p>Emisión pericial de evidencia digital para procesos legales, bloqueos y reclamaciones.</p>

                <?php if ($analysis): ?>
                    <div class="case-summary">
                        <strong>Radicado:</strong> <?= htmlspecialchars($analysis['radicado']) ?> | 
                        <strong>Dominio:</strong> <?= htmlspecialchars($analysis['dominio']) ?> |
                        <strong>Riesgo:</strong> <span class="badge-risk-<?= $analysis['estado'] ?>"><?= $analysis['score'] ?>/100</span>
                    </div>
                <?php endif; ?>

                <form action="<?= BASE_URL ?>/index.php?route=solicitar-informe" method="POST" class="auth-form">
                    <input type="hidden" name="analisis_id" value="<?= $analisisId ?>">

                    <div class="form-group">
                        <label for="cliente_nombre">Nombre del Solicitante / Entidad</label>
                        <input type="text" id="cliente_nombre" name="cliente_nombre" required placeholder="Ej: Dr. Fernando Gómez" class="form-control">
                    </div>

                    <div class="form-group">
                        <label for="whatsapp">Número de WhatsApp (Notificación y Entrega)</label>
                        <input type="text" id="whatsapp" name="whatsapp" required placeholder="Ej: +57 310 987 6543" class="form-control">
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Generar Orden de Dictamen</button>
                </form>
            </div>
        </div>
        <?php
        require_once VIEWS_PATH . '/layouts/footer.php';
    }

    /**
     * Pantalla de confirmación de solicitud de dictamen
     */
    public function showReportConfirmation(): void {
        $id = (int)($_GET['id'] ?? 0);
        $request = Report::getRequestById($id);

        require_once VIEWS_PATH . '/layouts/header.php';
        ?>
        <div class="confirmation-container">
            <div class="card text-center">
                <span class="icon-success">OK</span>
                <h2>Solicitud de Dictamen Radicada</h2>
                <p>La orden ha sido asignada a la mesa técnica de analistas forenses.</p>

                <?php if ($request): ?>
                    <div class="request-details">
                        <p><strong>Código de Solicitud:</strong> #<?= $request['id'] ?></p>
                        <p><strong>Radicado Pericial:</strong> <?= htmlspecialchars($request['radicado']) ?></p>
                        <p><strong>Solicitante:</strong> <?= htmlspecialchars($request['cliente_nombre']) ?></p>
                        <p><strong>WhatsApp de contacto:</strong> <?= htmlspecialchars($request['whatsapp']) ?></p>
                        <p><strong>Estado:</strong> <span class="badge-status-<?= $request['estado'] ?>"><?= strtoupper($request['estado']) ?></span></p>
                    </div>

                    <div class="actions-group">
                        <a href="<?= BASE_URL ?>/api/pdf_export.php?radicado=<?= urlencode($request['radicado']) ?>" target="_blank" class="btn btn-primary">
                            Ver Vista Preliminar del Dictamen PDF
                        </a>
                        <a href="https://wa.me/<?= WHATSAPP_NUMBER ?>?text=<?= urlencode('Hola mesa forense, requiero agilizar el dictamen de la orden #' . $request['id'] . ' radicado ' . $request['radicado']) ?>" target="_blank" class="btn btn-whatsapp">
                            Contactar Analista por WhatsApp
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
        require_once VIEWS_PATH . '/layouts/footer.php';
    }
}
