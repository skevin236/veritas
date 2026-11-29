const fs = require('fs');
const code = fs.readFileSync('C:\\Users\\Admin\\.gemini\\antigravity\\brain\\64d4b6ef-fc6e-41c8-a1a1-cbe2781b5064\\scratch\\upgrade_tab_admin.js', 'utf8');

const jsStart = code.indexOf('const newAdminJsCode = `');
console.log('jsStart:', jsStart);
const jsEnd = code.indexOf('`;', jsStart);
console.log('jsEnd:', jsEnd);
console.log('JS Code length:', jsEnd - jsStart);
console.log(code.slice(jsStart, jsStart + 600));
