const fs = require('fs');
const path = require('path');

const htdocs = 'C:\\xampp\\htdocs';
const projectDir = 'C:\\Users\\Admin\\Desktop\\univertidad\\Desarrollo web';

// 1. Update index.php in htdocs
const indexPhp = `<?php
// Redirección directa e inmediata a Veritas Web
$proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'];
header("Location: " . $proto . $host . "/veritas/");
exit;
`;
fs.writeFileSync(path.join(htdocs, 'index.php'), indexPhp, 'utf8');
console.log('✅ Updated C:\\xampp\\htdocs\\index.php');

// 2. Put admin.php forwarder or direct copy in root htdocs so http://localhost/admin.php works!
const adminPhpRedirect = `<?php
// Forward to veritas/admin.php
require_once __DIR__ . '/veritas/admin.php';
`;
fs.writeFileSync(path.join(htdocs, 'admin.php'), adminPhpRedirect, 'utf8');
console.log('✅ Created C:\\xampp\\htdocs\\admin.php (forwarder)');

// 3. Put index.html forwarder in root htdocs so http://localhost/index.html works!
const indexHtmlRedirect = `<!DOCTYPE html>
<html>
<head>
<meta http-equiv="refresh" content="0; url=/veritas/index.html">
<title>Redirigiendo a Veritas Web...</title>
</head>
<body>
<p>Cargando Veritas Web... <a href="/veritas/index.html">Haz clic aquí si no redirige</a></p>
</body>
</html>`;
fs.writeFileSync(path.join(htdocs, 'index.html'), indexHtmlRedirect, 'utf8');
console.log('✅ Created C:\\xampp\\htdocs\\index.html (forwarder)');
