const fs = require('fs');

['index.html', 'index.html.bak'].forEach(file => {
    if (fs.existsSync(file)) {
        const content = fs.readFileSync(file, 'utf8');
        console.log(file, 'length:', content.length);
        console.log(file, 'has "Reemplazar la sección":', content.includes('Reemplazar la sección'));
        console.log(file, 'has "addUserModal":', content.includes('addUserModal'));
        console.log(file, 'has "console.log":', content.includes('console.log'));
    }
});
