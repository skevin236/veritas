const fs = require('fs');
const vm = require('vm');

// Read upgrade script components
const upgradeScript = fs.readFileSync('C:\\Users\\Admin\\.gemini\\antigravity\\brain\\64d4b6ef-fc6e-41c8-a1a1-cbe2781b5064\\scratch\\upgrade_tab_admin.js', 'utf8');

// Extract newTabAdminHtml
const htmlStart = upgradeScript.indexOf('const newTabAdminHtml = `') + 'const newTabAdminHtml = `'.length;
const htmlEnd = upgradeScript.indexOf('`;\n\n// 2. MODAL DE NUEVO USUARIO', htmlStart);
const newTabAdminHtml = upgradeScript.substring(htmlStart, htmlEnd);

// Extract addUserModalHtml
const modalStart = upgradeScript.indexOf('const addUserModalHtml = `') + 'const addUserModalHtml = `'.length;
const modalEnd = upgradeScript.indexOf('`;\n\n// 3. JAVASCRIPT DEL PANEL', modalStart);
const addUserModalHtml = upgradeScript.substring(modalStart, modalEnd);

// Extract newAdminJsCode
const jsStart = upgradeScript.indexOf('const newAdminJsCode = `') + 'const newAdminJsCode = `'.length;
const jsEnd = upgradeScript.indexOf('`;\n\n// ==========================================\n// VERIFICACIÓN Y ESCRITURA', jsStart);
let newAdminJsCode = upgradeScript.substring(jsStart, jsEnd);

console.log('Extracted newTabAdminHtml length:', newTabAdminHtml.length);
console.log('Extracted addUserModalHtml length:', addUserModalHtml.length);
console.log('Extracted newAdminJsCode length:', newAdminJsCode.length);

// Read current index.html
let html = fs.readFileSync('index.html', 'utf8');

// 1. Replace tab-admin
const tabAdminStart = html.indexOf('<section id="tab-admin"');
if (tabAdminStart === -1) {
    console.error('Error: <section id="tab-admin" not found');
    process.exit(1);
}
const nextSection = html.indexOf('<section id="tab-privacidad"', tabAdminStart);
if (nextSection === -1) {
    console.error('Error: <section id="tab-privacidad" not found');
    process.exit(1);
}

const beforeTabAdmin = html.substring(0, tabAdminStart);
const afterTabAdmin = html.substring(nextSection);

html = beforeTabAdmin + newTabAdminHtml + '\n\n            ' + afterTabAdmin;
console.log('✅ Replaced tab-admin');

// 2. Ensure addUserModal is before </body>
if (!html.includes('id="addUserModal"')) {
    html = html.replace('</body>', addUserModalHtml + '\n</body>');
    console.log('✅ Added addUserModal before </body>');
}

