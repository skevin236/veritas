const fs = require('fs');
const vm = require('vm');

const upgradeScript = fs.readFileSync('C:\\Users\\Admin\\.gemini\\antigravity\\brain\\64d4b6ef-fc6e-41c8-a1a1-cbe2781b5064\\scratch\\upgrade_tab_admin.js', 'utf8');
const lines = upgradeScript.split('\n');

let line594 = lines[593];
const backtickIdx3 = line594.indexOf('`');
lines[593] = line594.substring(backtickIdx3 + 1);
const newAdminJsCode = lines.slice(593, 1215).join('\n').replace(/\n`$/, '');

try {
    new vm.Script(newAdminJsCode);
    console.log('newAdminJsCode is VALID');
} catch (e) {
    console.log('Error in newAdminJsCode:', e.message);
    // Find where the error is
    const jsLines = newAdminJsCode.split('\n');
    for (let i = 1; i < jsLines.length; i++) {
        try {
            new vm.Script(jsLines.slice(0, i).join('\n'));
        } catch (err) {
            if (!err.message.includes('Unexpected end of input')) {
                console.log(`Error starts near line ${i}: ${err.message}`);
                console.log(jsLines.slice(Math.max(0, i - 5), i + 5).join('\n'));
                break;
            }
        }
    }
}
