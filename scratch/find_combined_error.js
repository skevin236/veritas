const fs = require('fs');
const vm = require('vm');

// Let's run build_clean_master up to validation and locate the error
const upgradeScript = fs.readFileSync('C:\\Users\\Admin\\.gemini\\antigravity\\brain\\64d4b6ef-fc6e-41c8-a1a1-cbe2781b5064\\scratch\\upgrade_tab_admin.js', 'utf8');
const lines = upgradeScript.split('\n');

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

const baseHtml = fs.readFileSync('index.html.bak', 'utf8');
const firstScriptEnd = baseHtml.indexOf('</script>');
const secondScriptStart = baseHtml.indexOf('<script>', firstScriptEnd);
const secondScriptEnd = baseHtml.indexOf('</script>', secondScriptStart);
let appScript = baseHtml.substring(secondScriptStart + '<script>'.length, secondScriptEnd);

// Let's test appScript alone first
try {
    new vm.Script(appScript);
    console.log('Original appScript alone is VALID');
} catch (e) {
    console.log('Original appScript error:', e.message);
}

// Let's test newAdminJsCode alone
try {
    new vm.Script(newAdminJsCode);
    console.log('newAdminJsCode alone is VALID');
} catch (e) {
    console.log('newAdminJsCode error:', e.message);
}

// Now let's test with switchTab replaced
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

            // Scroll suave hacia arriba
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

const swIdx = appScript.indexOf('function switchTab(');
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
appScript = appScript.substring(0, swIdx) + enhancedSwitchTab + appScript.substring(closeIdx);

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

const combined = appScript + '\n\n' + modalHelpers + '\n\n' + newAdminJsCode;
const combinedLines = combined.split('\n');
for (let i = 1; i < combinedLines.length; i++) {
    try {
        new vm.Script(combinedLines.slice(0, i).join('\n'));
    } catch (err) {
        if (!err.message.includes('Unexpected end of input')) {
            console.log(`Error at line ${i}: ${err.message}`);
            console.log(combinedLines.slice(Math.max(0, i - 4), i + 4).join('\n'));
            break;
        }
    }
}
