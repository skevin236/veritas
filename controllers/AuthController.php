<?php
/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - CONTROLADOR: AuthController
 * Manejo de autenticación, control de sesiones y protección RBAC por roles
 * ==============================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/User.php';

class AuthController {

    /**
     * Muestra la vista de inicio de sesión
     */
    public function showLogin(): void {
        if (self::isLoggedIn()) {
            $this->redirectByRole();
            return;
        }

        $error = $_SESSION['flash_error'] ?? null;
        $success = $_SESSION['flash_success'] ?? null;
        unset($_SESSION['flash_error'], $_SESSION['flash_success']);

        require_once VIEWS_PATH . '/layouts/header.php';
        ?>
        <div class="auth-shell">
            <aside class="auth-visual">
                <div>
                    <span class="badge-role" style="background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.2);color:#c9dcff;">Plataforma forense</span>
                    <h2>Auditoría heurística con validez pericial.</h2>
                    <p>Telemetría de red, auditoría profunda de DOM y dictámenes certificados en un solo lugar.</p>
                    <ul class="auth-visual-list">
                        <li>Motor DNS, GeoIP y auditoría DOM en tiempo real</li>
                        <li>Dictámenes PDF con sello criptográfico SHA-256</li>
                        <li>Resguardo de IP bajo cadena de custodia</li>
                    </ul>
                </div>
                <span class="auth-visual-foot">VERITAS WEB · PHISHGUARD AI</span>
            </aside>

            <div class="auth-card">
                <div class="auth-head">
                    <span class="badge-role">Acceso pericial</span>
                    <h2>Iniciar sesión</h2>
                    <p>Ingrese con su cuenta institucional para operar la plataforma.</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                <?php endif; ?>

                <form action="<?= BASE_URL ?>/index.php?route=login" method="POST" class="auth-form">
                    <div class="form-group">
                        <label for="email">Correo Electrónico Institucional</label>
                        <input type="email" id="email" name="email" required placeholder="analista@veritasweb.co" class="form-control">
                    </div>

                    <div class="form-group">
                        <label for="password">Contraseña Segura</label>
                        <input type="password" id="password" name="password" required placeholder="••••••••••••" class="form-control">
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Ingresar a la Plataforma</button>
                </form>

                <div class="auth-foot">
                    <p>¿No tienes cuenta? <a href="<?= BASE_URL ?>/index.php?route=register">Regístrate como cliente</a></p>
                    <div class="auth-demo">
                        <small><strong>Credenciales de prueba:</strong></small><br>
                        <small>Admin: <code>admin@veritasweb.co</code> / <code>Admin123*</code></small><br>
                        <small>Analista: <code>analista@veritasweb.co</code> / <code>Analista123*</code></small>
                    </div>
                </div>
            </div>
        </div>
        <?php
        require_once VIEWS_PATH . '/layouts/footer.php';
    }

