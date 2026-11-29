const fs = require('fs');
let api = fs.readFileSync('api/admin_api.php', 'utf8');
if (!api.includes("error_reporting(0)")) {
    api = api.replace('<?php', "<?php\nerror_reporting(0);\n@ini_set('display_errors', '0');");
    fs.writeFileSync('api/admin_api.php', api, 'utf8');
    console.log('✅ Added error_reporting suppression to api/admin_api.php');
} else {
    console.log('Already present');
}
