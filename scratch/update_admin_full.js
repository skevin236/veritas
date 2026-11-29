const fs = require('fs');
const path = require('path');

const adminPath = path.join(__dirname, '..', 'admin.php');
let content = fs.readFileSync(adminPath, 'utf8');

// 1. ADD POST ACTIONS
const postAnchor = "    // C3. ELIMINAR USUARIO (DELETE)";
const newPostActions = `    // C4. BLOQUEAR / DESBLOQUEAR USUARIO
    if ($action === 'toggle_user_block' && $pdo) {
        $userId = (int)($_POST['user_id'] ?? 0);
        $nuevoEstado = $_POST['nuevo_estado'] ?? 'bloqueado';
        $motivo = trim($_POST['motivo_bloqueo'] ?? 'Suspensión manual por directiva del Administrador');
        if ($userId === 1) {
            $_SESSION['flash_msg'] = "Acción denegada: El Super Administrador no puede ser bloqueado.";
            $_SESSION['flash_type'] = "danger";
        } elseif ($userId > 1) {
            if ($nuevoEstado === 'bloqueado') {
                $pdo->prepare("UPDATE usuarios SET estado = 'bloqueado', motivo_bloqueo = ? WHERE id = ?")->execute([$motivo, $userId]);
                $_SESSION['flash_msg'] = "Usuario #$userId bloqueado del sistema preventivamente.";
                $_SESSION['flash_type'] = "warning";
            } else {
                $pdo->prepare("UPDATE usuarios SET estado = 'activo', motivo_bloqueo = NULL, otp_intentos = 0 WHERE id = ?")->execute([$userId]);
                $_SESSION['flash_msg'] = "Usuario #$userId reactivado y desbloqueado con éxito.";
                $_SESSION['flash_type'] = "success";
            }
        }
        header('Location: admin.php#tab-users');
        exit;
    }

    // C5. ACREDITACIÓN / REVISIÓN DE PERITO FORENSE
    if ($action === 'review_perito' && $pdo) {
        $userId = (int)($_POST['user_id'] ?? 0);
        $decision = $_POST['decision'] ?? 'aprobar';
        $obs = trim($_POST['observaciones_soc'] ?? 'Aprobación de credenciales periciales');

        if ($userId > 0) {
            if ($decision === 'aprobar') {
                $pdo->prepare("UPDATE usuarios SET estado = 'activo', rol = 'analista' WHERE id = ?")->execute([$userId]);
                $pdo->prepare("UPDATE peritos_certificaciones SET estado_acreditacion = 'aprobado', observaciones_soc = ? WHERE usuario_id = ?")->execute([$obs, $userId]);
                $_SESSION['flash_msg'] = "Acreditación aprobada para el Perito #$userId. Cuenta activada con privilegios forenses.";
                $_SESSION['flash_type'] = "success";
            } else {
                $pdo->prepare("UPDATE usuarios SET estado = 'bloqueado', motivo_bloqueo = ? WHERE id = ?")->execute(["Acreditación pericial rechazada: " . $obs, $userId]);
                $pdo->prepare("UPDATE peritos_certificaciones SET estado_acreditacion = 'rechazado', observaciones_soc = ? WHERE usuario_id = ?")->execute([$obs, $userId]);
                $_SESSION['flash_msg'] = "Acreditación rechazada y cuenta #$userId bloqueada por inconsistencias.";
                $_SESSION['flash_type'] = "danger";
            }
        }
        header('Location: admin.php#tab-users');
        exit;
    }

    // C6. BANEAR IP DESDE RADAR DE SEGURIDAD
    if ($action === 'ban_security_ip' && $pdo) {
        $ip = trim($_POST['ip_origen'] ?? '');
        $motivo = trim($_POST['motivo'] ?? 'Ataque o intento de clonación neutralizado por el Administrador');
        if (!empty($ip)) {
            $analistaId = $_SESSION['admin_user']['id'] ?? 1;
            try {
                $pdo->prepare("INSERT INTO dominios_bloqueados (dominio, motivo, analista_id) VALUES (?, ?, ?)")->execute([$ip, $motivo, $analistaId]);
            } catch (Exception $e) {}
            $pdo->prepare("UPDATE alertas_seguridad SET bloqueado = 1 WHERE ip_origen = ?")->execute([$ip]);
            $_SESSION['flash_msg'] = "IP hostil $ip neutralizada y agregada a la Lista Negra.";
            $_SESSION['flash_type'] = "warning";
        }
        header('Location: admin.php#tab-metrics');
        exit;
    }

`;

