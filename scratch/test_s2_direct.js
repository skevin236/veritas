const fs = require('fs');
const vm = require('vm');

const baseHtml = fs.readFileSync('index.html.bak', 'utf8');
const scripts = baseHtml.match(/<script[\s\S]*?>([\s\S]*?)<\/script>/gi);
const s2 = scripts[1].replace(/<script[\s\S]*?>/i, '').replace(/<\/script>/i, '');

try {
    new vm.Script(s2);
    console.log('s2 alone is VALID');
} catch (e) {
    console.log('s2 error:', e);
}
