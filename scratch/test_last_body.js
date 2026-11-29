const fs = require('fs');

const doc = fs.readFileSync('index.html.bak', 'utf8');
const lastBody = doc.lastIndexOf('</body>');
console.log('lastBody index:', lastBody);
console.log(doc.slice(lastBody - 100, lastBody + 50));
