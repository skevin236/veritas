const fs = require('fs');
const vm = require('vm');

const html = fs.readFileSync('index.html', 'utf8');
const scriptBlocks = html.match(/<script[\s\S]*?>([\s\S]*?)<\/script>/gi);

console.log('Found', scriptBlocks.length, 'script blocks');
let allValid = true;

scriptBlocks.forEach((block, idx) => {
    const code = block.replace(/<script[\s\S]*?>/i, '').replace(/<\/script>/i, '');
    try {
        new vm.Script(code);
        console.log(`✅ Script block #${idx + 1} (${code.length} bytes): 100% VALID`);
    } catch (err) {
        console.error(`❌ Script block #${idx + 1} ERROR:`, err.message);
        allValid = false;
    }
});

if (allValid) {
    console.log('🎉 ALL SCRIPTS IN index.html ARE 100% VALID!');
} else {
    process.exit(1);
}
