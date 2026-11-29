<?php
/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - VISTA ADMIN: sales.php
 * Reporte de Pagos, Transacciones y Pasarelas Wompi / Nequi
 * ==============================================================================
 */
?>

<div class="admin-sales">
    <div class="page-head">
        <div class="page-head-main">
            <span class="role-chip role-chip--admin">Perfil C · Reporte de ventas</span>
            <h1 class="page-title">Control financiero y pasarelas de pago</h1>
            <p class="page-sub">
                Registro contable de suscripciones comercializadas mediante Wompi (Bancolombia) y Nequi Negocios,
                con firma criptográfica SHA-256.
            </p>
        </div>
        <div class="page-actions">
            <a href="<?= BASE_URL ?>/index.php?route=admin/dashboard" class="btn btn-outline">Volver al dashboard</a>
        </div>
    </div>

    <!-- Métricas Financieras -->
    <div class="metric-grid">
        <article class="metric-card is-blue">
            <div class="metric-top">
                <span class="metric-label">Total recaudado · COP</span>
                <span class="metric-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3v18M8 7h6a3 3 0 010 6H8h7"></path>
                    </svg>
                </span>
            </div>
            <div class="metric-value">$<?= number_format($salesStats['total_recaudado'], 0, ',', '.') ?></div>
            <p class="metric-foot">Transacciones procesadas: <strong><?= $salesStats['total_ventas'] ?></strong></p>
        </article>

        <article class="metric-card is-success">
            <div class="metric-top">
                <span class="metric-label">Wompi · Bancolombia</span>
                <span class="metric-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="6" width="18" height="12" rx="3"></rect>
                        <path d="M3 10h18"></path>
                    </svg>
                </span>
            </div>
            <div class="metric-value is-accent">$<?= number_format($salesStats['wompi_total'], 0, ',', '.') ?></div>
            <p class="metric-foot">Tarjetas de crédito, débito y PSE</p>
        </article>

        <article class="metric-card">
            <div class="metric-top">
                <span class="metric-label">Nequi Negocios</span>
                <span class="metric-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="4" y="4" width="6" height="6" rx="1.5"></rect>
                        <rect x="14" y="4" width="6" height="6" rx="1.5"></rect>
                        <rect x="4" y="14" width="6" height="6" rx="1.5"></rect>
                        <path d="M14 14h6v6h-6z"></path>
                    </svg>
                </span>
            </div>
            <div class="metric-value">$<?= number_format($salesStats['nequi_total'], 0, ',', '.') ?></div>
            <p class="metric-foot">Billetera digital y código QR</p>
        </article>
    </div>

    <!-- Listado de Transacciones -->
    <section class="card card-flush">
        <div class="card-head">
            <div>
                <h3>Historial transaccional</h3>
                <p>Todas las operaciones se confirman mediante transacciones PDO y webhooks cifrados.</p>
            </div>
            <span class="chip chip-neutral"><?= count($transactions) ?> registros</span>
        </div>

        <?php if (empty($transactions)): ?>
            <div class="empty-state">
                <strong>Sin transacciones</strong>
                No se registran pagos en el sistema todavía.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Referencia</th>
                            <th>Plan</th>
                            <th>Monto</th>
                            <th>Pasarela</th>
                            <th>Cliente</th>
                            <th>Estado</th>
                            <th>Fecha</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $trx): ?>
                            <tr>
                                <td><code><?= htmlspecialchars($trx['referencia_pasarela']) ?></code></td>
                                <td><strong><?= htmlspecialchars($trx['nombre_plan']) ?></strong></td>
                                <td>$<?= number_format($trx['monto'], 0, ',', '.') ?> COP</td>
                                <td>
                                    <span class="chip <?= $trx['pasarela'] === 'wompi' ? 'chip-neutral' : 'chip-neutral' ?>">
                                        <?= strtoupper(htmlspecialchars($trx['pasarela'])) ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($trx['usuario_nombre'] ?? 'Cliente público') ?></td>
                                <td><span class="badge-status-<?= strtolower($trx['estado']) ?>"><?= htmlspecialchars($trx['estado']) ?></span></td>
                                <td><small class="text-muted"><?= htmlspecialchars($trx['creado_en']) ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
