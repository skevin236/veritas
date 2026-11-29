const fs = require('fs');
const vm = require('vm');

const upgradeScript = fs.readFileSync('C:\\Users\\Admin\\.gemini\\antigravity\\brain\\64d4b6ef-fc6e-41c8-a1a1-cbe2781b5064\\scratch\\upgrade_tab_admin.js', 'utf8');
const lines = upgradeScript.split('\n');
let line9 = lines[8];
lines[8] = line9.substring(line9.indexOf('`') + 1);
const newTabAdminHtml = lines.slice(8, 531).join('\n');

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

// Step 1: tab-admin replacement
const tabAdminStart = doc.indexOf('<section id="tab-admin"');
const tabPrivacidadStart = doc.indexOf('<section id="tab-privacidad"', tabAdminStart);
doc = doc.substring(0, tabAdminStart) + newTabAdminHtml + '\n\n            ' + doc.substring(tabPrivacidadStart);

function testScripts(stepName) {
    const scripts = doc.match(/<script[\s\S]*?>([\s\S]*?)<\/script>/gi);
    console.log(`--- ${stepName} (Scripts: ${scripts.length}) ---`);
    scripts.forEach((s, i) => {
        const code = s.replace(/<script[\s\S]*?>/i, '').replace(/<\/script>/i, '');
        try {
            new vm.Script(code);
            console.log(`Script #${i+1}: VALID`);
        } catch(e) {
            console.log(`Script #${i+1} ERROR:`, e.message);
        }
    });
}

testScripts('After tab-admin replacement');
