const fs = require('fs');

const upgradeScript = fs.readFileSync('C:\\Users\\Admin\\.gemini\\antigravity\\brain\\64d4b6ef-fc6e-41c8-a1a1-cbe2781b5064\\scratch\\upgrade_tab_admin.js', 'utf8');
const lines = upgradeScript.split('\n');

let line594 = lines[593];
const backtickIdx3 = line594.indexOf('`');
lines[593] = line594.substring(backtickIdx3 + 1);
let newAdminJsCode = lines.slice(593, 1215).join('\n').replace(/\n`$/, '');

console.log('Last 20 lines of newAdminJsCode:');
const jsLines = newAdminJsCode.split('\n');
console.log(jsLines.slice(-20).join('\n'));
