const fs = require('fs');

let html = fs.readFileSync('index.html', 'utf8');

// 1. Update switchTab function to scroll to top and call all admin loaders
const oldSwitchTab = `function switchTab(tabId) {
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

            if (tabId === 'admin') {
                if (typeof renderAdminRules === 'function') renderAdminRules();
                if (typeof renderAdminLogs === 'function') renderAdminLogs();
                if (typeof initAdminChartTooltips === 'function') initAdminChartTooltips();
            }

            // REGLA: En el panel de Administrador NO se muestra el bot (solo para usuarios normales y portada)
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

const newSwitchTab = `function switchTab(tabId) {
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

            // Scroll suave hacia arriba para visualizar inmediatamente la cabecera del panel seleccionado
            window.scrollTo({ top: 0, behavior: 'smooth' });

            if (tabId === 'admin') {
                if (typeof loadAdminDataFromApi === 'function') loadAdminDataFromApi();
                if (typeof renderAdminRules === 'function') renderAdminRules();
                if (typeof renderAdminUsers === 'function') renderAdminUsers();
                if (typeof renderAdminScansTable === 'function') renderAdminScansTable();
                if (typeof renderAdminLogs === 'function') renderAdminLogs();
                if (typeof initAdminChartTooltips === 'function') initAdminChartTooltips();
            }

            // REGLA: En el panel de Administrador NO se muestra el bot (solo para usuarios normales y portada)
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

if (html.includes(oldSwitchTab)) {
    html = html.replace(oldSwitchTab, newSwitchTab);
    console.log('✅ switchTab successfully upgraded!');
} else {
    console.log('⚠️ Could not find exact oldSwitchTab string, trying regex match...');
    const switchTabRegex = /function switchTab\(tabId\) \{[\s\S]*?mascot\.style\.display = 'flex';[\s\S]*?\}\s*\}\s*\}/;
    if (switchTabRegex.test(html)) {
        html = html.replace(switchTabRegex, newSwitchTab);
        console.log('✅ switchTab replaced via regex!');
    } else {
        console.log('❌ Failed to replace switchTab');
    }
}

// 2. Add Hash Navigation to DOMContentLoaded
const hashCheckSnippet = `
            // Soporte para apertura directa vía URL hash (#admin o ?tab=admin)
            const urlHash = (window.location.hash || '').replace('#', '').toLowerCase();
            const urlParams = new URLSearchParams(window.location.search);
            const tabParam = urlParams.get('tab');
            if (urlHash === 'admin' || urlHash === 'portal-interno' || tabParam === 'admin') {
                setTimeout(() => switchTab('admin'), 80);
            }
`;

if (!html.includes('urlHash === \'admin\'')) {
    html = html.replace("selectEmail(interceptedEmails[0]);", "selectEmail(interceptedEmails[0]);\n" + hashCheckSnippet);
    console.log('✅ Added hash navigation check to DOMContentLoaded');
}

// 3. Add sleek "Mando SOC" button in navbar actions
const targetNavAction = `<span class="status-chip"><i class="dot"></i> Sensor Heurístico Online</span>`;
const newNavAction = `<span class="status-chip"><i class="dot"></i> Sensor Heurístico Online</span>
                <button class="btn btn-sm" onclick="openAdminPortalModal()" style="border:1px solid rgba(239,68,68,0.45); background:rgba(239,68,68,0.12); color:#fca5a5; font-weight:600; display:inline-flex; align-items:center; gap:6px; cursor:pointer;" title="Acceso al Portal de Administración SOC (100% Real)">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="13" height="13"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                    <span>Mando SOC</span>
                </button>`;

if (!html.includes('Mando SOC</span>') && html.includes(targetNavAction)) {
    html = html.replace(targetNavAction, newNavAction);
    console.log('✅ Added Mando SOC button to navbar');
}

fs.writeFileSync('index.html', html, 'utf8');
console.log('✅ index.html updated successfully! Length:', html.length);
