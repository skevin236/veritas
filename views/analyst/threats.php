<?php
/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - VISTA ANALISTA: threats.php
 * Consola forense de amenazas con telemetría de red avanzada (IP, GeoIP y DOM)
 * ==============================================================================
 */
?>

<div class="analyst-console">
    <div class="page-head">
        <div class="page-head-main">
            <span class="role-chip role-chip--analyst">Perfil B · Analista forense</span>
            <h1 class="page-title">Consola técnica de telemetría y ciberamenazas</h1>
            <p class="page-sub">
                Acceso irrestricto a direcciones IP públicas, resolución DNS, ASN, inspección profunda de campos DOM
                y control de la lista de bloqueo.
            </p>
        </div>
        <div class="page-actions">
            <a href="<?= BASE_URL ?>/index.php?route=home" class="btn btn-outline">Nuevo escaneo manual</a>
        </div>
    </div>

    <!-- Sección 1: Amenazas Activas con Telemetría Completa -->
    <section class="card card-flush">
        <div class="card-head">
            <div>
                <h3>Detección forense de sitios sospechosos y phishing</h3>
                <p>Radicados con resolución de IP real, país de alojamiento y auditoría DOM.</p>
            </div>
            <span class="telemetry-flag">Telemetría visible</span>
        </div>

        <?php if (empty($threats)): ?>
            <div class="empty-state">
                <strong>Cola pericial vacía</strong>
                No hay amenazas registradas por el momento.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Radicado</th>
                            <th>Dominio / URL</th>
                            <th>IP pública real</th>
                            <th>País / hosting</th>
                            <th>Score DOM</th>
                            <th>Lista negra</th>
                            <th>Acciones forenses</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($threats as $t):
                            $detalles = $t['detalles'] ?? [];
                        ?>
                            <tr>
                                <td><code><?= htmlspecialchars($t['radicado']) ?></code></td>
                                <td>
                                    <span class="cell-stack">
                                        <strong><?= htmlspecialchars($t['dominio']) ?></strong>
                                        <small><?= htmlspecialchars(substr($t['url'], 0, 45)) ?>...</small>
                                    </span>
                                </td>
                                <td>
                                    <span class="ip-chip"><?= htmlspecialchars($t['ip_host'] ?: '0.0.0.0') ?></span>
                                </td>
                                <td>
                                    <span class="cell-stack">
                                        <span><?= htmlspecialchars($t['pais']) ?></span>
                                        <small><?= htmlspecialchars($t['hosting']) ?></small>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge-status-<?= $t['estado'] ?>">
                                        <?= $t['score'] ?>/100
                                    </span>
                                </td>
                                <td>
                                    <?php if (!empty($t['esta_bloqueado'])): ?>
                                        <span class="badge-status-critico">Bloqueado</span>
                                    <?php else: ?>
                                        <small class="text-muted">En observación</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="row-actions">
                                        <!-- Enlace a PDF oficial -->
                                        <a href="<?= BASE_URL ?>/api/pdf_export.php?radicado=<?= urlencode($t['radicado']) ?>"
                                           target="_blank"
                                           class="btn btn-sm btn-outline"
                                           title="Generar informe pericial oficial">
                                            PDF
                                        </a>

                                        <!-- Botón de Bloqueo Manual -->
                                        <?php if (empty($t['esta_bloqueado'])): ?>
                                            <form action="<?= BASE_URL ?>/index.php?route=analyst/block" method="POST" style="display:inline;" onsubmit="return confirm('¿Confirmar bloqueo pericial para este dominio?');">
                                                <input type="hidden" name="analisis_id" value="<?= $t['id'] ?>">
                                                <input type="hidden" name="dominio" value="<?= htmlspecialchars($t['dominio']) ?>">
                                                <input type="hidden" name="motivo" value="Confirmación pericial por suplantación de identidad y exfiltración de credenciales.">
                                                <button type="submit" class="btn btn-sm btn-danger" title="Actualizar lista de bloqueo">Bloquear</button>
                                            </form>
                                        <?php else: ?>
                                            <form action="<?= BASE_URL ?>/index.php?route=analyst/unblock" method="POST" style="display:inline;">
                                                <input type="hidden" name="dominio" value="<?= htmlspecialchars($t['dominio']) ?>">
                                                <button type="submit" class="btn btn-sm btn-secondary" title="Remover de lista de bloqueo">Desbloquear</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <div class="grid-two-columns">
        <!-- Sección 2: Solicitudes de Dictámenes Formales (Mesa Pericial) -->
        <section class="card card-flush">
            <div class="card-head">
                <div>
                    <h3>Solicitudes formales de dictamen</h3>
                    <p>Estados: pendiente, generado y entregado vía canal WhatsApp.</p>
                </div>
            </div>

            <?php if (empty($requests)): ?>
                <div class="empty-state">
                    <strong>Sin solicitudes</strong>
                    No hay órdenes de dictamen pendientes.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Orden</th>
                                <th>Radicado / solicitante</th>
                                <th>WhatsApp</th>
                                <th>Estado</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($requests as $r): ?>
                                <tr>
                                    <td><span class="text-muted">#<?= $r['id'] ?></span></td>
                                    <td>
                                        <span class="cell-stack">
                                            <strong><?= htmlspecialchars($r['radicado']) ?></strong>
                                            <small><?= htmlspecialchars($r['cliente_nombre']) ?></small>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $r['whatsapp']) ?>" target="_blank" rel="noopener" style="color:var(--color-whatsapp);font-weight:600;">
                                            <?= htmlspecialchars($r['whatsapp']) ?>
                                        </a>
                                    </td>
                                    <td><span class="badge-status-<?= $r['estado'] ?>"><?= strtoupper($r['estado']) ?></span></td>
                                    <td>
                                        <form action="<?= BASE_URL ?>/index.php?route=analyst/update-report" method="POST" class="inline-form">
                                            <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                            <select name="estado" class="form-control" aria-label="Estado de la solicitud <?= $r['id'] ?>">
                                                <option value="pendiente" <?= $r['estado'] === 'pendiente' ? 'selected' : '' ?>>Pendiente</option>
                                                <option value="generado" <?= $r['estado'] === 'generado' ? 'selected' : '' ?>>Generado</option>
                                                <option value="entregado" <?= $r['estado'] === 'entregado' ? 'selected' : '' ?>>Entregado</option>
                                            </select>
                                            <button type="submit" class="btn btn-sm btn-secondary">OK</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <!-- Sección 3: Histórico de Dominios Bloqueados -->
        <section class="card card-flush">
            <div class="card-head">
                <div>
                    <h3>Lista negra forense</h3>
                    <p>Dominios confirmados como fraudulentos con bloqueo inmediato de consultas.</p>
                </div>
                <span class="chip chip-danger"><?= count($blockedList) ?> bloqueados</span>
            </div>

            <?php if (empty($blockedList)): ?>
                <div class="empty-state">
                    <strong>Sin dominios bloqueados</strong>
                    La lista negra está limpia.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Dominio</th>
                                <th>Motivo pericial</th>
                                <th>Fecha</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($blockedList as $b): ?>
                                <tr>
                                    <td><code><?= htmlspecialchars($b['dominio']) ?></code></td>
                                    <td><small class="text-muted"><?= htmlspecialchars($b['motivo']) ?></small></td>
                                    <td><small class="text-muted"><?= substr($b['fecha_bloqueo'], 0, 10) ?></small></td>
                                    <td>
                                        <form action="<?= BASE_URL ?>/index.php?route=analyst/unblock" method="POST" onsubmit="return confirm('¿Remover este dominio de la lista de bloqueo?');">
                                            <input type="hidden" name="dominio" value="<?= htmlspecialchars($b['dominio']) ?>">
                                            <button type="submit" class="btn btn-sm btn-outline">Liberar</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>
