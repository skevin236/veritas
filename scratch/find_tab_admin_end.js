const fs = require('fs');
const html = fs.readFileSync('index.html', 'utf8');

const start = html.indexOf('id="tab-admin"');
// search for next <section id="tab- or <div id="tab- or <main or </main
const nextDiv = html.indexOf('id="tab-', start + 20);
console.log('Next tab starts at:', nextDiv);
console.log(html.slice(nextDiv - 200, nextDiv + 100));
