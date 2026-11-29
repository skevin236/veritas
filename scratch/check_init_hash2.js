const fs = require('fs');
const html = fs.readFileSync('index.html', 'utf8');
const idx = html.indexOf('window.addEventListener(\'DOMContentLoaded\'');
console.log(html.slice(idx + 800, idx + 2500));
