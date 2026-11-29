const fs = require('fs');
const code = fs.readFileSync('C:\\Users\\Admin\\.gemini\\antigravity\\brain\\64d4b6ef-fc6e-41c8-a1a1-cbe2781b5064\\scratch\\upgrade_tab_admin.js', 'utf8');

const regex = /const\s+([a-zA-Z0-9_]+)\s*=\s*`/g;
let m;
while ((m = regex.exec(code)) !== null) {
    console.log('Template var:', m[1], 'at index', m.index);
}
