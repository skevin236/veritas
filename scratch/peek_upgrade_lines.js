const fs = require('fs');
const code = fs.readFileSync('C:\\Users\\Admin\\.gemini\\antigravity\\brain\\64d4b6ef-fc6e-41c8-a1a1-cbe2781b5064\\scratch\\upgrade_tab_admin.js', 'utf8');

const lines = code.split('\n');
console.log('Total lines:', lines.length);
for (let i = 0; i < 40; i++) {
    console.log(`${i+1}: ${lines[i].slice(0, 100)}`);
}
