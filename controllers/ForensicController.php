<?php
/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - CONTROLADOR: ForensicController
 * Consola forense de telemetría (IP, GeoIP, DOM), panel administrativo y dictámenes PDF
 * ==============================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/ScanResult.php';
require_once __DIR__ . '/../models/Report.php';
require_once __DIR__ . '/../models/Payment.php';
require_once __DIR__ . '/../models/Brand.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/HeuristicEngine.php';
require_once __DIR__ . '/AuthController.php';

class ForensicController {

    /**
     * Consola Pericial del Analista Forense (Perfil B)
     * Acceso a telemetría avanzada de red e IP pública, país, hosting y DOM
     */
    public function threatsConsole(): void {
        AuthController::requireRole(['admin', 'analista']);

        $threats = ScanResult::getThreats(50);
        $blockedList = Report::getBlockedDomains(50);
        $requests = Report::getAllRequests(20);

        require_once VIEWS_PATH . '/layouts/header.php';
        require_once VIEWS_PATH . '/analyst/threats.php';
        require_once VIEWS_PATH . '/layouts/footer.php';
    }

    /**
     * Panel Ejecutivo de Amenazas Neutralizadas para Administrador (Perfil C)
     */
    public function adminDashboard(): void {
        AuthController::requireRole(['admin']);

        $stats = ScanResult::getDashboardStats();
        $salesStats = Payment::getSalesStats();
        $userStats = User::getStats();
        $recentThreats = ScanResult::getThreats(10);
        $recentRequests = Report::getAllRequests(10);

        require_once VIEWS_PATH . '/layouts/header.php';
        require_once VIEWS_PATH . '/admin/dashboard.php';
        require_once VIEWS_PATH . '/layouts/footer.php';
    }

    /**
     * Reporte de Ventas y Transacciones (Wompi y Nequi)
     */
    public function adminSales(): void {
        AuthController::requireRole(['admin']);

        $transactions = Payment::getAll(100);
        $salesStats = Payment::getSalesStats();

        require_once VIEWS_PATH . '/layouts/header.php';
        require_once VIEWS_PATH . '/admin/sales.php';
        require_once VIEWS_PATH . '/layouts/footer.php';
    }

    /**
     * Administración de Cuentas y Personal (Admin, Analistas, Clientes)
     */
    public function adminUsers(): void {
        AuthController::requireRole(['admin']);

        $users = User::getAll();
        $userStats = User::getStats();

        require_once VIEWS_PATH . '/layouts/header.php';
        require_once VIEWS_PATH . '/admin/users.php';
        require_once VIEWS_PATH . '/layouts/footer.php';
    }

    /**
     * Actualizar rol de usuario (POST)
     */
    public function updateUserRole(): void {
        AuthController::requireRole(['admin']);

        $userId = (int)($_POST['user_id'] ?? 0);
        $newRole = trim($_POST['rol'] ?? '');

        if ($userId > 0 && in_array($newRole, ['admin', 'analista', 'cliente'])) {
            User::updateRole($userId, $newRole);
            $_SESSION['flash_success'] = 'Rol de usuario actualizado correctamente.';
        } else {
            $_SESSION['flash_error'] = 'Parámetros no válidos para actualización de rol.';
        }

        header("Location: " . BASE_URL . "/index.php?route=admin/users");
        exit;
    }

