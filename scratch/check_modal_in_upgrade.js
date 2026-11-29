const fs = require('fs');
const code = fs.readFileSync('C:\\Users\\Admin\\.gemini\\antigravity\\brain\\64d4b6ef-fc6e-41c8-a1a1-cbe2781b5064\\scratch\\upgrade_tab_admin.js', 'utf8');

const mStart = code.indexOf('const addUserModalHtml = `');
console.log('mStart:', mStart);
const mEnd = code.indexOf('`;', mStart);
console.log('Modal length:', mEnd - mStart);
