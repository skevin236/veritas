const fs = require('fs');
const html = fs.readFileSync('index.html', 'utf8');

const start = html.indexOf('// ==========================================');
const adminJsIdx = html.indexOf('GESTIÓN DEL PANEL DE ADMINISTRADOR', start);
console.log('adminJsIdx:', adminJsIdx);
console.log(html.slice(adminJsIdx, adminJsIdx + 3000));
