const fs = require('fs');

const upgradeScript = fs.readFileSync('C:\\Users\\Admin\\.gemini\\antigravity\\brain\\64d4b6ef-fc6e-41c8-a1a1-cbe2781b5064\\scratch\\upgrade_tab_admin.js', 'utf8');
const lines = upgradeScript.split('\n');

let line9 = lines[8];
lines[8] = line9.substring(line9.indexOf('`') + 1);
const newTabAdminHtml = lines.slice(8, 531).join('\n');

const baseHtml = fs.readFileSync('index.html.bak', 'utf8');

// If we extract appScript from baseHtml BEFORE modifying result:
const s1End = baseHtml.indexOf('</script>');
const s2Start = baseHtml.indexOf('<script>', s1End);
const s2End = baseHtml.indexOf('</script>', s2Start);
let appScript = baseHtml.substring(s2Start + '<script>'.length, s2End);

console.log('appScript extracted cleanly from baseHtml, length:', appScript.length);