if (!content.includes("if ($action === 'toggle_user_block'")) {
    content = content.replace(postAnchor, newPostActions + postAnchor);
    console.log("✅ Added POST handlers to admin.php");
}

// 2. UPDATE QUERIES
const oldUserQuery = '$usersList = $pdo->query("SELECT id, nombre, email, rol, creado_en FROM usuarios ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);';
const newUserQuery = `$usersList = $pdo->query("SELECT id, nombre, email, rol, perfil_tipo, estado, plan, creditos_restantes, creditos_totales, cedula, tarjeta_profesional, diploma_archivo, diploma_hash, motivo_bloqueo, creado_en FROM usuarios ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
    $securityAlerts = $pdo->query("SELECT a.*, u.nombre as usuario_nombre, u.email as usuario_email FROM alertas_seguridad a LEFT JOIN usuarios u ON a.usuario_id = u.id ORDER BY a.id DESC LIMIT 40")->fetchAll(PDO::FETCH_ASSOC);`;

if (content.includes(oldUserQuery)) {
    content = content.replace(oldUserQuery, newUserQuery);
    console.log("✅ Updated users and alerts queries");
}

// 3. RADAR DE SEGURIDAD EN TAB-METRICS
const radarHtml = `
            <!-- RADAR DE SEGURIDAD SOC: SUPERVISIÓN EN VIVO & ANTI-CLONACIÓN -->
            <div class="panel-card" style="margin-top:1.25rem;">
                <div class="panel-head">
                    <div>
                        <div class="panel-title" style="display:flex; align-items:center; gap:8px;">
                            <span style="display:inline-block; width:8px; height:8px; border-radius:50%; background:#ef4444; box-shadow:0 0 10px #ef4444;"></span>
                            Radar de Seguridad SOC: Supervisión en Vivo &amp; Anti-Clonación
                        </div>
                        <div class="panel-sub">Detección de honeypots, ataques de fuerza bruta OTP, abuso de límites y herramientas automáticas de clonación.</div>
                    </div>
                    <span class="badge badge-danger"><?= count($securityAlerts ?? []) ?> Eventos Registrados</span>
                </div>

                <div class="table-wrap">
                    <table class="soc-table">
                        <thead>
                            <tr>
                                <th>Fecha &amp; Hora</th>
                                <th>IP Origen</th>
                                <th>Tipo de Evento</th>
                                <th>Usuario Afectado</th>
                                <th>Detalle &amp; Payload Detectado</th>
                                <th>Nivel</th>
                                <th>Estado</th>
                                <th style="text-align:right;">Acción SOC</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($securityAlerts)): ?>
                                <tr>
                                    <td colspan="8" style="text-align:center; color:var(--text-dim); padding:1.5rem;">
                                        ✓ No se registran incidentes hostiles en los últimos ciclos de inspección.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($securityAlerts as $sa): ?>
                                    <tr>
                                        <td style="font-family:var(--font-mono); font-size:0.75rem; color:var(--text-dim); white-space:nowrap;"><?= $sa['creado_en'] ?></td>
                                        <td><code><?= htmlspecialchars($sa['ip_origen']) ?></code></td>
                                        <td>
                                            <?php
                                                $tipoLabels = [
                                                    'intento_clonacion' => '🕷️ Clonación / Scraper',
                                                    'honeypot_trap'     => '🪤 Trampa Honeypot',
                                                    'fuerza_bruta_otp'  => '🔒 Fuerza Bruta OTP',
                                                    'correo_desechable' => '🚫 Correo Desechable',
                                                    'limite_excedido'   => '⚡ Límite Plan Excedido'
                                                ];
                                                echo $tipoLabels[$sa['tipo_evento']] ?? htmlspecialchars($sa['tipo_evento']);
                                            ?>
                                        </td>
                                        <td>
                                            <?= !empty($sa['usuario_email']) ? htmlspecialchars($sa['usuario_email']) : '<span style="color:var(--text-dim);">Visitante Anónimo</span>' ?>
                                        </td>
                                        <td style="font-size:0.8rem; max-width:280px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="<?= htmlspecialchars($sa['descripcion'] . ' | Payload: ' . ($sa['payload_detectado'] ?? '')) ?>">
                                            <?= htmlspecialchars($sa['descripcion']) ?>
                                            <?php if (!empty($sa['payload_detectado'])): ?>
                                                <br><code style="font-size:0.7rem; color:#f87171;"><?= htmlspecialchars(substr($sa['payload_detectado'], 0, 45)) ?>...</code>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?= $sa['nivel'] === 'critico' ? 'danger' : 'warning' ?>">
                                                <?= strtoupper($sa['nivel']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?= $sa['bloqueado'] ? '<span style="color:#ef4444; font-weight:700;">● Bloqueado</span>' : '<span style="color:#fbbf24;">● Monitoreado</span>' ?>
                                        </td>
                                        <td style="text-align:right;">
                                            <?php if (!$sa['bloqueado']): ?>
                                                <form method="POST" action="admin.php" style="display:inline;">
                                                    <input type="hidden" name="admin_action" value="ban_security_ip">
                                                    <input type="hidden" name="ip_origen" value="<?= htmlspecialchars($sa['ip_origen']) ?>">
                                                    <input type="hidden" name="motivo" value="Ataque <?= htmlspecialchars($sa['tipo_evento']) ?> detectado por radar SOC">
                                                    <button type="submit" class="btn-sm-action btn-sm-danger" title="Aislar y bloquear esta IP inmediatamente">
                                                        🛑 Banear IP
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="badge" style="background:rgba(239,68,68,0.15); color:#fca5a5;">Neutralizado</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
`;

