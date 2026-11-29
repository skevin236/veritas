const fs = require('fs');

const baseHtml = fs.readFileSync('index.html.bak', 'utf8');
const firstScriptEnd = baseHtml.indexOf('</script>');
const secondScriptStart = baseHtml.indexOf('<script>', firstScriptEnd);
const secondScriptEnd = baseHtml.indexOf('</script>', secondScriptStart);
let appScript = baseHtml.substring(secondScriptStart + '<script>'.length, secondScriptEnd);

// Let's print lines 715 to 735 of appScript
const lines = appScript.split('\n');
for (let i = 710; i < 730; i++) {
    console.log(`${i+1}: ${lines[i]}`);
}
