const fs = require('fs');

const upgradeScript = fs.readFileSync('C:\\Users\\Admin\\.gemini\\antigravity\\brain\\64d4b6ef-fc6e-41c8-a1a1-cbe2781b5064\\scratch\\upgrade_tab_admin.js', 'utf8');

let pos = 0;
while ((pos = upgradeScript.indexOf('Reemplazar la sección', pos)) !== -1) {
    console.log('Found at pos:', pos);
    console.log(upgradeScript.slice(Math.max(0, pos - 100), pos + 100));
    pos += 20;
}
