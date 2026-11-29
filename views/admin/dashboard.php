<?php
/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - VISTA ADMIN: dashboard.php
 * Panel ejecutivo de amenazas neutralizadas y supervisión del sistema
 * ==============================================================================
 */
?>

<div class="admin-dashboard">
    <div class="page-head">
        <div class="page-head-main">
            <span class="role-chip role-chip--admin">Perfil C · Administrador</span>
            <h1 class="page-title">Panel ejecutivo de seguridad y auditoría</h1>
            <p class="page-sub">
                Supervisión global de amenazas neutralizadas, control de suscripciones y dictámenes periciales.
            </p>
        </div>

        <div class="page-actions">
            <a href="<?= BASE_URL ?>/index.php?route=admin/sales" class="btn btn-outline">Reporte de pagos</a>
            <a href="<?= BASE_URL ?>/index.php?route=admin/brands" class="btn btn-primary">Lista blanca de marcas</a>
        </div>
    </div>

    <!-- Tarjetas de Métricas Ejecutivas -->
    <div class="metric-grid">
        <article class="metric-card is-blue">
            <div class="metric-top">
                <span class="metric-label">Total auditorías</span>
                <span class="metric-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="7"></circle>
                        <path d="M20 20l-3.5-3.5"></path>
                    </svg>
                </span>
            </div>
            <div class="metric-value"><?= $stats['total_analisis'] ?></div>
            <p class="metric-foot">Promedio de riesgo heurístico: <strong><?= $stats['promedio_riesgo'] ?> / 100</strong></p>
        </article>

        <article class="metric-card is-danger">
            <div class="metric-top">
                <span class="metric-label">Phishing detectado</span>
                <span class="metric-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3l7 3v5.5c0 4.3-2.9 7.6-7 9.5-4.1-1.9-7-5.2-7-9.5V6l7-3z"></path>
                        <path d="M12 9v4M12 16h.01"></path>
                    </svg>
                </span>
            </div>
            <div class="metric-value is-accent"><?= $stats['criticos'] ?></div>
            <p class="metric-foot">Dominios bloqueados activamente: <strong><?= $stats['bloqueados_total'] ?></strong></p>
        </article>

        <article class="metric-card is-success">
            <div class="metric-top">
                <span class="metric-label">Recaudo suscripciones</span>
                <span class="metric-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="6" width="18" height="12" rx="3"></rect>
                        <path d="M3 10h18M7 15h3"></path>
                    </svg>
                </span>
            </div>
            <div class="metric-value is-accent">$<?= number_format($salesStats['total_recaudado'], 0, ',', '.') ?></div>
            <p class="metric-foot">Transacciones aprobadas: <strong><?= $salesStats['aprobadas'] ?></strong></p>
        </article>
    </div>

    <div class="grid-two-columns">
        <!-- Últimas Amenazas Detectadas -->
        <section class="card card-flush">
            <div class="card-head">
                <div>
                    <h3>Alertas recientes de phishing</h3>
                    <p>Últimos hallazgos registrados por el motor heurístico.</p>
                </div>
                <a href="<?= BASE_URL ?>/index.php?route=analyst/threats" class="btn btn-outline btn-sm">Ver consola</a>
            </div>

            <?php if (empty($recentThreats)): ?>
                <div class="empty-state">
                    <strong>Sin amenazas recientes</strong>
                    No se registran análisis de riesgo en este período.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Radicado</th>
                                <th>Dominio</th>
                                <th>Riesgo</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentThreats as $t): ?>
                                <tr>
                                    <td><code><?= htmlspecialchars($t['radicado']) ?></code></td>
                                    <td><strong><?= htmlspecialchars($t['dominio']) ?></strong></td>
                                    <td><span class="badge-status-<?= $t['estado'] ?>"><?= $t['score'] ?>/100</span></td>
                                    <td><small class="text-muted"><?= strtoupper($t['estado']) ?></small></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <!-- Resumen de Personal y Dictámenes -->
        <section class="card card-flush">
            <div class="card-head">
                <div>
                    <h3>Personal y cuentas</h3>
                    <p>Distribución de perfiles con acceso a la plataforma.</p>
                </div>
                <a href="<?= BASE_URL ?>/index.php?route=admin/users" class="btn btn-outline btn-sm">Gestionar</a>
            </div>

            <div class="card-body">
                <div class="stat-tiles" style="margin-top:0;">
                    <div class="stat-tile">
                        <strong><?= $userStats['admin'] ?></strong>
                        <small>Administradores</small>
                    </div>
                    <div class="stat-tile">
                        <strong><?= $userStats['analista'] ?></strong>
                        <small>Analistas forenses</small>
                    </div>
                    <div class="stat-tile">
                        <strong><?= $userStats['cliente'] ?></strong>
                        <small>Clientes activos</small>
                    </div>
                </div>

                <h4 class="subhead">Control operativo de dictámenes PDF</h4>
                <p>Solicitudes canalizadas vía WhatsApp y plataforma.</p>

                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Radicado</th>
                                <th>Cliente</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentRequests)): ?>
                                <tr>
                                    <td colspan="3" class="text-muted">No hay solicitudes registradas.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recentRequests as $rq): ?>
                                    <tr>
                                        <td><code><?= htmlspecialchars($rq['radicado']) ?></code></td>
                                        <td><?= htmlspecialchars($rq['cliente_nombre']) ?></td>
                                        <td><span class="badge-status-<?= $rq['estado'] ?>"><?= strtoupper($rq['estado']) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
</div>