// Insert radarHtml right before the closing </div> of tab-metrics
const tabMetricsEndAnchor = "        <!-- ============================================================== -->\n        <!-- PESTAÑA 2: LISTA BLANCA & LISTA NEGRA (CRUD COMPLETO) -->";
if (!content.includes("Radar de Seguridad SOC: Supervisión en Vivo")) {
    content = content.replace(tabMetricsEndAnchor, radarHtml + "\n        </div>\n\n" + tabMetricsEndAnchor);
    // Also remove the extra </div> if needed or make sure tab-metrics structure matches
    console.log("✅ Added Security Radar to tab-metrics");
}

// 4. UPDATE USERS TABLE IN TAB-USERS
const oldUsersTable = `<table class="soc-table" id="table-users">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre Completo</th>
                                <th>Correo Electrónico</th>
                                <th>Rol Asignado</th>
                                <th>Fecha de Alta</th>
                                <th style="text-align:right;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($usersList as $u): ?>
                                <tr>
                                    <td><code>#<?= $u['id'] ?></code></td>
                                    <td><strong><?= htmlspecialchars($u['nombre']) ?></strong></td>
                                    <td><?= htmlspecialchars($u['email']) ?></td>
                                    <td><span class="badge badge-<?= htmlspecialchars($u['rol']) ?>"><?= $u['rol'] === 'admin' ? 'ADMIN &amp; ANALISTA' : strtoupper($u['rol']) ?></span></td>
                                    <td style="font-family:var(--font-mono); color:var(--text-dim); font-size:0.75rem;"><?= $u['creado_en'] ?></td>
                                    <td style="text-align:right; white-space:nowrap;">
                                        <button class="btn-sm-action" onclick='openEditUserModal(<?= json_encode($u, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                            ✏️ Editar
                                        </button>
                                        <form method="POST" action="admin.php" style="display:inline;" onsubmit="return confirm('¿Seguro que deseas eliminar este usuario?');">
                                            <input type="hidden" name="admin_action" value="delete_user">
                                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                            <button type="submit" class="btn-sm-action btn-sm-danger">🗑️ Eliminar</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>`;

