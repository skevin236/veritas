const fs = require('fs');

const upgradeScript = fs.readFileSync('C:\\Users\\Admin\\.gemini\\antigravity\\brain\\64d4b6ef-fc6e-41c8-a1a1-cbe2781b5064\\scratch\\upgrade_tab_admin.js', 'utf8');
const lines = upgradeScript.split('\n');

let line9 = lines[8];
lines[8] = line9.substring(line9.indexOf('`') + 1);
const newTabAdminHtml = lines.slice(8, 531).join('\n');

let line532 = lines[531];
lines[531] = line532.substring(line532.indexOf('`') + 1);
const addUserModalHtml = lines.slice(531, 590).join('\n');

console.log('newTabAdminHtml has <script>:', newTabAdminHtml.includes('<script'));
console.log('addUserModalHtml has <script>:', addUserModalHtml.includes('<script'));
