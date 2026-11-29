const fs = require('fs');
const html = fs.readFileSync('index.html', 'utf8');

const headerIdx = html.indexOf('<header');
console.log(html.slice(headerIdx, headerIdx + 1500));
