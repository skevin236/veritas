<?php
/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - VISTA ADMIN: users.php
 * Administración de cuentas y personal pericial (Admin, Analista, Cliente)
 * ==============================================================================
 */
?>

<div class="admin-users">
    <div class="page-head">
        <div class="page-head-main">
            <span class="role-chip role-chip--admin">Perfil C · Administración de personal</span>
            <h1 class="page-title">Cuentas de usuarios y perfiles de acceso</h1>
            <p class="page-sub">
                Gestión de credenciales con cifrado BCRYPT y asignación de roles operativos.
            </p>
        </div>
        <div class="page-actions">
            <a href="<?= BASE_URL ?>/index.php?route=admin/dashboard" class="btn btn-outline">Volver al dashboard</a>
        </div>
    </div>

    <section class="card card-flush">
        <div class="card-head">
            <div>
                <h3>Directorio de usuarios registrados</h3>
                <p>
                    Privilegios por rol: <strong>admin</strong> (control total), <strong>analista</strong> (telemetría y peritajes)
                    y <strong>cliente</strong> (consulta y suscripciones).
                </p>
            </div>
            <span class="chip chip-neutral"><?= count($users) ?> cuentas</span>
        </div>

        <?php if (empty($users)): ?>
            <div class="empty-state">
                <strong>Sin usuarios</strong>
                Aún no hay cuentas registradas en la plataforma.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre / razón social</th>
                            <th>Correo institucional</th>
                            <th>Rol asignado</th>
                            <th>Fecha de alta</th>
                            <th>Modificar rol</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td><span class="text-muted">#<?= $u['id'] ?></span></td>
                                <td><strong><?= htmlspecialchars($u['nombre']) ?></strong></td>
                                <td><?= htmlspecialchars($u['email']) ?></td>
                                <td>
                                    <span class="role-chip role-chip--<?= $u['rol'] === 'admin' ? 'admin' : ($u['rol'] === 'analista' ? 'analyst' : 'client') ?>">
                                        <?= strtoupper(htmlspecialchars($u['rol'])) ?>
                                    </span>
                                </td>
                                <td><small class="text-muted"><?= substr($u['creado_en'], 0, 10) ?></small></td>
                                <td>
                                    <form action="<?= BASE_URL ?>/index.php?route=admin/users/update-role" method="POST" class="inline-form">
                                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                        <select name="rol" class="form-control" aria-label="Rol de <?= htmlspecialchars($u['nombre']) ?>">
                                            <option value="cliente" <?= $u['rol'] === 'cliente' ? 'selected' : '' ?>>Cliente</option>
                                            <option value="analista" <?= $u['rol'] === 'analista' ? 'selected' : '' ?>>Analista</option>
                                            <option value="admin" <?= $u['rol'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-secondary">Actualizar</button>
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
