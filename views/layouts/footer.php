<?php
/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - LAYOUT: footer.php
 * Pie editorial + botón flotante de WhatsApp + comportamiento del menú móvil
 * ==============================================================================
 */
require_once __DIR__ . '/../../config/config.php';
?>
</main> <!-- Fin main-wrapper -->

<!-- Botón Flotante de WhatsApp para Asistencia Inmediata -->
<a href="https://wa.me/<?= WHATSAPP_NUMBER ?>?text=<?= urlencode(WHATSAPP_DEFAULT_MSG) ?>"
   class="floating-whatsapp"
   target="_blank"
   rel="noopener"
   title="Soporte técnico directo vía WhatsApp"
   aria-label="Contactar soporte por WhatsApp">
    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
        <path d="M12.04 2c-5.5 0-9.96 4.46-9.96 9.96 0 1.76.46 3.42 1.27 4.86L2 22l5.32-1.32a9.9 9.9 0 004.72 1.2c5.5 0 9.96-4.46 9.96-9.96S17.54 2 12.04 2zm0 18.13c-1.5 0-2.94-.4-4.2-1.16l-.3-.18-3.12.78.79-3.04-.19-.31a8.14 8.14 0 01-1.25-4.36c0-4.5 3.67-8.17 8.17-8.17s8.16 3.67 8.16 8.17-3.66 8.17-8.06 8.17zm4.5-6.12c-.25-.12-1.46-.72-1.69-.8-.23-.09-.4-.13-.56.12-.17.25-.64.8-.79.96-.14.17-.29.19-.54.06-.25-.12-1.05-.39-2-1.23-.74-.66-1.24-1.47-1.38-1.72-.14-.25-.02-.38.11-.51.11-.11.25-.29.37-.43.12-.14.17-.25.25-.41.08-.17.04-.31-.02-.43-.06-.12-.54-1.31-.74-1.79-.2-.47-.4-.41-.56-.42h-.48c-.16 0-.42.06-.64.31-.22.25-.85.83-.85 2.02s.87 2.34 1 2.5c.12.17 1.71 2.6 4.14 3.55 1.72.68 2.4.74 3.26.62.52-.08 1.46-.6 1.66-1.18.2-.58.2-1.07.14-1.18-.06-.1-.23-.16-.48-.28z"/>
    </svg>
</a>

<footer class="footer">
    <div class="footer-inner">
        <div>
            <div class="footer-brand">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3l7 3v5.5c0 4.3-2.9 7.6-7 9.5-4.1-1.9-7-5.2-7-9.5V6l7-3z"></path>
                        <path d="M9 12.2l2.1 2.1 4.1-4.3"></path>
                    </svg>
                </span>
                <span class="footer-brand-name">
                    <?= APP_NAME ?>
                    <small>PhishGuard AI</small>
                </span>
            </div>
            <p class="footer-tagline">
                Auditoría heurística de seguridad, validación institucional y emisión de dictámenes periciales digitales.
                Telemetría de servidor resguardada bajo cadena de custodia pericial.
            </p>
        </div>

        <div>
            <h4>Plataforma</h4>
            <ul>
                <li><a href="<?= BASE_URL ?>/index.php?route=home">Escáner heurístico</a></li>
                <li><a href="<?= BASE_URL ?>/index.php?route=checkout">Planes y suscripciones</a></li>
                <li><a href="<?= BASE_URL ?>/index.php?route=login">Acceso pericial</a></li>
            </ul>
        </div>

        <div>
            <h4>Legal</h4>
            <ul>
                <li><a href="<?= BASE_URL ?>/index.php?route=privacidad">Política de privacidad</a></li>
                <li><a href="<?= BASE_URL ?>/index.php?route=cookies">Política de cookies</a></li>
            </ul>
        </div>

        <div>
            <h4>Contacto</h4>
            <ul>
                <li><a href="https://wa.me/<?= WHATSAPP_NUMBER ?><?= '?text=' . urlencode(WHATSAPP_DEFAULT_MSG) ?>" target="_blank" rel="noopener">Soporte vía WhatsApp</a></li>
                <li><span>Mesa técnica de ciberseguridad</span></li>
                <li><span>Bogotá · Colombia</span></li>
            </ul>
        </div>
    </div>

    <div class="footer-bottom">
        <span>© <?= date('Y') ?> <?= APP_NAME ?> · Versión <?= APP_VERSION ?> · Fecha límite de entrega técnica: <?= APP_LIMIT_DATE ?>.</span>
        <span class="chip chip-safe">Servicio operativo</span>
    </div>
</footer>

<!-- Aviso de cookies (aparece solo la primera visita) -->
<div class="cookie-consent" id="cookieConsent" role="region" aria-label="Aviso de cookies" hidden>
    <div>
        <strong>Usamos cookies</strong>
        <p>
            Cookies técnicas para mantener tu sesión y preferencias, y analítica anónima opcional.
            No usamos cookies publicitarias ni rastreamos el contenido de tus correos.
            <a href="<?= BASE_URL ?>/index.php?route=cookies">Política de cookies</a>.
        </p>
    </div>
    <div class="cookie-consent-actions">
        <a href="<?= BASE_URL ?>/index.php?route=cookies" class="btn btn-outline btn-sm">Ver política</a>
        <button type="button" class="btn btn-primary btn-sm" id="cookieConsentAccept">Entendido</button>
    </div>
</div>

<script>
    // Aviso de cookies: se muestra una sola vez por navegador
    (function () {
        var KEY = 'veritas_cookie_consent';
        var banner = document.getElementById('cookieConsent');
        var accept = document.getElementById('cookieConsentAccept');
        if (!banner) return;

        var stored = null;
        try { stored = window.localStorage.getItem(KEY); } catch (e) { stored = null; }

        if (!stored) {
            banner.hidden = false;
        }

        if (accept) {
            accept.addEventListener('click', function () {
                try { window.localStorage.setItem(KEY, 'accepted'); } catch (e) { /* almacenamiento bloqueado */ }
                banner.hidden = true;
            });
        }
    })();
</script>

<script>
    // Menú móvil del navbar
    (function () {
        var navbar = document.querySelector('.navbar');
        var toggle = document.querySelector('.nav-toggle');
        if (!navbar || !toggle) return;

        toggle.addEventListener('click', function () {
            var open = navbar.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute('aria-label', open ? 'Cerrar menú de navegación' : 'Abrir menú de navegación');
        });
    })();
</script>

<script src="<?= BASE_URL ?>/assets/js/scanner.js"></script>
</body>
</html>
