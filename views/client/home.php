<?php
/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - VISTA CLIENTE: home.php
 * Monitoreo Automatizado de Correo & Mensajes de Spam
 * ==============================================================================
 */
?>

<section class="hero-panel">
    <div class="hero-grid">
        <div class="hero-copy">
            <span class="eyebrow"><span class="eyebrow-dot"></span>Detección automatizada en la fuente</span>

            <h1 class="hero-title">
                Monitoreo automatizado de<br>
                <span class="text-gradient">correo y mensajes de spam</span>
            </h1>

            <p class="hero-lead">
                Coloque su correo electrónico para que PhishGuard AI audite y proteja automáticamente su bandeja de entrada
                y mensajes de spam, detectando fraudes antes de que usted haga clic.
            </p>

            <!-- Caja Principal para Colocar el Correo Electrónico -->
            <div class="scan-card">
                <form class="scan-form" id="protectForm">
                    <div class="scan-input-wrap">
                        <svg class="scan-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="2.5" y="4.5" width="19" height="15" rx="3"></rect>
                            <path d="M3 7l9 6 9-6"></path>
                        </svg>
                        <input type="email"
                               id="userEmailInput"
                               class="scan-input"
                               placeholder="mi.correo@empresa.co"
                               value="auditoria.usuario@empresa.co"
                               aria-label="Correo electrónico a proteger"
                               required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 3l7 3v5.5c0 4.3-2.9 7.6-7 9.5-4.1-1.9-7-5.2-7-9.5V6l7-3z"></path>
                            <path d="M9 12.2l2.1 2.1 4.1-4.3"></path>
                        </svg>
                        Conectar y proteger
                    </button>
                </form>

                <div class="scan-meta">
                    <span class="dot-live" aria-hidden="true"></span>
                    <span>Monitoreo activo: <strong id="protectedEmail">auditoria.usuario@empresa.co</strong></span>
                    <span class="scan-meta-sep" aria-hidden="true"></span>
                    <span>3 mensajes en cuarentena</span>
                    <span class="chip chip-safe">Protegido</span>
                </div>

                <div class="form-toast" id="protectToast" role="status" aria-live="polite">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20 6L9 17l-5-5"></path>
                    </svg>
                    <span>Correo vinculado. <strong class="mono">auditoria.usuario@empresa.co</strong> quedó bajo protección en segundo plano.</span>
                </div>
            </div>

            <ul class="hero-points">
                <li>Sin tarjeta para iniciar</li>
                <li>Alertas push por WhatsApp</li>
                <li>Dictámenes con validez técnica</li>
            </ul>
        </div>

        <!-- Panel de amenazas en vivo -->
        <aside class="hero-visual" aria-label="Panel de amenazas interceptadas en vivo">
            <div class="feed-card">
                <div class="feed-head">
                    <span class="feed-head-title"><span class="dot-live" aria-hidden="true"></span>Amenazas interceptadas</span>
                    <span class="chip chip-live">En vivo</span>
                </div>

                <div class="feed-score">
                    <div class="score-ring" style="--score:96" role="img" aria-label="Índice de riesgo máximo detectado: 96 de 100">
                        <div class="score-ring-inner">
                            <span>96</span>
                            <small>riesgo</small>
                        </div>
                    </div>
                    <div class="feed-score-copy">
                        <strong>3 correos maliciosos</strong>
                        <small>neutralizados antes del clic en las últimas 24 h</small>
                    </div>
                </div>

                <ul class="feed-list">
                    <li class="feed-item">
                        <span class="feed-ico is-danger" aria-hidden="true">!</span>
                        <span class="feed-body">
                            <span class="feed-domain">banc0lombia-alerta.xyz</span>
                            <small>Suplantación bancaria</small>
                        </span>
                        <span class="feed-score-pill is-danger">96</span>
                    </li>
                    <li class="feed-item">
                        <span class="feed-ico is-danger" aria-hidden="true">!</span>
                        <span class="feed-body">
                            <span class="feed-domain">dian-coactivo-embargos.top</span>
                            <small>Suplantación mandamiento de pago</small>
                        </span>
                        <span class="feed-score-pill is-danger">92</span>
                    </li>
                    <li class="feed-item">
                        <span class="feed-ico is-danger" aria-hidden="true">!</span>
                        <span class="feed-body">
                            <span class="feed-domain">recarganequi-promo.top</span>
                            <small>Bono fidelización apócrifo</small>
                        </span>
                        <span class="feed-score-pill is-danger">88</span>
                    </li>
                    <li class="feed-item">
                        <span class="feed-ico is-safe" aria-hidden="true">[OK]</span>
                        <span class="feed-body">
                            <span class="feed-domain">bancolombia.com.co</span>
                            <small>Remitente verificado</small>
                        </span>
                        <span class="feed-score-pill is-safe">4</span>
                    </li>
                </ul>

                <div class="feed-foot">
                    <span class="dot-live" aria-hidden="true"></span>
                    Auditoría DNS + DOM en tiempo real
                </div>
            </div>
        </aside>
    </div>
</section>

