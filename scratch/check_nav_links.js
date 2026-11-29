const fs = require('fs');
const html = fs.readFileSync('index.html', 'utf8');

const navStart = html.indexOf('<nav class="nav"');
console.log(html.slice(navStart, navStart + 1200));
