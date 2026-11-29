const fs = require('fs');

const baseHtml = fs.readFileSync('index.html.bak', 'utf8');
const firstScriptEnd = baseHtml.indexOf('</script>');
const secondScriptStart = baseHtml.indexOf('<script>', firstScriptEnd);
const secondScriptEnd = baseHtml.indexOf('</script>', secondScriptStart);
const appScript = baseHtml.substring(secondScriptStart + '<script>'.length, secondScriptEnd);

const swIdx = appScript.indexOf('function switchTab(');
console.log(appScript.slice(swIdx, swIdx + 1200));
