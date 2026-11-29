const fs = require('fs');
const cfg = fs.readFileSync('config/config.php', 'utf8');
const lines = cfg.split('\n');
console.log(lines.slice(18, 30).join('\n'));
