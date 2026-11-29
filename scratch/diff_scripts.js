const fs = require('fs');

const f1 = fs.readFileSync('scratch/test_full_combined.js', 'utf8');
const f2 = fs.readFileSync('scratch/assemble_final_perfect.js', 'utf8');

console.log('f1 length:', f1.length);
console.log('f2 length:', f2.length);

// Extract the appScript part in f1 vs f2
console.log('f1 has newTabAdminHtml:', f1.includes('newTabAdminHtml'));
console.log('f2 has newTabAdminHtml:', f2.includes('newTabAdminHtml'));
