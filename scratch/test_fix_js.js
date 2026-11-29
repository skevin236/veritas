const fs = require('fs');
const vm = require('vm');

const upgradeScript = fs.readFileSync('C:\\Users\\Admin\\.gemini\\antigravity\\brain\\64d4b6ef-fc6e-41c8-a1a1-cbe2781b5064\\scratch\\upgrade_tab_admin.js', 'utf8');
const lines = upgradeScript.split('\n');

let line594 = lines[593];
const backtickIdx3 = line594.indexOf('`');
lines[593] = line594.substring(backtickIdx3 + 1);
let newAdminJsCode = lines.slice(593, 1215).join('\n').replace(/\n`$/, '');

// Fix Let's Encrypt -> Let Encrypt or Let\'s Encrypt
newAdminJsCode = newAdminJsCode.replace(/Let\\*'s Encrypt/g, "Let\\'s Encrypt");

try {
    new vm.Script(newAdminJsCode);
    console.log('✅ newAdminJsCode is 100% VALID after fix!');
} catch (e) {
    console.log('Still error:', e.message);
}
