const fs = require('fs');
const html = fs.readFileSync('index.html', 'utf8');
const idx = html.indexOf('window.addEventListener(\'DOMContentLoaded\'');
if (idx !== -1) {
    console.log(html.slice(idx, idx + 1000));
} else {
    const idx2 = html.lastIndexOf('<script');
    console.log(html.slice(idx2, idx2 + 1500));
}
