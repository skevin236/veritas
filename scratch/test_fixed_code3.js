const fs = require('fs');
const vm = require('vm');

const upgradeScript = fs.readFileSync('C:\\Users\\Admin\\.gemini\\antigravity\\brain\\64d4b6ef-fc6e-41c8-a1a1-cbe2781b5064\\scratch\\upgrade_tab_admin.js', 'utf8');
const lines = upgradeScript.split('\n');

let line594 = lines[593];
const backtickIdx3 = line594.indexOf('`');
lines[593] = line594.substring(backtickIdx3 + 1);
let newAdminJsCode = lines.slice(593, 1215).join('\n').replace(/\n`$/, '');
newAdminJsCode = newAdminJsCode.replace(/Let\\*'s Encrypt/g, "Let Encrypt");
newAdminJsCode = newAdminJsCode.replace("target.replace(/^https?:\\\\/\\\\//i, '').split('/')[0]", "target.split('://').pop().split('/')[0]");
newAdminJsCode = newAdminJsCode.replace(/target\.replace\(\/\^https\?:[\s\S]*?\)\.split\('\/'\)\[0\]/, "target.split('://').pop().split('/')[0]");
newAdminJsCode = newAdminJsCode.replace(/\\`/g, '`');
newAdminJsCode = newAdminJsCode.replace(/\\\${/g, '${');

// Clean up the buttons inside line 437-440
const oldButtons = `<div style="margin-top:1.2rem; display:flex; justify-content:flex-end; gap:8px;">
                        \${estado === 'critico' ? 
                            '<button class="btn btn-danger btn-sm" onclick="quickBlockScannedDomain(\\\\' + domain + '\\\\')">🚫 Bloquear Dominio en Lista Negra</button>' : 
                            '<button class="btn btn-outline btn-sm" onclick="switchAdminSubTab(\\\\'rules\\\\')">🛡️ Ver en Lista Blanca</button>'
                        }
                    </div>`;

// Replace lines 436-441 with clean JS
const cleanButtons = `<div style="margin-top:1.2rem; display:flex; justify-content:flex-end; gap:8px;">
                        ` + "${estado === 'critico' ? '<button class=\"btn btn-danger btn-sm\" onclick=\"quickBlockScannedDomain(&quot;' + domain + '&quot;)\">🚫 Bloquear Dominio en Lista Negra</button>' : '<button class=\"btn btn-outline btn-sm\" onclick=\"switchAdminSubTab(&quot;rules&quot;)\">🛡️ Ver en Lista Blanca</button>'}" + `
                    </div>`;

const idxBtn = newAdminJsCode.indexOf('<div style="margin-top:1.2rem; display:flex; justify-content:flex-end; gap:8px;">');
const idxBtnEnd = newAdminJsCode.indexOf('</div>', idxBtn) + 6;
newAdminJsCode = newAdminJsCode.substring(0, idxBtn) + cleanButtons + newAdminJsCode.substring(idxBtnEnd);

// Test with vm.Script
try {
    new vm.Script(newAdminJsCode);
    console.log('🎉🎉🎉 SUCCESS: newAdminJsCode is 100% VALID JAVASCRIPT!');
} catch (e) {
    console.log('Error still present:', e.message);
    const jsLines = newAdminJsCode.split('\n');
    for (let i = 1; i < jsLines.length; i++) {
        try {
            new vm.Script(jsLines.slice(0, i).join('\n'));
        } catch (err) {
            if (!err.message.includes('Unexpected end of input')) {
                console.log(`Error at line ${i}: ${err.message}`);
                console.log(jsLines.slice(Math.max(0, i - 4), i + 4).join('\n'));
                break;
            }
        }
    }
}
