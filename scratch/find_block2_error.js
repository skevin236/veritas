const fs = require('fs');
const vm = require('vm');

const html = fs.readFileSync('index.html', 'utf8');
const scriptBlocks = html.match(/<script[\s\S]*?>([\s\S]*?)<\/script>/gi);
const code2 = scriptBlocks[1].replace(/<script[\s\S]*?>/i, '').replace(/<\/script>/i, '');

const lines = code2.split('\n');
for (let i = 1; i < lines.length; i++) {
    try {
        new vm.Script(lines.slice(0, i).join('\n'));
    } catch (err) {
        if (!err.message.includes('Unexpected end of input')) {
            console.log(`Error in Block 2 at line ${i}: ${err.message}`);
            console.log(lines.slice(Math.max(0, i - 4), i + 4).join('\n'));
            break;
        }
    }
}