    /**
     * Gestión de Lista Blanca de Marcas (Perfil C)
     */
    public function adminBrands(): void {
        AuthController::requireRole(['admin']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? 'create';
            if ($action === 'create') {
                $nombre = trim($_POST['nombre'] ?? '');
                $dominio = trim($_POST['dominio_oficial'] ?? '');
                $patron = trim($_POST['patron_phishing'] ?? '');

                if (!empty($nombre) && !empty($dominio)) {
                    Brand::create($nombre, $dominio, $patron);
                    $_SESSION['flash_success'] = "Marca oficial '{$nombre}' agregada a la Lista Blanca.";
                }
            } elseif ($action === 'delete') {
                $id = (int)($_POST['id'] ?? 0);
                if ($id > 0) {
                    Brand::delete($id);
                    $_SESSION['flash_success'] = "Marca eliminada de la Lista Blanca.";
                }
            }
            header("Location: " . BASE_URL . "/index.php?route=admin/brands");
            exit;
        }

        $brands = Brand::getAll();

        require_once VIEWS_PATH . '/layouts/header.php';
        ?>
        <div class="admin-brands">
            <div class="page-head">
                <div class="page-head-main">
                    <span class="role-chip role-chip--admin">Perfil C · Lista blanca</span>
                    <h1 class="page-title">Gestión de la lista blanca institucional</h1>
                    <p class="page-sub">Marcas oficiales protegidas contra suplantaciones y técnicas de typosquatting.</p>
                </div>
                <div class="page-actions">
                    <a href="<?= BASE_URL ?>/index.php?route=admin/dashboard" class="btn btn-outline">Volver al dashboard</a>
                </div>
            </div>

            <div class="grid-two-columns">
                <div class="card">
                    <h3>Registrar nueva entidad oficial</h3>
                    <form action="<?= BASE_URL ?>/index.php?route=admin/brands" method="POST" class="auth-form">
                        <input type="hidden" name="action" value="create">
                        <div class="form-group">
                            <label>Nombre de la Entidad / Marca</label>
                            <input type="text" name="nombre" required placeholder="Ej: Bancolombia" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Dominio Oficial Legítimo</label>
                            <input type="text" name="dominio_oficial" required placeholder="bancolombia.com" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Patrón Phishing (Regex)</label>
                            <input type="text" name="patron_phishing" placeholder="bancolombia|banc0lombia|sucursal" class="form-control">
                            <small class="text-muted">Palabras clave separadas por barra vertical (|) para detección automática.</small>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Agregar a Lista Blanca</button>
                    </form>
                </div>

                <div class="card">
                    <h3>Marcas Registradas (<?= count($brands) ?>)</h3>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Nombre</th>
                                    <th>Dominio Oficial</th>
                                    <th>Patrón</th>
                                    <th>Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($brands as $b): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($b['nombre']) ?></strong></td>
                                        <td><code><?= htmlspecialchars($b['dominio_oficial']) ?></code></td>
                                        <td><small><?= htmlspecialchars($b['patron_phishing'] ?? 'N/A') ?></small></td>
                                        <td>
                                            <form action="<?= BASE_URL ?>/index.php?route=admin/brands" method="POST" onsubmit="return confirm('¿Eliminar marca de la lista blanca?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= $b['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <?php
        require_once VIEWS_PATH . '/layouts/footer.php';
    }

    /**
     * Bloquear dominio sospechoso / fraudulento (Perfil B: Analista Forense)
     */
    public function blockDomain(): void {
        AuthController::requireRole(['admin', 'analista']);

        $currentUser = AuthController::getCurrentUser();
        $analistaId = $currentUser['id'] ?? null;

        $dominio = trim($_POST['dominio'] ?? '');
        $motivo = trim($_POST['motivo'] ?? 'Sitio fraudulento detectado por el analista forense en auditoría de DOM y red.');
        $analisisId = !empty($_POST['analisis_id']) ? (int)$_POST['analisis_id'] : null;

        if (!empty($dominio)) {
            Report::blockDomain($analisisId, $analistaId, $dominio, $motivo);
            $_SESSION['flash_success'] = "El dominio '{$dominio}' ha sido incorporado a la Lista de Bloqueo Forense.";
        } else {
            $_SESSION['flash_error'] = "Debe especificar un dominio válido para el bloqueo.";
        }

        header("Location: " . BASE_URL . "/index.php?route=analyst/threats");
        exit;
    }

    /**
     * Desbloquear dominio
     */
    public function unblockDomain(): void {
        AuthController::requireRole(['admin', 'analista']);

        $dominio = trim($_POST['dominio'] ?? '');
        if (!empty($dominio)) {
            Report::unblockDomain($dominio);
            $_SESSION['flash_success'] = "El dominio '{$dominio}' ha sido removido de la lista de bloqueo.";
        }

        header("Location: " . BASE_URL . "/index.php?route=analyst/threats");
        exit;
    }

    /**
     * Actualizar estado de una solicitud de dictamen pericial
     */
    public function updateReportStatus(): void {
        AuthController::requireRole(['admin', 'analista']);

        $id = (int)($_POST['id'] ?? 0);
        $estado = trim($_POST['estado'] ?? '');

        if ($id > 0 && in_array($estado, ['pendiente', 'generado', 'entregado'])) {
            Report::updateRequestStatus($id, $estado);
            $_SESSION['flash_success'] = "Estado de la orden #{$id} actualizado a '{$estado}'.";
        }

        header("Location: " . BASE_URL . "/index.php?route=analyst/threats");
        exit;
    }

    /**
     * Generación del informe pericial en PDF oficial (Etapa 5)
     */
    public function generatePdf(): void {
        $radicado = $_GET['radicado'] ?? '';
        $id = (int)($_GET['id'] ?? 0);

        $scan = null;
        if (!empty($radicado)) {
            $scan = ScanResult::findByRadicado($radicado);
        } elseif ($id > 0) {
            $scan = ScanResult::findById($id);
        }

        if (!$scan) {
            die("<h1>Error 404</h1><p>No se encontró el análisis pericial correspondiente.</p>");
        }

        // Cargar plantilla forense oficial lista para imprimir o guardar como PDF
        require_once VIEWS_PATH . '/analyst/pdf_template.php';
        exit;
    }
}
