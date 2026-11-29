const fs = require('fs');

// Look at how doc was assembled in test_perfect_flow.js
// doc = doc.substring(0, s2Start + '<script>'.length) + appScript + doc.substring(s2End);
// Let's see what was around s2End!
const baseHtml = fs.readFileSync('index.html.bak', 'utf8');
const s1End = baseHtml.indexOf('</script>');
const s2Start = baseHtml.indexOf('<script>', s1End);
const s2End = baseHtml.indexOf('</script>', s2Start);

console.log('s2Start:', s2Start, 's2End:', s2End);
console.log('Slice around s2End:');
console.log(baseHtml.slice(s2End - 40, s2End + 40));
