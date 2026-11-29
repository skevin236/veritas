const fs = require('fs');
const api = fs.readFileSync('api/admin_api.php', 'utf8');
console.log(api.slice(0, 500));
