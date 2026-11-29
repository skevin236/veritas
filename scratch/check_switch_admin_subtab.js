const fs = require('fs');
const html = fs.readFileSync('index.html', 'utf8');

const idx = html.indexOf('function switchAdminSubTab');
console.log('switchAdminSubTab at:', idx);
console.log(html.slice(idx - 100, idx + 2500));
