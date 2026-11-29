const fs = require('fs');

const f1 = fs.readFileSync('scratch/test_exact_switchtab.js', 'utf8');
const f2 = fs.readFileSync('scratch/test_clean_master_v3.js', 'utf8');

// Find differences in how appScript is created
console.log('f1 has newTabAdminHtml:', f1.includes('newTabAdminHtml'));
console.log('f2 has newTabAdminHtml:', f2.includes('newTabAdminHtml'));