const newUsersTable = `<table class="soc-table" id="table-users">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre Completo</th>
                                <th>Correo Electrónico</th>
                                <th>Ficha / Perfil</th>
                                <th>Estado</th>
                                <th>Plan &amp; Créditos</th>
                                <th>Fecha de Alta</th>
                                <th style="text-align:right;">Acciones SOC</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($usersList as $u): ?>
                                <tr>
                                    <td><code>#<?= $u['id'] ?></code></td>
                                    <td><strong><?= htmlspecialchars($u['nombre']) ?></strong></td>
                                    <td><?= htmlspecialchars($u['email']) ?></td>
                                    <td>
                                        <?php 
                                            $perfilLabels = [
                                                'estudiante' => '🎓 Estudiante',
                                                'personal'   => '👤 Personal',
                                                'empresa'    => '🏢 Empresa',
                                                'perito'     => '⚖️ Perito Forense'
                                            ];
                                            echo $perfilLabels[$u['perfil_tipo'] ?? 'personal'] ?? '👤 Personal';
                                        ?>
                                    </td>
                                    <td>
                                        <?php if (($u['estado'] ?? 'activo') === 'bloqueado'): ?>
                                            <span class="badge" style="background:rgba(239,68,68,0.2); color:#fca5a5; border:1px solid rgba(239,68,68,0.4);" title="<?= htmlspecialchars($u['motivo_bloqueo'] ?? 'Bloqueado por directiva SOC') ?>">🔴 Bloqueado</span>
                                        <?php elseif (($u['estado'] ?? 'activo') === 'pendiente_otp'): ?>
                                            <span class="badge" style="background:rgba(245,158,11,0.2); color:#fde68a; border:1px solid rgba(245,158,11,0.4);">🟡 Pendiente OTP</span>
                                        <?php elseif (($u['estado'] ?? 'activo') === 'revision_perito'): ?>
                                            <span class="badge" style="background:rgba(192,132,252,0.25); color:#e9d5ff; border:1px solid rgba(192,132,252,0.5);">📋 Revisión Diploma</span>
                                        <?php else: ?>
                                            <span class="badge" style="background:rgba(16,185,129,0.2); color:#6ee7b7; border:1px solid rgba(16,185,129,0.4);">🟢 Activo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (($u['plan'] ?? 'gratis') === 'gratis'): ?>
                                            <span style="font-size:0.8rem; color:#94a3b8;">Free (<?= (int)($u['creditos_restantes'] ?? 3) ?>/3)</span>
                                        <?php else: ?>
                                            <span style="font-size:0.8rem; color:#38bdf8; font-weight:700;"><?= strtoupper($u['plan'] ?? 'PRO') ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-family:var(--font-mono); color:var(--text-dim); font-size:0.75rem;"><?= $u['creado_en'] ?></td>
                                    <td style="text-align:right; white-space:nowrap;">
                                        <?php if (($u['perfil_tipo'] ?? '') === 'perito' && ($u['estado'] ?? '') === 'revision_perito'): ?>
                                            <button class="btn-sm-action" style="background:rgba(168,85,247,0.2); color:#d8b4fe; border-color:rgba(168,85,247,0.4);" onclick='openReviewPeritoModal(<?= json_encode($u, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                                📜 Validar Diploma
                                            </button>
                                        <?php endif; ?>

                                        <?php if ($u['id'] > 1): ?>
                                            <form method="POST" action="admin.php" style="display:inline;">
                                                <input type="hidden" name="admin_action" value="toggle_user_block">
                                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                                <input type="hidden" name="nuevo_estado" value="<?= ($u['estado'] ?? 'activo') === 'bloqueado' ? 'activo' : 'bloqueado' ?>">
                                                <button type="submit" class="btn-sm-action <?= ($u['estado'] ?? 'activo') === 'bloqueado' ? '' : 'btn-sm-danger' ?>" title="<?= ($u['estado'] ?? 'activo') === 'bloqueado' ? 'Desbloquear acceso' : 'Suspender cuenta' ?>">
                                                    <?= ($u['estado'] ?? 'activo') === 'bloqueado' ? '🟢 Desbloquear' : '🛑 Bloquear' ?>
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <button class="btn-sm-action" onclick='openEditUserModal(<?= json_encode($u, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                            ✏️ Editar
                                        </button>
                                        <?php if ($u['id'] > 1): ?>
                                            <form method="POST" action="admin.php" style="display:inline;" onsubmit="return confirm('¿Seguro que deseas eliminar este usuario?');">
                                                <input type="hidden" name="admin_action" value="delete_user">
                                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                                <button type="submit" class="btn-sm-action btn-sm-danger" title="Eliminar definitivamente">🗑️</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>`;

if (content.includes(oldUsersTable)) {
    content = content.replace(oldUsersTable, newUsersTable);
    console.log("✅ Updated users table HTML");
}

