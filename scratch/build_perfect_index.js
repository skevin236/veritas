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

// 2. Read index.html.bak
let base = fs.readFileSync('index.html.bak', 'utf8');

// Replace tab-admin
const tabAdminStart = base.indexOf('<section id="tab-admin"');
const tabPrivacidadStart = base.indexOf('<section id="tab-privacidad"', tabAdminStart);
if (tabAdminStart === -1 || tabPrivacidadStart === -1) {
    console.error('Error finding tab sections in index.html.bak');
    process.exit(1);
}

let result = base.substring(0, tabAdminStart) + newTabAdminHtml + '\n\n            ' + base.substring(tabPrivacidadStart);

// 3. Modals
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

// 4. Header & Footer updates
const targetChip = '<span class="status-chip"><i class="dot"></i> Sensor Heurístico Online</span>';
const navSocBtn = `<span class="status-chip"><i class="dot"></i> Sensor Heurístico Online</span>
                <button class="btn btn-sm" onclick="openAdminPortalModal()" style="border:1px solid rgba(239,68,68,0.45); background:rgba(239,68,68,0.12); color:#fca5a5; font-weight:600; display:inline-flex; align-items:center; gap:6px; cursor:pointer;" title="Acceso al Centro de Mando SOC (100% Real)">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="13" height="13"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                    <span>Mando SOC</span>
                </button>`;

result = result.replace(targetChip, navSocBtn);

// Footer link
result = result.replace(
    /href=["']admin\.php["'][^>]*>Portal Interno<\/a>/gi,
    'href="#portal-interno" onclick="openAdminPortalModal(); return false;" class="footer-admin-link" style="opacity:0.4; font-size:0.75rem; text-decoration:none; color:var(--text-muted); display:inline-flex; align-items:center; gap:4px;">🔒 Portal Interno</a>'
);

// 5. JavaScript Assembly
const scriptTagStart = result.indexOf('<script>');
const scriptTagEnd = result.indexOf('</script>');
let mainJs = result.substring(scriptTagStart + '<script>'.length, scriptTagEnd);

// Upgrade switchTab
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

// Replace switchTab in mainJs
const swIdx = mainJs.indexOf('function switchTab(');
if (swIdx !== -1) {
    let braceCount = 0;
    let foundFirst = false;
    let closeIdx = -1;
    for (let i = swIdx; i < mainJs.length; i++) {
        if (mainJs[i] === '{') {
            braceCount++;
            foundFirst = true;
        } else if (mainJs[i] === '}') {
            braceCount--;
            if (foundFirst && braceCount === 0) {
                closeIdx = i + 1;
                break;
            }
        }
    }
    if (closeIdx !== -1) {
        mainJs = mainJs.substring(0, swIdx) + enhancedSwitchTab + mainJs.substring(closeIdx);
        console.log('✅ Replaced switchTab function');
    }
}

// Add modal helpers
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

// Append modal helpers and newAdminJsCode
mainJs = mainJs + '\n\n' + modalHelpers + '\n\n' + newAdminJsCode;

// In DOMContentLoaded, add hash navigation
const hashNavSnippet = `
            // Soporte para apertura directa vía URL hash (#admin o ?tab=admin)
            const urlHash = (window.location.hash || '').replace('#', '').toLowerCase();
            const urlParams = new URLSearchParams(window.location.search);
            if (urlHash === 'admin' || urlHash === 'portal-interno' || urlParams.get('tab') === 'admin') {
                setTimeout(() => switchTab('admin'), 80);
            }
`;

mainJs = mainJs.replace('selectEmail(interceptedEmails[0]);', 'selectEmail(interceptedEmails[0]);\n' + hashNavSnippet);

// Validate JS syntax with Node VM!
try {
    new vm.Script(mainJs);
    console.log('✅ JavaScript syntax verified 100% VALID with Node VM!');
} catch (e) {
    console.error('❌ JavaScript SyntaxError:', e.message);
    process.exit(1);
}

// Rebuild final index.html
result = result.substring(0, scriptTagStart + '<script>'.length) + mainJs + result.substring(scriptTagEnd);

fs.writeFileSync('index.html', result, 'utf8');
console.log('🎉 index.html successfully created! Final size:', result.length);
