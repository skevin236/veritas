const fs = require('fs');
const html = fs.readFileSync('index.html', 'utf8');
const idx = html.indexOf('id="tab-admin"');
if (idx === -1) {
    console.log('tab-admin NOT found!');
} else {
    console.log('Found tab-admin at', idx);
    console.log(html.slice(idx, idx + 3500));
}
