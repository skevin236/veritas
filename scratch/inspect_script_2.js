const fs = require('fs');

const html = fs.readFileSync('index.html', 'utf8');
const scriptBlocks = html.match(/<script[\s\S]*?>([\s\S]*?)<\/script>/gi);

console.log('Script block #2:');
console.log(scriptBlocks[1].slice(0, 500));
console.log('--- Last 500 chars ---');
console.log(scriptBlocks[1].slice(-500));