// 3. Ensure addRuleModal is before </body>
if (!html.includes('id="addRuleModal"')) {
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
    </div>`;
    html = html.replace('</body>', addRuleModalHtml + '\n</body>');
    console.log('✅ Added addRuleModal before </body>');
}

// 4. Ensure JavaScript section has newAdminJsCode and clean switchTab
// Find the main <script> tag before </body>
const scriptStart = html.lastIndexOf('<script>');
const scriptEnd = html.lastIndexOf('</script>');
if (scriptStart === -1 || scriptEnd === -1) {
    console.error('Error finding main <script> tag');
    process.exit(1);
}

let scriptContent = html.substring(scriptStart + '<script>'.length, scriptEnd);

// Ensure switchTab scrolls to top and handles admin cleanly
const switchTabReplacement = `function switchTab(tabId) {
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

            // Scroll suave hacia arriba para que el usuario aprecie el dashboard inmediatamente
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

// Replace or add switchTab
if (scriptContent.includes('function switchTab(')) {
    const swIdx = scriptContent.indexOf('function switchTab(');
    const swEnd = scriptContent.indexOf('function ', swIdx + 20);
    // Find matching brace of switchTab
    let braceCount = 0;
    let foundFirst = false;
    let closeIdx = -1;
    for (let i = swIdx; i < scriptContent.length; i++) {
        if (scriptContent[i] === '{') {
            braceCount++;
            foundFirst = true;
        } else if (scriptContent[i] === '}') {
            braceCount--;
            if (foundFirst && braceCount === 0) {
                closeIdx = i + 1;
                break;
            }
        }
    }
    if (closeIdx !== -1) {
        scriptContent = scriptContent.substring(0, swIdx) + switchTabReplacement + scriptContent.substring(closeIdx);
        console.log('✅ Replaced switchTab cleanly');
    }
}

// Append newAdminJsCode if not already present
if (!scriptContent.includes('ADMIN EXECUTIVE DASHBOARD LOGIC')) {
    scriptContent = scriptContent + '\n\n' + newAdminJsCode;
    console.log('✅ Appended newAdminJsCode to main script');
} else {
    // Replace existing ADMIN EXECUTIVE DASHBOARD LOGIC block
    const adminIdx = scriptContent.indexOf('/* ============================ ADMIN EXECUTIVE DASHBOARD LOGIC');
    scriptContent = scriptContent.substring(0, adminIdx) + newAdminJsCode;
    console.log('✅ Updated existing newAdminJsCode in main script');
}

// Ensure openAddRuleModal and closeAddRuleModal exist
if (!scriptContent.includes('function openAddRuleModal')) {
    const modalFns = `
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
    scriptContent += modalFns;
    console.log('✅ Added modal helper functions');
}

// Hash check in DOMContentLoaded
if (!scriptContent.includes('urlHash === \'admin\'')) {
    const domLoadedIdx = scriptContent.indexOf("window.addEventListener('DOMContentLoaded'");
    if (domLoadedIdx !== -1) {
        const insertIdx = scriptContent.indexOf('});', domLoadedIdx);
        if (insertIdx !== -1) {
            const hashNavCode = `
            const urlHash = (window.location.hash || '').replace('#', '').toLowerCase();
            const urlParams = new URLSearchParams(window.location.search);
            if (urlHash === 'admin' || urlHash === 'portal-interno' || urlParams.get('tab') === 'admin') {
                setTimeout(() => switchTab('admin'), 80);
            }
            `;
            scriptContent = scriptContent.substring(0, insertIdx) + hashNavCode + scriptContent.substring(insertIdx);
            console.log('✅ Added hash navigation check to DOMContentLoaded');
        }
    }
}

// Validate script syntax with vm.Script!
try {
    new vm.Script(scriptContent);
    console.log('✅ JavaScript syntax verified 100% VALID! No syntax errors.');
} catch (e) {
    console.error('❌ JavaScript SyntaxError:', e.message);
    process.exit(1);
}

// Rebuild html
html = html.substring(0, scriptStart + '<script>'.length) + scriptContent + html.substring(scriptEnd);

// Add Mando SOC button in navbar
const targetChip = '<span class="status-chip"><i class="dot"></i> Sensor Heurístico Online</span>';
const navSocBtn = `<span class="status-chip"><i class="dot"></i> Sensor Heurístico Online</span>
                <button class="btn btn-sm" onclick="openAdminPortalModal()" style="border:1px solid rgba(239,68,68,0.45); background:rgba(239,68,68,0.12); color:#fca5a5; font-weight:600; display:inline-flex; align-items:center; gap:6px; cursor:pointer;" title="Acceso al Centro de Mando SOC (100% Real)">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="13" height="13"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                    <span>Mando SOC</span>
                </button>`;

if (html.includes(targetChip) && !html.includes('Mando SOC</span>')) {
    html = html.replace(targetChip, navSocBtn);
    console.log('✅ Added Mando SOC button to navbar');
}

fs.writeFileSync('index.html', html, 'utf8');
console.log('🎉 Successfully assembled index.html! File size:', html.length);