// 5. MODAL PARA ACREDITACIÓN DE PERITOS
const modalPeritoHtml = `
    <!-- MODAL DE REVISIÓN Y ACREDITACIÓN DE DIPLOMA DE PERITOS -->
    <div id="modalReviewPerito" class="modal-backdrop">
        <div class="modal-box" style="max-width:560px;">
            <div class="modal-header">
                <div class="modal-title" style="display:flex; align-items:center; gap:8px;">
                    <span>⚖️</span> Acreditación y Validación de Diploma Pericial
                </div>
                <button type="button" class="modal-close-btn" onclick="closeReviewPeritoModal()">✕</button>
            </div>
            <form method="POST" action="admin.php">
                <input type="hidden" name="admin_action" value="review_perito">
                <input type="hidden" name="user_id" id="revPeritoUserId">

                <div class="modal-body" style="display:flex; flex-direction:column; gap:14px;">
                    <div style="background:var(--bg-base); border:1px solid var(--border); border-radius:8px; padding:12px; font-size:0.85rem;">
                        <div><strong>Perito Postulante:</strong> <span id="revPeritoNombre"></span></div>
                        <div style="margin-top:4px;"><strong>Correo:</strong> <span id="revPeritoEmail" style="color:var(--cyan);"></span></div>
                        <div style="margin-top:4px;"><strong>Cédula:</strong> <span id="revPeritoCedula"></span></div>
                        <div style="margin-top:4px;"><strong>Tarjeta Profesional / Matrícula:</strong> <span id="revPeritoTarjeta"></span></div>
                    </div>

                    <div style="background:rgba(56,189,248,0.06); border:1px solid rgba(56,189,248,0.2); border-radius:8px; padding:12px; font-size:0.8rem;">
                        <div style="font-weight:700; color:var(--cyan); margin-bottom:6px;">Inspección Criptográfica del Diploma</div>
                        <div><strong>Archivo subido:</strong> <span id="revPeritoArchivo"></span></div>
                        <div style="margin-top:4px; word-break:break-all;"><strong>Hash SHA-256:</strong> <code id="revPeritoHash" style="color:#bae6fd; font-size:0.75rem;"></code></div>
                        <div style="margin-top:10px;" id="revPeritoDownloadContainer"></div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Observaciones Técnicas del Administrador SOC</label>
                        <input type="text" name="observaciones_soc" id="revPeritoObs" class="form-input" value="Credenciales y diploma pericial verificados conforme a normativa forense." required>
                    </div>

                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px; margin-top:8px;">
                        <button type="submit" name="decision" value="aprobar" class="btn-act btn-primary" style="background:#10b981; border-color:#059669; justify-content:center;">
                            🟢 Aprobar Acreditación
                        </button>
                        <button type="submit" name="decision" value="rechazar" class="btn-act btn-danger" style="justify-content:center;">
                            🔴 Rechazar / Marcar Fraude
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
`;

if (!content.includes('id="modalReviewPerito"')) {
    content = content.replace('</body>', modalPeritoHtml + '\n</body>');
    console.log("✅ Added modalReviewPerito modal HTML");
}

// 6. JAVASCRIPT FUNCTIONS FOR PERITO MODAL
const jsPeritoScript = `
        function openReviewPeritoModal(u) {
            document.getElementById('revPeritoUserId').value = u.id || '';
            document.getElementById('revPeritoNombre').innerText = u.nombre || '';
            document.getElementById('revPeritoEmail').innerText = u.email || '';
            document.getElementById('revPeritoCedula').innerText = u.cedula || 'No registrada';
            document.getElementById('revPeritoTarjeta').innerText = u.tarjeta_profesional || 'No registrada';
            document.getElementById('revPeritoArchivo').innerText = u.diploma_archivo || 'Documento adjunto';
            document.getElementById('revPeritoHash').innerText = u.diploma_hash || 'Sin hash calculado';
            
            const dlContainer = document.getElementById('revPeritoDownloadContainer');
            if (u.diploma_archivo) {
                dlContainer.innerHTML = '<a href="uploads/diplomas/' + encodeURIComponent(u.diploma_archivo) + '" target="_blank" class="btn-act btn-outline" style="font-size:0.78rem;">📂 Abrir Diploma / Certificado Original</a>';
            } else {
                dlContainer.innerHTML = '<span style="color:var(--text-dim);">Sin archivo digital vinculado</span>';
            }
            document.getElementById('modalReviewPerito').classList.add('active');
        }

        function closeReviewPeritoModal() {
            document.getElementById('modalReviewPerito').classList.remove('active');
        }
`;

if (!content.includes('function openReviewPeritoModal')) {
    content = content.replace('</script>', jsPeritoScript + '\n</script>');
    console.log("✅ Added JavaScript helpers for modalReviewPerito");
}

fs.writeFileSync(adminPath, content, 'utf8');
console.log("🎉 admin.php successfully updated with Onboarding, Peritos & Security Radar!");
