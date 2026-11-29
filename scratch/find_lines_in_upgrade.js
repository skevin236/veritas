const fs = require('fs');
const code = fs.readFileSync('C:\\Users\\Admin\\.gemini\\antigravity\\brain\\64d4b6ef-fc6e-41c8-a1a1-cbe2781b5064\\scratch\\upgrade_tab_admin.js', 'utf8');

const lines = code.split('\n');
lines.forEach((line, i) => {
    if (line.includes('const newTabAdminHtml') ||
        line.includes('const addUserModalHtml') ||
        line.includes('const newAdminJsCode') ||
        line.includes('const adminJsBlockOld') ||
        line.includes('const adminJsBlockIdx')) {
        console.log(`Line ${i+1}: ${line}`);
    }
});
