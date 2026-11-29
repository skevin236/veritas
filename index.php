<?php
/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI)
 * Plataforma de Auditoría Heurística, Validación Institucional y Dictámenes Periciales
 * CONTROLADOR FRONTAL Y ENRUTADOR PRINCIPAL (index.php)
 * Monolito MVC PHP 8.x
 * ==============================================================================
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/ScanController.php';
require_once __DIR__ . '/controllers/PaymentController.php';
require_once __DIR__ . '/controllers/ForensicController.php';
require_once __DIR__ . '/controllers/LegalController.php';

// Obtener la ruta solicitada (soporta ?route=... o REQUEST_URI)
$route = $_GET['route'] ?? '';

if (empty($route)) {
    // Si no viene en GET['route'], verificar PATH_INFO
    $pathInfo = $_SERVER['PATH_INFO'] ?? '';
    if (!empty($pathInfo)) {
        $route = trim($pathInfo, '/');
    }
}

$route = trim($route, '/');
$method = $_SERVER['REQUEST_METHOD'];

// Instanciar controladores
$authCtrl = new AuthController();
$scanCtrl = new ScanController();
$paymentCtrl = new PaymentController();
$forensicCtrl = new ForensicController();
$legalCtrl = new LegalController();

// Enrutamiento de peticiones
switch ($route) {
    // -------------------------------------------------------------------------
    // Vistas Públicas y Escáner Heurístico (Perfil A: Usuario Público)
    // -------------------------------------------------------------------------
    case '':
    case 'home':
        $scanCtrl->home();
        break;

    case 'scan':
        $scanCtrl->scan();
        break;

    case 'resultado':
        $scanCtrl->showResult();
        break;

    case 'solicitar-informe':
        $scanCtrl->requestReport();
        break;

    case 'confirmacion-solicitud':
        $scanCtrl->showReportConfirmation();
        break;

    // -------------------------------------------------------------------------
    // Páginas Legales (Privacidad y Cookies)
    // -------------------------------------------------------------------------
    case 'privacidad':
        $legalCtrl->showPrivacy();
        break;

    case 'cookies':
        $legalCtrl->showCookies();
        break;

    // -------------------------------------------------------------------------
    // Pasarela de Pagos (Wompi y Nequi Negocios)
    // -------------------------------------------------------------------------
    case 'checkout':
        $paymentCtrl->showCheckout();
        break;

    case 'payment/initiate':
        $paymentCtrl->initiatePayment();
        break;

    case 'payment/confirm':
        $paymentCtrl->confirmPayment();
        break;

    case 'payment/simulate-approval':
        $paymentCtrl->simulateApproval();
        break;

    // -------------------------------------------------------------------------
    // Autenticación y Control de Acceso (RBAC)
    // -------------------------------------------------------------------------
    case 'login':
        if ($method === 'POST') {
            $authCtrl->login();
        } else {
            $authCtrl->showLogin();
        }
        break;

    case 'register':
        if ($method === 'POST') {
            $authCtrl->register();
        } else {
            $authCtrl->showRegister();
        }
        break;

    case 'logout':
        $authCtrl->logout();
        break;

    // -------------------------------------------------------------------------
    // Consola del Analista Forense (Perfil B)
    // -------------------------------------------------------------------------
    case 'analyst/threats':
        $forensicCtrl->threatsConsole();
        break;

    case 'analyst/block':
        $forensicCtrl->blockDomain();
        break;

    case 'analyst/unblock':
        $forensicCtrl->unblockDomain();
        break;

    case 'analyst/update-report':
        $forensicCtrl->updateReportStatus();
        break;

    // -------------------------------------------------------------------------
    // Panel Ejecutivo de Administrador (Perfil C)
    // -------------------------------------------------------------------------
    case 'admin/dashboard':
        $forensicCtrl->adminDashboard();
        break;

    case 'admin/sales':
        $forensicCtrl->adminSales();
        break;

    case 'admin/users':
        $forensicCtrl->adminUsers();
        break;

    case 'admin/users/update-role':
        $forensicCtrl->updateUserRole();
        break;

    case 'admin/brands':
        $forensicCtrl->adminBrands();
        break;

    // -------------------------------------------------------------------------
    // Emisión de Dictámenes Periciales PDF
    // -------------------------------------------------------------------------
    case 'pdf/export':
        $forensicCtrl->generatePdf();
        break;

    // -------------------------------------------------------------------------
    // Ruta no encontrada (404)
    // -------------------------------------------------------------------------
    default:
        http_response_code(404);
        require_once VIEWS_PATH . '/layouts/header.php';
        ?>
        <div class="error-404-container">
            <div class="card text-center">
                <h2>404 - Recurso No Encontrado</h2>
                <p>La ruta pericial <code>/<?= htmlspecialchars($route) ?></code> no está registrada en el enrutador de Veritas Web.</p>
                <a href="<?= BASE_URL ?>/index.php?route=home" class="btn btn-primary">Regresar al Escáner Principal</a>
            </div>
        </div>
        <?php
        require_once VIEWS_PATH . '/layouts/footer.php';
        break;
}
