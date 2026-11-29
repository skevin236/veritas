const fs = require('fs');

const upgradeScript = fs.readFileSync('C:\\Users\\Admin\\.gemini\\antigravity\\brain\\64d4b6ef-fc6e-41c8-a1a1-cbe2781b5064\\scratch\\upgrade_tab_admin.js', 'utf8');
const lines = upgradeScript.split('\n');

let line9 = lines[8];
lines[8] = line9.substring(line9.indexOf('`') + 1);
const newTabAdminHtml = lines.slice(8, 531).join('\n');

const baseHtml = fs.readFileSync('index.html.bak', 'utf8');

// Find all <script> in baseHtml
let pos = 0;
const scriptsInBase = [];
while ((pos = baseHtml.indexOf('<script', pos)) !== -1) {
    scriptsInBase.push(pos);
    pos += 7;
}
console.log('Script tag positions in baseHtml:', scriptsInBase);

let result = baseHtml;
const tabAdminStart = result.indexOf('<section id="tab-admin"');
const tabPrivacidadStart = result.indexOf('<section id="tab-privacidad"', tabAdminStart);
result = result.substring(0, tabAdminStart) + newTabAdminHtml + '\n\n            ' + result.substring(tabPrivacidadStart);

let pos2 = 0;
const scriptsInResult = [];
while ((pos2 = result.indexOf('<script', pos2)) !== -1) {
    scriptsInResult.push(pos2);
    pos2 += 7;
}
console.log('Script tag positions in result:', scriptsInResult);
