const fs = require('fs');

const p = 'C:\\Users\\Admin\\.gemini\\antigravity\\brain\\64d4b6ef-fc6e-41c8-a1a1-cbe2781b5064\\scratch\\apply_full_body_robot.js';
if (fs.existsSync(p)) {
    const content = fs.readFileSync(p, 'utf8');
    console.log('apply_full_body_robot length:', content.length);
    console.log(content.slice(0, 500));
}
