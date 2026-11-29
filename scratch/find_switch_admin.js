const fs = require('fs');
const html = fs.readFileSync('index.html', 'utf8');
const idx = html.indexOf('function switchAdminSubTab');
console.log('switchAdminSubTab is at index:', idx);
console.log(html.slice(idx - 200, idx + 500));
