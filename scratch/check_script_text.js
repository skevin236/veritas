const fs = require('fs');

const upgradeScript = fs.readFileSync('C:\\Users\\Admin\\.gemini\\antigravity\\brain\\64d4b6ef-fc6e-41c8-a1a1-cbe2781b5064\\scratch\\upgrade_tab_admin.js', 'utf8');
const lines = upgradeScript.split('\n');
let line594 = lines[593];
lines[593] = line594.substring(line594.indexOf('`') + 1);
let newAdminJsCode = lines.slice(593, 1214).join('\n');

console.log('newAdminJsCode includes </script>:', newAdminJsCode.includes('</script>'));
console.log('newAdminJsCode includes <script>:', newAdminJsCode.includes('<script>'));
console.log('newAdminJsCode includes script:', newAdminJsCode.includes('script'));
