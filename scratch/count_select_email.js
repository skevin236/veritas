const fs = require('fs');

const baseHtml = fs.readFileSync('index.html.bak', 'utf8');
const firstScriptEnd = baseHtml.indexOf('</script>');
const secondScriptStart = baseHtml.indexOf('<script>', firstScriptEnd);
const secondScriptEnd = baseHtml.indexOf('</script>', secondScriptStart);
let appScript = baseHtml.substring(secondScriptStart + '<script>'.length, secondScriptEnd);

let count = 0;
let pos = 0;
while ((pos = appScript.indexOf('selectEmail(interceptedEmails[0]);', pos)) !== -1) {
    count++;
    pos += 10;
}
console.log('selectEmail(interceptedEmails[0]); appears', count, 'times');
