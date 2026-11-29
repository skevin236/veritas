const fs = require('fs');
const code = fs.readFileSync('C:\\Users\\Admin\\.gemini\\antigravity\\brain\\64d4b6ef-fc6e-41c8-a1a1-cbe2781b5064\\scratch\\upgrade_tab_admin.js', 'utf8');

const htmlStart = code.indexOf('const newTabAdminHtml = `');
console.log('htmlStart:', htmlStart);
const htmlEnd = code.indexOf('`;', htmlStart);
console.log('htmlEnd:', htmlEnd);
console.log('HTML length:', htmlEnd - htmlStart);
