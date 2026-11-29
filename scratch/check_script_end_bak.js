const fs = require('fs');
const htmlBak = fs.readFileSync('index.html.bak', 'utf8');
const scriptEnd = htmlBak.lastIndexOf('</script>');
console.log('Last 2000 chars of script in index.html.bak:');
console.log(htmlBak.slice(scriptEnd - 2000, scriptEnd));
