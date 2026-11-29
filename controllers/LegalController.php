<?php
/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - CONTROLADOR: LegalController
 * Páginas legales públicas: Política de Privacidad y Política de Cookies
 * ==============================================================================
 */

require_once __DIR__ . '/../config/config.php';

class LegalController {

    /**
     * Política de Privacidad y Tratamiento de Datos Personales
     */
    public function showPrivacy(): void {
        require_once VIEWS_PATH . '/layouts/header.php';
        require_once VIEWS_PATH . '/legal/privacidad.php';
        require_once VIEWS_PATH . '/layouts/footer.php';
    }

    /**
     * Política de Cookies y tecnologías de almacenamiento local
     */
    public function showCookies(): void {
        require_once VIEWS_PATH . '/layouts/header.php';
        require_once VIEWS_PATH . '/legal/cookies.php';
        require_once VIEWS_PATH . '/layouts/footer.php';
    }
}
