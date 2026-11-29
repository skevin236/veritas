const fs = require('fs');

const p = 'C:\\Users\\Admin\\.gemini\\antigravity\\brain\\64d4b6ef-fc6e-41c8-a1a1-cbe2781b5064\\scratch\\assemble_index.js';
const code = fs.readFileSync(p, 'utf8');

console.log('Last 1000 chars of assemble_index.js:');
console.log(code.slice(-1000));
