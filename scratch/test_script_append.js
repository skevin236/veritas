const fs = require('fs');
const vm = require('vm');

const upgradeScript = fs.readFileSync('C:\\Users\\Admin\\.gemini\\antigravity\\brain\\64d4b6ef-fc6e-41c8-a1a1-cbe2781b5064\\scratch\\upgrade_tab_admin.js', 'utf8');
const lines = upgradeScript.split('\n');
let line9 = lines[8];
lines[8] = line9.substring(line9.indexOf('`') + 1);
const newTabAdminHtml = lines.slice(8, 531).join('\n');

let line532 = lines[531];
lines[531] = line532.substring(line532.indexOf('`') + 1);
const addUserModalHtml = lines.slice(531, 590).join('\n');

let line594 = lines[593];
lines[593] = line594.substring(line594.indexOf('`') + 1);
let newAdminJsCode = lines.slice(593, 1214).join('\n');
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

let doc = fs.readFileSync('index.html.bak', 'utf8');

const origSwitchTab = `        function switchTab(tabId) {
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

            window.scrollTo({ top: 0, behavior: 'smooth' });
        }`;

const enhancedSwitchTab = `        function switchTab(tabId) {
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

            window.scrollTo({ top: 0, behavior: 'smooth' });

            if (tabId === 'admin') {
                if (typeof loadAdminDataFromApi === 'function') loadAdminDataFromApi();
                if (typeof renderAdminRules === 'function') renderAdminRules();
                if (typeof renderAdminUsers === 'function') renderAdminUsers();
                if (typeof renderAdminScansTable === 'function') renderAdminScansTable();
                if (typeof renderAdminLogs === 'function') renderAdminLogs();
                if (typeof initAdminChartTooltips === 'function') initAdminChartTooltips();
            }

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

doc = doc.replace(origSwitchTab, enhancedSwitchTab);

// Replace tab-admin
const tabAdminStart = doc.indexOf('<section id="tab-admin"');
const tabPrivacidadStart = doc.indexOf('<section id="tab-privacidad"', tabAdminStart);
doc = doc.substring(0, tabAdminStart) + newTabAdminHtml + '\n\n            ' + doc.substring(tabPrivacidadStart);

// Now test adding admin script block to doc:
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

        window.addEventListener('DOMContentLoaded', () => {
            const urlHash = (window.location.hash || '').replace('#', '').toLowerCase();
            const urlParams = new URLSearchParams(window.location.search);
            if (urlHash === 'admin' || urlHash === 'portal-interno' || urlParams.get('tab') === 'admin') {
                setTimeout(() => switchTab('admin'), 80);
            }
        });
`;

// Append script block at the end before </body>
const scriptBlock = '\n    <script>\n' + modalHelpers + '\n\n' + newAdminJsCode + '\n    </script>\n';
doc = doc.replace('</body>', scriptBlock + '</body>');

const scripts = doc.match(/<script[\s\S]*?>([\s\S]*?)<\/script>/gi);
console.log('Total scripts in doc:', scripts.length);
scripts.forEach((s, i) => {
    const code = s.replace(/<script[\s\S]*?>/i, '').replace(/<\/script>/i, '');
    try {
        new vm.Script(code);
        console.log(`Script #${i+1} (${code.length} bytes): VALID`);
    } catch(e) {
        console.log(`Script #${i+1} ERROR:`, e.message);
    }
});
