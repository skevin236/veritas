const fs = require('fs');
const html = fs.readFileSync('index.html', 'utf8');
console.log('Has admin executive logic:', html.includes('ADMIN EXECUTIVE DASHBOARD LOGIC'));
console.log('Has sentinel robot:', html.includes('sentinelMascot'));
console.log('Has tab-admin:', html.includes('id="tab-admin"'));
console.log('Has switchAdminSubTab:', html.includes('switchAdminSubTab'));
