const fs = require('fs');

const baseHtml = fs.readFileSync('index.html.bak', 'utf8');
const scripts = baseHtml.match(/<script[\s\S]*?>([\s\S]*?)<\/script>/gi);
console.log('baseHtml script count:', scripts.length);

const s2 = scripts[1].replace(/<script[\s\S]*?>/i, '').replace(/<\/script>/i, '');
const lines = s2.split('\n');

for (let i = 690; i < 730; i++) {
    console.log(`${i+1}: ${lines[i]}`);
}
