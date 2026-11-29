const fs = require('fs');

const base = fs.readFileSync('index.html.bak', 'utf8');
const scriptBlocks = base.match(/<script[\s\S]*?>([\s\S]*?)<\/script>/gi);
console.log('index.html.bak had', scriptBlocks.length, 'script blocks');
scriptBlocks.forEach((b, i) => console.log(`Block ${i+1}: length ${b.length}, starts with: ${b.slice(0, 80).replace(/\n/g, ' ')}`));
