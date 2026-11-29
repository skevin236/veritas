const fs = require('fs');
const html = fs.readFileSync('index.html', 'utf8');

const navActionsIdx = html.indexOf('<div class="nav-actions">');
console.log(html.slice(navActionsIdx, navActionsIdx + 1500));
