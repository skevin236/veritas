const fs = require('fs');

const baseHtml = fs.readFileSync('index.html.bak', 'utf8');
const firstScriptEnd = baseHtml.indexOf('</script>');
const secondScriptStart = baseHtml.indexOf('<script>', firstScriptEnd);
const secondScriptEnd = baseHtml.indexOf('</script>', secondScriptStart);
let appScript = baseHtml.substring(secondScriptStart + '<script>'.length, secondScriptEnd);

const idx = appScript.indexOf('printWindow.document.write');
console.log(appScript.slice(idx - 100, idx + 800));