<!-- Bandeja de Correos Interceptados -->
<section class="section">
    <div class="section-head">
        <div>
            <h2 class="section-title">Bandeja de entrada y correos en cuarentena</h2>
            <p class="section-sub">Los enlaces maliciosos se auditan y neutralizan automáticamente en el correo recibido.</p>
        </div>
        <span class="chip chip-danger">3 amenazas detectadas</span>
    </div>

    <div class="card card-flush">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Estado</th>
                        <th>Remitente sospechoso</th>
                        <th>Asunto del correo</th>
                        <th>Enlace camuflado detectado</th>
                        <th>Score</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><span class="badge-status-critico">Spam crítico</span></td>
                        <td><code>notificaciones@banc0lombia-alerta.xyz</code></td>
                        <td><strong>Aviso urgente: bloqueo de cuenta Bancolombia</strong></td>
                        <td><span class="link-chip">banc0lombia-seguridad-login.xyz/ingreso</span></td>
                        <td><span class="badge-status-critico">96/100</span></td>
                        <td>
                            <a href="<?= BASE_URL ?>/index.php?route=resultado&radicado=VW-2026-0001" class="btn btn-sm btn-outline">
                                Ver peritaje
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td><span class="badge-status-critico">Spam crítico</span></td>
                        <td><code>notificaciones@dian-coactivo-embargos.top</code></td>
                        <td><strong>Mandamiento de pago DIAN coactivo</strong></td>
                        <td><span class="link-chip">dian-coactivo-verificacion.top/descargar</span></td>
                        <td><span class="badge-status-critico">92/100</span></td>
                        <td>
                            <a href="<?= BASE_URL ?>/index.php?route=resultado&radicado=VW-2026-0001" class="btn btn-sm btn-outline">
                                Ver peritaje
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td><span class="badge-status-critico">Spam crítico</span></td>
                        <td><code>alertas@recargas-nequi-promo.live</code></td>
                        <td><strong>Bono de fidelización $150.000 Nequi</strong></td>
                        <td><span class="link-chip">recarganequi-billetera-promo.top</span></td>
                        <td><span class="badge-status-critico">88/100</span></td>
                        <td>
                            <a href="<?= BASE_URL ?>/index.php?route=resultado&radicado=VW-2026-0001" class="btn btn-sm btn-outline">
                                Ver peritaje
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td><span class="badge-status-seguro">Seguro</span></td>
                        <td><code>notificaciones@bancolombia.com.co</code></td>
                        <td>Extracto mensual de tu cuenta de ahorros</td>
                        <td><span class="link-chip">bancolombia.com/personas</span></td>
                        <td><span class="badge-status-seguro">4/100</span></td>
                        <td>
                            <a href="<?= BASE_URL ?>/index.php?route=resultado&radicado=VW-2026-0002" class="btn btn-sm btn-outline">
                                Ver peritaje
                            </a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</section>

<!-- Beneficios de la Automatización -->
<section class="section" style="margin-bottom:0;">
    <div class="section-head">
        <div>
            <h2 class="section-title">¿Por qué monitorear en la fuente?</h2>
            <p class="section-sub">La protección ocurre antes de que el usuario abra el enlace, no después del fraude.</p>
        </div>
    </div>

    <div class="grid-three-columns">
        <article class="feature-card">
            <div class="feature-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="4" y="7" width="16" height="12" rx="3"></rect>
                    <path d="M12 3v4"></path>
                    <path d="M9 13h.01M15 13h.01"></path>
                </svg>
            </div>
            <h3>Protección pre-clic</h3>
            <p>El usuario no tiene que copiar enlaces. El sistema intercepta el correo entrante y evalúa los hipervínculos antes de que la víctima interactúe.</p>
        </article>

        <article class="feature-card">
            <div class="feature-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="4" y="10" width="16" height="10" rx="2.5"></rect>
                    <path d="M8 10V7a4 4 0 018 0v3"></path>
                    <path d="M12 14v2"></path>
                </svg>
            </div>
            <h3>Resguardo de IP del servidor SMTP</h3>
            <p>La IP pública del servidor que envió el correo spam se custodia para el dictamen pericial oficial.</p>
        </article>

        <article class="feature-card">
            <div class="feature-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 11.5a8.4 8.4 0 01-12.2 7.5L3 21l1.9-5.6A8.5 8.5 0 1121 11.5z"></path>
                    <path d="M8.5 11h7M8.5 14h4"></path>
                </svg>
            </div>
            <h3>Canal de alerta WhatsApp</h3>
            <p>Notificación push inmediata con botón WhatsApp al usuario tan pronto un correo malicioso aterriza en la bandeja.</p>
        </article>
    </div>
</section>

<script>
    (function () {
        var form = document.getElementById('protectForm');
        var emailInput = document.getElementById('userEmailInput');
        var protectedEmail = document.getElementById('protectedEmail');
        var toast = document.getElementById('protectToast');
        if (!form || !emailInput || !toast) return;

        var timer = null;

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            var email = emailInput.value.trim();
            if (!email) return;

            var label = toast.querySelector('strong');
            if (label) label.textContent = email;
            if (protectedEmail) protectedEmail.textContent = email;

            toast.classList.add('is-visible');
            clearTimeout(timer);
            timer = setTimeout(function () {
                toast.classList.remove('is-visible');
            }, 6000);
        });
    })();
</script>
