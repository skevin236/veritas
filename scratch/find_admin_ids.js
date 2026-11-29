const fs = require('fs');
const html = fs.readFileSync('index.html', 'utf8');
const regex = /id=["'](admin[^"']+)["']/gi;
let m;
const ids = new Set();
while ((m = regex.exec(html)) !== null) {
    ids.add(m[1]);
}
console.log('Admin IDs found:', Array.from(ids));
