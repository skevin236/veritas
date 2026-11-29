<?php
/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - VISTA CLIENTE: checkout_planes.php
 * Pasarela de Planes Comerciales con integración Wompi y Nequi Negocios
 * ==============================================================================
 */
?>

<div class="checkout-page">
    <div class="page-head page-head--center">
        <span class="eyebrow"><span class="eyebrow-dot"></span>Planes de suscripción pericial</span>
        <h1 class="page-title" style="margin-top:1rem;">Proteja su organización con dictámenes forenses certificados</h1>
        <p class="page-sub">
            Acceso a telemetría de red avanzada, auditoría profunda de DOM y dictámenes periciales ilimitados en PDF.
        </p>
    </div>

    <!-- Selección de Planes -->
    <div class="plan-grid">
        <?php foreach ($plans as $plan):
            $isFeatured = (str_contains(strtolower($plan['nombre_plan']), 'profesional'));
            $isFree = ((float)$plan['precio'] == 0);
        ?>
            <article class="plan-card <?= $isFeatured ? 'is-featured' : '' ?>">
                <?php if ($isFeatured): ?>
                    <span class="plan-ribbon">Más elegido</span>
                <?php endif; ?>

                <header>
                    <h3 class="plan-name"><?= htmlspecialchars($plan['nombre_plan']) ?></h3>
                    <p class="plan-desc"><?= htmlspecialchars($plan['descripcion']) ?></p>
                </header>

                <div class="plan-price">
                    <?php if ($isFree): ?>
                        <span class="plan-amount">Gratis</span>
                        <span class="plan-cur">5 días de prueba</span>
                    <?php else: ?>
                        <span class="plan-amount">$<?= number_format($plan['precio'], 0, ',', '.') ?></span>
                        <span class="plan-cur">COP</span>
                    <?php endif; ?>
                </div>

                <ul class="plan-features">
                    <li>Vigencia: <strong><?= $plan['vigencia_dias'] ?> días</strong></li>
                    <li>Dictámenes PDF: <strong><?= $plan['solicitudes_incluidas'] == -1 ? 'Ilimitados' : $plan['solicitudes_incluidas'] . ' incluidos' ?></strong></li>
                    <li>Monitoreo automatizado de spam con IA</li>
                    <li><?= $isFree ? 'Sin ingresar tarjeta de crédito' : 'Asistencia pericial directa por WhatsApp' ?></li>
                </ul>

                <button type="button"
                        class="btn <?= $isFeatured ? 'btn-primary' : 'btn-secondary' ?> btn-block select-plan-btn"
                        data-plan-id="<?= $plan['id'] ?>"
                        data-plan-name="<?= htmlspecialchars($plan['nombre_plan']) ?>"
                        data-plan-price="<?= $plan['precio'] ?>">
                    <?= $isFree ? 'Iniciar prueba gratis (5 días)' : 'Seleccionar este plan' ?>
                </button>
            </article>
        <?php endforeach; ?>
    </div>

    <!-- Contenedor del Formulario de Pago y Pasarelas -->
    <div class="card card-flush pay-card" id="paymentSection">
        <div class="card-head">
            <div>
                <h2>Finalizar suscripción</h2>
                <p>Transacciones cifradas con validación de firma SHA-256 en webhooks de Wompi y Nequi.</p>
            </div>
            <span class="chip chip-neutral">Pago seguro</span>
        </div>

        <div class="card-body">
            <form action="<?= BASE_URL ?>/index.php?route=payment/initiate" method="POST" id="checkoutForm">
                <input type="hidden" name="plan_id" id="selectedPlanInput" value="<?= $selectedPlanId ?>">

                <div class="form-group">
                    <label class="form-label" for="selectedPlanDisplay">Plan elegido</label>
                    <input type="text" id="selectedPlanDisplay" class="form-control" readonly value="Cargando plan seleccionado...">
                </div>

                <div class="form-group">
                    <span class="form-label">Método / pasarela de pago</span>
                    <div class="pay-methods">
                        <label class="pay-method">
                            <input type="radio" name="pasarela" value="wompi" checked>
                            <span class="pay-method-body">
                                <strong>Wompi <small>(Bancolombia)</small></strong>
                                <span>Tarjetas crédito, débito y PSE</span>
                            </span>
                        </label>

                        <label class="pay-method">
                            <input type="radio" name="pasarela" value="nequi">
                            <span class="pay-method-body">
                                <strong>Nequi Negocios</strong>
                                <span>Pago vía QR / push inmediato</span>
                            </span>
                        </label>
                    </div>
                </div>

                <?php if (!$currentUser): ?>
                    <div class="notice-privacy">
                        <small>[INFO] No ha iniciado sesión. La suscripción se vinculará como cliente invitado o puede
                        <a href="<?= BASE_URL ?>/index.php?route=login">iniciar sesión</a> para asignarlo a su cuenta pericial.</small>
                    </div>
                <?php endif; ?>

                <button type="submit" class="btn btn-primary btn-lg btn-block">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="4" y="10" width="16" height="10" rx="2.5"></rect>
                        <path d="M8 10V7a4 4 0 018 0v3"></path>
                    </svg>
                    Proceder al pago seguro
                </button>

                <p class="pay-secure">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3l7 3v5.5c0 4.3-2.9 7.6-7 9.5-4.1-1.9-7-5.2-7-9.5V6l7-3z"></path>
                    </svg>
                    Cifrado TLS · firma SHA-256 verificada en cada webhook
                </p>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const planButtons = document.querySelectorAll('.select-plan-btn');
    const planInput = document.getElementById('selectedPlanInput');
    const planDisplay = document.getElementById('selectedPlanDisplay');
    const paymentSection = document.getElementById('paymentSection');

    function selectPlan(id, name, price, button) {
        planInput.value = id;
        planDisplay.value = name + ' — $' + Number(price).toLocaleString('es-CO') + ' COP';

        document.querySelectorAll('.plan-card').forEach(card => card.classList.remove('is-active'));
        if (button && button.closest('.plan-card')) {
            button.closest('.plan-card').classList.add('is-active');
        }

        paymentSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    planButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            selectPlan(this.dataset.planId, this.dataset.planName, this.dataset.planPrice, this);
        });
    });

    // Inicializar con el primer botón
    if (planButtons.length > 0) {
        const first = planButtons[0];
        selectPlan(first.dataset.planId, first.dataset.planName, first.dataset.planPrice, first);
    }
});
</script>