    /**
     * Procesa la solicitud POST de inicio de sesión
     */
    public function login(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: " . BASE_URL . "/index.php?route=login");
            exit;
        }

        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $_SESSION['flash_error'] = 'Por favor ingrese correo y contraseña.';
            header("Location: " . BASE_URL . "/index.php?route=login");
            exit;
        }

        try {
            $user = User::authenticate($email, $password);
            if ($user) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['nombre'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['rol'];

                $this->redirectByRole();
                return;
            } else {
                $_SESSION['flash_error'] = 'Credenciales no válidas. Verifique correo o clave.';
                header("Location: " . BASE_URL . "/index.php?route=login");
                exit;
            }
        } catch (Exception $e) {
            $_SESSION['flash_error'] = 'Error en el servicio de autenticación: ' . $e->getMessage();
            header("Location: " . BASE_URL . "/index.php?route=login");
            exit;
        }
    }

    /**
     * Muestra la vista de registro de usuario cliente
     */
    public function showRegister(): void {
        if (self::isLoggedIn()) {
            $this->redirectByRole();
            return;
        }

        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_error']);

        require_once VIEWS_PATH . '/layouts/header.php';
        ?>
        <div class="auth-shell">
            <aside class="auth-visual">
                <div>
                    <span class="badge-role" style="background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.2);color:#c9dcff;">Registro cliente</span>
                    <h2>Empiece a proteger su operación hoy.</h2>
                    <p>Cree su cuenta para contratar planes y solicitar dictámenes forenses con validez técnica.</p>
                    <ul class="auth-visual-list">
                        <li>Prueba de 5 días sin tarjeta de crédito</li>
                        <li>Monitoreo automatizado de spam con IA</li>
                        <li>Asistencia pericial directa por WhatsApp</li>
                    </ul>
                </div>
                <span class="auth-visual-foot">VERITAS WEB · PHISHGUARD AI</span>
            </aside>

            <div class="auth-card">
                <div class="auth-head">
                    <span class="badge-role">Registro cliente</span>
                    <h2>Crear cuenta</h2>
                    <p>Adquiera planes y solicite peritajes forenses con validez técnica.</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form action="<?= BASE_URL ?>/index.php?route=register" method="POST" class="auth-form">
                    <div class="form-group">
                        <label for="nombre">Nombre Completo / Razón Social</label>
                        <input type="text" id="nombre" name="nombre" required placeholder="Carlos Restrepo" class="form-control">
                    </div>

                    <div class="form-group">
                        <label for="email">Correo Electrónico</label>
                        <input type="email" id="email" name="email" required placeholder="carlos@empresa.com" class="form-control">
                    </div>

                    <div class="form-group">
                        <label for="password">Contraseña (Mínimo 8 caracteres)</label>
                        <input type="password" id="password" name="password" minlength="8" required placeholder="••••••••••••" class="form-control">
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Completar Registro</button>
                </form>

                <div class="auth-foot">
                    <p>¿Ya tienes una cuenta? <a href="<?= BASE_URL ?>/index.php?route=login">Inicia sesión aquí</a></p>
                </div>
            </div>
        </div>
        <?php
        require_once VIEWS_PATH . '/layouts/footer.php';
    }

    /**
     * Procesa la solicitud POST de registro de cliente
     */
    public function register(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: " . BASE_URL . "/index.php?route=register");
            exit;
        }

        $nombre = trim($_POST['nombre'] ?? '');
        $email = trim(strtolower($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        if (empty($nombre) || empty($email) || empty($password)) {
            $_SESSION['flash_error'] = 'Todos los campos son requeridos.';
            header("Location: " . BASE_URL . "/index.php?route=register");
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['flash_error'] = 'El formato de correo no es válido.';
            header("Location: " . BASE_URL . "/index.php?route=register");
            exit;
        }

        try {
            if (User::findByEmail($email)) {
                $_SESSION['flash_error'] = 'Ya existe una cuenta registrada con este correo.';
                header("Location: " . BASE_URL . "/index.php?route=register");
                exit;
            }

            $userId = User::create($nombre, $email, $password, 'cliente');
            $_SESSION['user_id'] = $userId;
            $_SESSION['user_name'] = $nombre;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_role'] = 'cliente';

            $_SESSION['flash_success'] = '¡Cuenta creada exitosamente! Bienvenido a Veritas Web.';
            header("Location: " . BASE_URL . "/index.php?route=checkout");
            exit;
        } catch (Exception $e) {
            $_SESSION['flash_error'] = 'Error al registrar la cuenta: ' . $e->getMessage();
            header("Location: " . BASE_URL . "/index.php?route=register");
            exit;
        }
    }

    /**
     * Cierra la sesión activa
     */
    public function logout(): void {
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
        header("Location: " . BASE_URL . "/index.php?route=login");
        exit;
    }

    /**
     * Redirecciona al usuario a su panel correspondiente según su rol
     */
    private function redirectByRole(): void {
        $role = $_SESSION['user_role'] ?? 'cliente';
        switch ($role) {
            case 'admin':
                header("Location: " . BASE_URL . "/index.php?route=admin/dashboard");
                break;
            case 'analista':
                header("Location: " . BASE_URL . "/index.php?route=analyst/threats");
                break;
            default:
                header("Location: " . BASE_URL . "/index.php?route=home");
                break;
        }
        exit;
    }

    /**
     * Helpers de sesión estáticos
     */
    public static function isLoggedIn(): bool {
        return !empty($_SESSION['user_id']);
    }

    public static function getCurrentUser(): ?array {
        if (!self::isLoggedIn()) return null;
        return [
            'id'    => $_SESSION['user_id'],
            'nombre'=> $_SESSION['user_name'] ?? 'Usuario',
            'email' => $_SESSION['user_email'] ?? '',
            'rol'   => $_SESSION['user_role'] ?? 'cliente'
        ];
    }

    public static function requireAuth(): void {
        if (!self::isLoggedIn()) {
            $_SESSION['flash_error'] = 'Debe iniciar sesión para acceder a este recurso.';
            header("Location: " . BASE_URL . "/index.php?route=login");
            exit;
        }
    }

    public static function requireRole(array $allowedRoles): void {
        self::requireAuth();
        $userRole = $_SESSION['user_role'] ?? 'cliente';
        if (!in_array($userRole, $allowedRoles)) {
            http_response_code(403);
            die("<h1>403 Acceso Denegado</h1><p>Su perfil ({$userRole}) no cuenta con permisos suficientes para esta consola forense.</p><a href='" . BASE_URL . "'>Volver al inicio</a>");
        }
    }
}
