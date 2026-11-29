const fs = require('fs');
const html = fs.readFileSync('index.html', 'utf8');

const start = html.indexOf('id="admin-subview-metrics"');
console.log(html.slice(start, start + 4000));
