const fs = require('fs');

const doc = fs.readFileSync('index.html.bak', 'utf8');
const idxBody = doc.indexOf('</body>');
console.log(doc.slice(idxBody - 200, idxBody + 50));
