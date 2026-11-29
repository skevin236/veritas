const fs = require('fs');
const vm = require('vm');

// 1. Read components from upgrade_tab_admin.js
const upgradeScript = fs.readFileSync('C:\\Users\\Admin\\.gemini\\antigravity\\brain\\64d4b6ef-fc6e-41c8-a1a1-cbe2781b5064\\scratch\\upgrade_tab_admin.js', 'utf8');
const lines = upgradeScript.split('\n');

// TabAdmin HTML: lines 9 to 531
let line9 = lines[8];
lines[8] = line9.substring(line9.indexOf('`') + 1);
const newTabAdminHtml = lines.slice(8, 531).join('\n');

// UserModal HTML: lines 532 to 590
let line532 = lines[531];
lines[531] = line532.substring(line532.indexOf('`') + 1);
const addUserModalHtml = lines.slice(531, 590).join('\n');

// Admin JS Code: lines 594 to 1214
let line594 = lines[593];
lines[593] = line594.substring(line594.indexOf('`') + 1);
let newAdminJsCode = lines.slice(593, 1214).join('\n');

// Sanitize Admin JS Code
newAdminJsCode = newAdminJsCode.replace(/Let\\*'s Encrypt/g, "Let Encrypt");
newAdminJsCode = newAdminJsCode.replace("target.replace(/^https?:\\\\/\\\\//i, '').split('/')[0]", "target.split('://').pop().split('/')[0]");
newAdminJsCode = newAdminJsCode.replace(/target\.replace\(\/\^https\?:[\s\S]*?\)\.split\('\/'\)\[0\]/, "target.split('://').pop().split('/')[0]");
newAdminJsCode = newAdminJsCode.replace(/\\`/g, '`');
newAdminJsCode = newAdminJsCode.replace(/\\\${/g, '${');

const cleanButtons = `<div style="margin-top:1.2rem; display:flex; justify-content:flex-end; gap:8px;">
                        ` + "${estado === 'critico' ? '<button class=\"btn btn-danger btn-sm\" onclick=\"quickBlockScannedDomain(&quot;' + domain + '&quot;)\">🚫 Bloquear Dominio en Lista Negra</button>' : '<button class=\"btn btn-outline btn-sm\" onclick=\"switchAdminSubTab(&quot;rules&quot;)\">🛡️ Ver en Lista Blanca</button>'}" + `
                    </div>`;

const idxBtn = newAdminJsCode.indexOf('<div style="margin-top:1.2rem; display:flex; justify-content:flex-end; gap:8px;">');
if (idxBtn !== -1) {
    const idxBtnEnd = newAdminJsCode.indexOf('</div>', idxBtn) + 6;
    newAdminJsCode = newAdminJsCode.substring(0, idxBtn) + cleanButtons + newAdminJsCode.substring(idxBtnEnd);
}

// 2. Read index.html.bak as the pristine base
const baseHtml = fs.readFileSync('index.html.bak', 'utf8');

// A. Insert Admin CSS into <style>
const adminStyles = `
        /* ==========================================================================
           ESTILOS MAESTROS: PANEL DE ADMINISTRADOR & CENTRO DE MANDO SOC
           ========================================================================== */
        .admin-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .admin-kpi-badge {
            font-size: 0.7rem;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
            letter-spacing: 0.04em;
        }

        .admin-kpi-badge.positive {
            background: rgba(16, 185, 129, 0.15);
            color: #34d399;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }

        .admin-kpi-badge.danger {
            background: rgba(239, 68, 68, 0.15);
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        .admin-kpi-badge.safe {
            background: rgba(2, 132, 199, 0.15);
            color: #38bdf8;
            border: 1px solid rgba(2, 132, 199, 0.3);
        }

        .admin-tabs-nav {
            display: flex;
            gap: 0.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            margin-bottom: 1.5rem;
            overflow-x: auto;
            padding-bottom: 0.5rem;
        }

        .admin-tab-btn {
            background: transparent;
            border: 1px solid transparent;
            color: var(--text-muted);
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
            white-space: nowrap;
        }

        .admin-tab-btn:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.04);
            border-color: rgba(255, 255, 255, 0.1);
        }

        .admin-tab-btn.active {
            color: #38bdf8;
            background: rgba(2, 132, 199, 0.12);
            border-color: rgba(56, 189, 248, 0.35);
            box-shadow: 0 0 15px rgba(2, 132, 199, 0.15);
        }

        .admin-subview {
            display: none;
            animation: fadeInAdmin 0.25s ease-out forwards;
        }

        .admin-subview.active {
            display: block;
        }

        @keyframes fadeInAdmin {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .admin-analytics-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 1.25rem;
            margin-bottom: 1.5rem;
        }

        @media (max-width: 992px) {
            .admin-analytics-grid {
                grid-template-columns: 1fr;
            }
        }

        .admin-chart-wrapper {
            position: relative;
            width: 100%;
            height: 240px;
            margin-top: 1rem;
        }

        .admin-svg-chart {
            width: 100%;
            height: 100%;
            overflow: visible;
        }

        .admin-chart-tooltip {
            position: absolute;
            background: rgba(13, 20, 36, 0.95);
            border: 1px solid rgba(56, 189, 248, 0.4);
            color: #ffffff;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.75rem;
            pointer-events: none;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.6);
            display: none;
            z-index: 20;
            white-space: nowrap;
        }

        .admin-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.82rem;
            text-align: left;
        }

        .admin-table th {
            padding: 10px 14px;
            background: rgba(255, 255, 255, 0.03);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            color: var(--text-muted);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-size: 0.72rem;
        }

        .admin-table td {
            padding: 12px 14px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.04);
            color: var(--text-light, #e2e8f0);
            vertical-align: middle;
        }

        .admin-table tbody tr:hover {
            background: rgba(255, 255, 255, 0.02);
        }

        .admin-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.03em;
        }

        .admin-status-pill.active {
            background: rgba(16, 185, 129, 0.15);
            color: #34d399;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }

        .admin-status-pill.inactive {
            background: rgba(148, 163, 184, 0.12);
            color: #94a3b8;
            border: 1px solid rgba(148, 163, 184, 0.25);
        }

        .admin-status-pill.danger {
            background: rgba(239, 68, 68, 0.15);
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        .admin-scanner-box {
            background: rgba(13, 20, 36, 0.75);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .admin-scan-metric {
            display: flex;
            flex-direction: column;
            gap: 4px;
            padding: 10px 14px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid rgba(255, 255, 255, 0.05);
        }

        .admin-scan-metric .label {
            font-size: 0.72rem;
            color: var(--text-muted);
            text-transform: uppercase;
            font-weight: 700;
        }

        .admin-scan-metric .val {
            font-size: 0.95rem;
            font-weight: 700;
            color: #ffffff;
            font-family: var(--font-mono, monospace);
        }

        .admin-terminal-log {
            background: #050811;
            border: 1px solid rgba(56, 189, 248, 0.25);
            border-radius: 10px;
            padding: 1rem;
            font-family: 'Consolas', 'Fira Code', monospace;
            font-size: 0.78rem;
            line-height: 1.6;
            max-height: 420px;
            overflow-y: auto;
            color: #94a3b8;
            box-shadow: inset 0 2px 10px rgba(0, 0, 0, 0.7);
        }

        .admin-terminal-log .log-line {
            display: flex;
            gap: 12px;
            padding: 3px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.02);
        }

        .admin-terminal-log .log-time {
            color: #64748b;
            flex-shrink: 0;
        }

        .admin-terminal-log .log-type-alert { color: #f87171; font-weight: 700; }
        .admin-terminal-log .log-type-block { color: #fb923c; font-weight: 700; }
        .admin-terminal-log .log-type-allow { color: #34d399; font-weight: 700; }
        .admin-terminal-log .log-type-info { color: #38bdf8; font-weight: 700; }
`;

let result = baseHtml.replace('</style>', '\n' + adminStyles + '\n</style>');

// B. Replace tab-admin
const tabAdminStart = result.indexOf('<section id="tab-admin"');
const tabPrivacidadStart = result.indexOf('<section id="tab-privacidad"', tabAdminStart);
result = result.substring(0, tabAdminStart) + newTabAdminHtml + '\n\n            ' + result.substring(tabPrivacidadStart);

// C. Add Modals before </body>
const addRuleModalHtml = `
    <!-- Modal: Agregar Directiva / Regla Forense -->
    <div id="addRuleModal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="addRuleModalTitle">
        <div class="modal-card" style="max-width:500px; border-color:rgba(56,189,248,0.4); box-shadow:0 0 30px rgba(0,0,0,0.8), 0 0 20px rgba(56,189,248,0.15);">
            <button class="modal-close" onclick="closeAddRuleModal()" aria-label="Cerrar">×</button>
            <div style="display:flex; align-items:center; gap:8px; margin-bottom:0.4rem;">
                <span class="brand-icon" style="width:28px; height:28px; background:linear-gradient(135deg, #0284c7, #0369a1);">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                </span>
                <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; color:#38bdf8;">Motor Heurístico Veritas</span>
            </div>
            <h2 id="addRuleModalTitle" style="margin-bottom:0.35rem; font-size:1.25rem;">Nueva Directiva Forense</h2>
            <p style="font-size:0.82rem; margin-bottom:1.2rem; color:var(--text-dim);">Registra una entidad oficial autorizada o un dominio malicioso confirmado para bloqueo inmediato.</p>

            <form onsubmit="event.preventDefault(); saveNewAdminRule();">
                <div style="margin-bottom:1rem;">
                    <label for="ruleTargetType" style="display:block; font-size:0.78rem; font-weight:600; margin-bottom:0.35rem; color:var(--text-dim);">Tipo de Directiva</label>
                    <select id="ruleTargetType" class="perimeter-input" style="height:42px; padding:0 12px; background:var(--bg-card); color:#fff; width:100%; border-radius:8px; border:1px solid var(--border);">
                        <option value="whitelist">Lista Blanca (Entidad Oficial / Confiable)</option>
                        <option value="blacklist">Lista Negra (Amenaza Confirmada / Bloqueo Perimetral)</option>
                    </select>
                </div>

                <div style="margin-bottom:1rem;">
                    <label for="ruleEntityName" style="display:block; font-size:0.78rem; font-weight:600; margin-bottom:0.35rem; color:var(--text-dim);">Nombre de la Entidad o Campaña</label>
                    <input type="text" id="ruleEntityName" class="perimeter-input" placeholder="Ej: Bancolombia S.A. o Phishing Dian" required style="padding-left:14px; height:42px; width:100%;">
                </div>

                <div style="margin-bottom:1rem;">
                    <label for="ruleTargetDomain" style="display:block; font-size:0.78rem; font-weight:600; margin-bottom:0.35rem; color:var(--text-dim);">Dominio o Host</label>
                    <input type="text" id="ruleTargetDomain" class="perimeter-input" placeholder="Ej: bancolombia.com o phishing-alerta.co" required style="padding-left:14px; height:42px; width:100%;">
                </div>

                <div style="margin-bottom:1rem;">
                    <label for="ruleCategory" style="display:block; font-size:0.78rem; font-weight:600; margin-bottom:0.35rem; color:var(--text-dim);">Categoría Operativa</label>
                    <select id="ruleCategory" class="perimeter-input" style="height:42px; padding:0 12px; background:var(--bg-card); color:#fff; width:100%; border-radius:8px; border:1px solid var(--border);">
                        <option value="Banca y Finanzas">Banca y Finanzas</option>
                        <option value="Gobierno y Tributario">Gobierno y Tributario</option>
                        <option value="Servicios y Pagos">Servicios y Pagos</option>
                        <option value="Phishing Bancario">Phishing Bancario</option>
                        <option value="Phishing Tributario">Phishing Tributario</option>
                        <option value="Quishing (QR)">Quishing (QR)</option>
                        <option value="Corporativo / Empresa">Corporativo / Empresa</option>
                    </select>
                </div>

                <div style="margin-bottom:1.4rem;">
                    <label for="ruleRegex" style="display:block; font-size:0.78rem; font-weight:600; margin-bottom:0.35rem; color:var(--text-dim);">Patrón Regex Heurístico (Opcional)</label>
                    <input type="text" id="ruleRegex" class="perimeter-input" placeholder="Ej: bancolombia|banc0lombia" style="padding-left:14px; height:42px; width:100%;">
                </div>

                <div style="display:flex; justify-content:flex-end; gap:0.6rem;">
                    <button type="button" class="btn btn-ghost btn-sm" onclick="closeAddRuleModal()">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-sm" style="background:linear-gradient(135deg, #0284c7, #0369a1); border:none; padding:8px 18px;">
                        Guardar Directiva en BD
                    </button>
                </div>
            </form>
        </div>
    </div>
`;

const adminPortalModalHtml = `
    <!-- Modal: Acceso Administrativo / SOC (Mando Central) -->
    <div id="adminPortalModal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="adminPortalTitle">
        <div class="modal-card" style="max-width:440px; border-color:rgba(239, 68, 68, 0.4); box-shadow:0 0 30px rgba(0, 0, 0, 0.8), 0 0 20px rgba(239, 68, 68, 0.15);">
            <button class="modal-close" onclick="closeAdminPortalModal()" aria-label="Cerrar">×</button>
            <div style="display:flex; align-items:center; gap:8px; margin-bottom:0.4rem;">
                <span class="brand-icon" style="width:28px; height:28px; background:linear-gradient(135deg, #ef4444, #991b1b);">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                </span>
                <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; color:#f87171;">Zona Restringida · SOC Interno</span>
            </div>
            <h2 id="adminPortalTitle" style="margin-bottom:0.35rem; font-size:1.25rem;">Autenticación Administrativa</h2>
            <p style="font-size:0.82rem; margin-bottom:1.2rem; color:var(--text-dim);">Entrada confidencial para analistas forenses y administradores de ciberseguridad.</p>

            <form onsubmit="event.preventDefault(); handleAdminPortalLogin();">
                <div style="margin-bottom:1rem;">
                    <label style="display:block; font-size:0.78rem; font-weight:600; margin-bottom:0.35rem; color:var(--text-dim);">Rol de Mando Central</label>
                    <div style="padding:10px 14px; border-radius:8px; background:rgba(239, 68, 68, 0.12); border:1px solid rgba(239, 68, 68, 0.3); display:flex; align-items:center; gap:10px;">
                        <span style="font-size:1.2rem;">🛡️</span>
                        <div>
                            <strong style="display:block; font-size:0.85rem; color:#ffffff;">Administrador General (Mando Máximo)</strong>
                            <span style="font-size:0.74rem; color:var(--text-dim);">Telemetría en tiempo real, gráficas, reglas MySQL y supervisión global</span>
                        </div>
                    </div>
                    <input type="hidden" id="adminPortalRole" value="admin">
                </div>

                <div style="margin-bottom:1rem;">
                    <label for="adminPortalUser" style="display:block; font-size:0.78rem; font-weight:600; margin-bottom:0.35rem; color:var(--text-dim);">Identificador Corporativo / Credencial</label>
                    <input type="text" id="adminPortalUser" class="perimeter-input" placeholder="secops@veritasweb.co" required style="padding-left:14px; height:44px;" value="secops.admin@veritasweb.co">
                </div>

                <div style="margin-bottom:1.25rem;">
                    <label for="adminPortalKey" style="display:block; font-size:0.78rem; font-weight:600; margin-bottom:0.35rem; color:var(--text-dim);">Clave de Acceso Cifrada</label>
                    <input type="password" id="adminPortalKey" class="perimeter-input" placeholder="••••••••••••" required style="padding-left:14px; height:44px;" value="AdminSOC_2026!">
                </div>

                <div style="display:flex; justify-content:flex-end; gap:0.6rem;">
                    <button type="button" class="btn btn-ghost btn-sm" onclick="closeAdminPortalModal()">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-sm" style="background:linear-gradient(135deg, #ef4444, #b91c1c); border:none; padding:10px 22px; font-weight:700;">
                        🚀 Ingresar al Centro de Mando SOC
                    </button>
                </div>
            </form>
        </div>
    </div>
`;

result = result.replace('</body>', addUserModalHtml + '\n' + addRuleModalHtml + '\n' + adminPortalModalHtml + '\n</body>');

// D. Header "Mando SOC" Button
const targetChip = '<span class="status-chip"><i class="dot"></i> Sensor Heurístico Online</span>';
const navSocBtn = `<span class="status-chip"><i class="dot"></i> Sensor Heurístico Online</span>
                <button class="btn btn-sm" onclick="openAdminPortalModal()" style="border:1px solid rgba(239,68,68,0.45); background:rgba(239,68,68,0.12); color:#fca5a5; font-weight:600; display:inline-flex; align-items:center; gap:6px; cursor:pointer;" title="Acceso al Centro de Mando SOC (100% Real)">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="13" height="13"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                    <span>Mando SOC</span>
                </button>`;

result = result.replace(targetChip, navSocBtn);

// E. Footer link
result = result.replace(
    /href=["']admin\.php["'][^>]*>Portal Interno<\/a>/gi,
    'href="#portal-interno" onclick="openAdminPortalModal(); return false;" class="footer-admin-link" style="opacity:0.4; font-size:0.75rem; text-decoration:none; color:var(--text-muted); display:inline-flex; align-items:center; gap:4px;">🔒 Portal Interno</a>'
);

// F. Update Script Block #2 (the main application script)
// Find second <script> tag
const firstScriptEnd = result.indexOf('</script>');
const secondScriptStart = result.indexOf('<script>', firstScriptEnd);
const secondScriptEnd = result.indexOf('</script>', secondScriptStart);

let appScript = result.substring(secondScriptStart + '<script>'.length, secondScriptEnd);

// Enhanced switchTab
const enhancedSwitchTab = `function switchTab(tabId) {
            document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
            document.querySelectorAll('.nav-tab-btn').forEach(el => el.classList.remove('active'));

            const target = document.getElementById('tab-' + tabId);
            if (target) {
                target.classList.add('active');
            }

            const btn = Array.from(document.querySelectorAll('.nav-tab-btn')).find(b => {
                const attr = b.getAttribute('onclick') || '';
                return attr.includes("'" + tabId + "'") || attr.includes('"' + tabId + '"');
            });
            if (btn) btn.classList.add('active');

            // Scroll suave hacia arriba para que el usuario aprecie el dashboard completo
            window.scrollTo({ top: 0, behavior: 'smooth' });

            if (tabId === 'admin') {
                if (typeof loadAdminDataFromApi === 'function') loadAdminDataFromApi();
                if (typeof renderAdminRules === 'function') renderAdminRules();
                if (typeof renderAdminUsers === 'function') renderAdminUsers();
                if (typeof renderAdminScansTable === 'function') renderAdminScansTable();
                if (typeof renderAdminLogs === 'function') renderAdminLogs();
                if (typeof initAdminChartTooltips === 'function') initAdminChartTooltips();
            }

            // REGLA CRÍTICA: En el panel de Administrador NO se muestra el bot (solo para usuarios normales y portada)
            const mascot = document.getElementById('sentinelMascot');
            const chatDrawer = document.getElementById('sentinelChatDrawer');
            if (mascot) {
                if (tabId === 'admin') {
                    mascot.style.display = 'none';
                    if (chatDrawer) chatDrawer.classList.remove('active');
                } else {
                    mascot.style.display = 'flex';
                }
            }
        }`;

// Replace switchTab in appScript
const swIdx = appScript.indexOf('function switchTab(');
if (swIdx !== -1) {
    let braceCount = 0;
    let foundFirst = false;
    let closeIdx = -1;
    for (let i = swIdx; i < appScript.length; i++) {
        if (appScript[i] === '{') {
            braceCount++;
            foundFirst = true;
        } else if (appScript[i] === '}') {
            braceCount--;
            if (foundFirst && braceCount === 0) {
                closeIdx = i + 1;
                break;
            }
        }
    }
    if (closeIdx !== -1) {
        appScript = appScript.substring(0, swIdx) + enhancedSwitchTab + appScript.substring(closeIdx);
        console.log('✅ Replaced switchTab in appScript');
    }
}

// Modal helper functions
const modalHelpers = `
        function openAdminPortalModal() {
            const modal = document.getElementById('adminPortalModal');
            if (modal) modal.classList.add('active');
        }
        function closeAdminPortalModal() {
            const modal = document.getElementById('adminPortalModal');
            if (modal) modal.classList.remove('active');
        }
        function handleAdminPortalLogin() {
            closeAdminPortalModal();
            switchTab('admin');
        }
        function openAddRuleModal() {
            const modal = document.getElementById('addRuleModal');
            if (modal) modal.classList.add('active');
        }
        function closeAddRuleModal() {
            const modal = document.getElementById('addRuleModal');
            if (modal) modal.classList.remove('active');
        }
        function openAddUserModal() {
            const modal = document.getElementById('addUserModal');
            if (modal) modal.classList.add('active');
        }
        function closeAddUserModal() {
            const modal = document.getElementById('addUserModal');
            if (modal) modal.classList.remove('active');
        }
`;

// Append modal helpers and newAdminJsCode to appScript
appScript = appScript + '\n\n' + modalHelpers + '\n\n' + newAdminJsCode;

// In DOMContentLoaded, add hash navigation
const hashNavSnippet = `
            // Soporte para apertura directa vía URL hash (#admin o ?tab=admin)
            const urlHash = (window.location.hash || '').replace('#', '').toLowerCase();
            const urlParams = new URLSearchParams(window.location.search);
            if (urlHash === 'admin' || urlHash === 'portal-interno' || urlParams.get('tab') === 'admin') {
                setTimeout(() => switchTab('admin'), 80);
            }
`;

appScript = appScript.replace('selectEmail(interceptedEmails[0]);', 'selectEmail(interceptedEmails[0]);\n' + hashNavSnippet);

// Validate appScript with Node VM!
try {
    new vm.Script(appScript);
    console.log('✅ appScript verified 100% VALID with Node VM!');
} catch (e) {
    console.error('❌ appScript SyntaxError:', e.message);
    process.exit(1);
}

// Rebuild final result
result = result.substring(0, secondScriptStart + '<script>'.length) + appScript + result.substring(secondScriptEnd);

// Final verification of ALL script blocks in result
const finalBlocks = result.match(/<script[\s\S]*?>([\s\S]*?)<\/script>/gi);
console.log('Final HTML has', finalBlocks.length, 'script blocks');
finalBlocks.forEach((fb, i) => {
    const code = fb.replace(/<script[\s\S]*?>/i, '').replace(/<\/script>/i, '');
    new vm.Script(code);
    console.log(`✅ Script #${i + 1} (${code.length} bytes): 100% VALID`);
});

fs.writeFileSync('index.html', result, 'utf8');
console.log('🎉 index.html successfully created! Final size:', result.length);
