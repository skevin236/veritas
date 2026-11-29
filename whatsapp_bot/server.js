const http = require('http');

const PORT = 3001;
let waClient = null;
let waReady = false;

// Intentar cargar whatsapp-web.js si está instalado
try {
  const { Client, LocalAuth } = require('whatsapp-web.js');
  const qrcode = require('qrcode-terminal');

  waClient = new Client({
    authStrategy: new LocalAuth({ dataPath: './.wwebjs_auth' }),
    puppeteer: { headless: true, args: ['--no-sandbox', '--disable-setuid-sandbox'] }
  });

  waClient.on('qr', (qr) => {
    console.log('\n[VERITAS WHATSAPP BOT] Escanea este código QR con tu WhatsApp:');
    qrcode.generate(qr, { small: true });
  });

  waClient.on('ready', () => {
    waReady = true;
    console.log('[VERITAS WHATSAPP BOT] Conectado y listo para enviar alertas en tiempo real.');
  });

  waClient.initialize().catch((err) => {
    console.warn('[VERITAS WHATSAPP BOT] Error inicializando cliente:', err.message);
  });
} catch (e) {
  console.log('[VERITAS WHATSAPP BOT] Ejecutando en modo registro local (instala dependencias con: npm install).');
}

const server = http.createServer((req, res) => {
  res.setHeader('Content-Type', 'application/json; charset=utf-8');

  if (req.method === 'GET' && req.url === '/status') {
    res.end(JSON.stringify({ success: true, whatsapp_ready: waReady }));
    return;
  }

  if (req.method === 'POST' && req.url === '/send-alert') {
    let body = '';
    req.on('data', chunk => { body += chunk; });
    req.on('end', async () => {
      try {
        const data = JSON.parse(body || '{}');
        const phone = String(data.phone || '').replace(/[^\d]/g, '');
        const message = String(data.message || '').trim();

        if (!phone || !message) {
          res.statusCode = 400;
          res.end(JSON.stringify({ success: false, error: 'phone y message requeridos' }));
          return;
        }

        if (waClient && waReady) {
          const chatId = `${phone}@c.us`;
          await waClient.sendMessage(chatId, message);
          console.log(`[WHATSAPP ENVIADO] -> +${phone}`);
          res.end(JSON.stringify({ success: true, mode: 'live_whatsapp', phone: `+${phone}` }));
        } else {
          // Bot aún sin QR escaneado: responder false para que PHP lo guarde en alertas_whats_cola
          console.log(`[WHATSAPP EN COLA] -> +${phone}: ${message.substring(0, 80)}...`);
          res.end(JSON.stringify({ success: false, mode: 'queued_waiting_qr' }));
        }
      } catch (err) {
        res.statusCode = 500;
        res.end(JSON.stringify({ success: false, error: err.message }));
      }
    });
    return;
  }

  res.statusCode = 404;
  res.end(JSON.stringify({ success: false, error: 'Not found' }));
});

server.listen(PORT, '127.0.0.1', () => {
  console.log(`[VERITAS WHATSAPP BOT] Escuchando en http://127.0.0.1:${PORT}/send-alert`);
});
