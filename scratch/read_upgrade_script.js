const fs = require('fs');
const content = fs.readFileSync('C:\\Users\\Admin\\.gemini\\antigravity\\brain\\64d4b6ef-fc6e-41c8-a1a1-cbe2781b5064\\scratch\\upgrade_tab_admin.js', 'utf8');
console.log('Script length:', content.length);
console.log('adminJsBlockOld snippet:', content.slice(content.indexOf('adminJsBlockOld'), content.indexOf('adminJsBlockOld') + 300));
