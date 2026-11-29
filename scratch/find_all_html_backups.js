const fs = require('fs');
const path = require('path');

const dirs = [
    'c:\\Users\\Admin\\Desktop\\univertidad\\Desarrollo web',
    'C:\\Users\\Admin\\.gemini\\antigravity\\brain\\64d4b6ef-fc6e-41c8-a1a1-cbe2781b5064\\scratch'
];

dirs.forEach(d => {
    if (fs.existsSync(d)) {
        const files = fs.readdirSync(d);
        files.filter(f => f.endsWith('.html') || f.endsWith('.bak')).forEach(f => {
            const stat = fs.statSync(path.join(d, f));
            console.log(`${d}\\${f} (${stat.size} bytes, modified: ${stat.mtime.toLocaleString()})`);
        });
    }
});
