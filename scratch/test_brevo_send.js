const https = require('https');

const apiKey = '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';

const payload = JSON.stringify({
    sender: { name: 'Veritas Web Security', email: 'veritasweb83@gmail.com' },
    to: [{ email: 'veritasweb83@gmail.com', name: 'Administrador Veritas' }],
    subject: '🛡️ Veritas Web - Código de Verificación OTP Activo',
    htmlContent: '<div style="background:#070a12; color:#ffffff; padding:24px; border-radius:12px; font-family:sans-serif;"><h2>Veritas Web</h2><p>El enlace de envio de correos reales via API de Brevo esta <strong>100% OPERATIVO</strong>.</p><p style="font-size:24px; font-weight:bold; color:#38bdf8;">Codigo de Prueba: 839201</p></div>'
});

const req = https.request({
    hostname: 'api.brevo.com',
    port: 443,
    path: '/v3/smtp/email',
    method: 'POST',
    headers: {
        'accept': 'application/json',
        'api-key': apiKey,
        'content-type': 'application/json',
        'content-length': Buffer.byteLength(payload)
    }
}, (res) => {
    let body = '';
    res.on('data', chunk => body += chunk);
    res.on('end', () => {
        console.log('HTTP Status Code:', res.statusCode);
        console.log('Brevo Response:', body);
    });
});

req.on('error', (e) => {
    console.error('Request Error:', e.message);
});

req.write(payload);
req.end();
