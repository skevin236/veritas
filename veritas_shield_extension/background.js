const VERITAS_API_BASE = 'http://localhost/veritas/api';
const allowOnceUrls = new Set();

async function incrementStat(key) {
  const data = await chrome.storage.local.get({ blockedCount: 0, scannedCount: 0, emailsProtected: 0 });
  data[key] = (data[key] || 0) + 1;
  await chrome.storage.local.set(data);
  if (key === 'blockedCount') {
    chrome.action.setBadgeText({ text: String(data.blockedCount) });
    chrome.action.setBadgeBackgroundColor({ color: '#ef4444' });
  }
}

async function addRecentLog(entry) {
  const data = await chrome.storage.local.get({ recentLogs: [] });
  const logs = data.recentLogs || [];
  logs.unshift({ ...entry, time: new Date().toLocaleTimeString('es-CO') });
  await chrome.storage.local.set({ recentLogs: logs.slice(0, 20) });
}

// Detección instantánea síncrona (0 ms) antes de cargar cualquier página peligrosa
function quickLocalHostileCheck(urlStr) {
  try {
    const u = new URL(urlStr);
    const host = u.hostname.toLowerCase();
    if (host === 'localhost' || host === '127.0.0.1') return null;

    if (/^(\d{1,3}\.){3}\d{1,3}$/.test(host)) {
      return { blocked: true, score: 97, reason: `Acceso directo por IP numérica (${host}) en lugar de dominio oficial.` };
    }
    if (u.username) {
      return { blocked: true, score: 96, reason: `Técnica de engaño con '@' en la URL para ocultar el destino real.` };
    }
    if (/(w0mpi|nequ1|banc0lombia|d1an-|paypa1|dian-coactivo|wompi-|nequi-|pse-)/i.test(host)) {
      return { blocked: true, score: 98, reason: `Suplantación de marca / typosquatting detectado en ${host}.` };
    }
    if (/(\.xyz|\.top|\.tk|\.ml|\.ga|\.cf|\.gq|\.buzz|\.click|\.cyou)$/i.test(host)) {
      return { blocked: true, score: 94, reason: `Dominio alojado en extensión TLD de alto riesgo criminal (${host}).` };
    }
  } catch (e) {}
  return null;
}

function localEmailHeuristicFallback(sender, subject, body) {
  const text = `${sender} ${subject} ${body}`.toLowerCase();
  const isHostile = /(\.xyz|\.top|\.tk|\.ml|\.live|\.click|w0mpi|nequ1|banc0lombia|d1an|dian-coactivo|embargo preventivo|mandamiento de pago|clave dinamica|suspensi[oó]n inmediata)/i.test(text);
  return {
    success: true,
    prediction: isHostile ? 'phishing' : 'legitimo',
    is_phishing: isHostile,
    risk_score: isHostile ? 95 : 8,
    confidence: isHostile ? 96.5 : 94.0,
    engine: 'Veritas Shield Local Heuristic'
  };
}

function triggerBlockPage(tabId, targetUrl, score, reason) {
  const blockUrl = chrome.runtime.getURL('blocked.html') +
    `?url=${encodeURIComponent(targetUrl)}&score=${encodeURIComponent(score)}&reason=${encodeURIComponent(reason)}`;
  chrome.tabs.update(tabId, { url: blockUrl });
  incrementStat('blockedCount');
  addRecentLog({ type: 'URL_BLOQUEADA', url: targetUrl, score, reason });
}

async function handleNavigationCheck(details) {
  if (details.frameId !== 0) return;
  const url = details.url;
  if (!url || !url.startsWith('http')) return;
  if (url.startsWith('http://localhost/') || url.startsWith('http://127.0.0.1/')) return;
  if (url.startsWith(chrome.runtime.getURL(''))) return;

  if (allowOnceUrls.has(url)) {
    allowOnceUrls.delete(url);
    return;
  }

  // 1. Chequeo síncrono inmediato (0 ms)
  const localHit = quickLocalHostileCheck(url);
  if (localHit && localHit.blocked) {
    const { shieldEnabled = true } = await chrome.storage.local.get({ shieldEnabled: true });
    if (shieldEnabled) {
      triggerBlockPage(details.tabId, url, localHit.score, localHit.reason);
      return;
    }
  }

  const { shieldEnabled = true } = await chrome.storage.local.get({ shieldEnabled: true });
  if (!shieldEnabled) return;

  incrementStat('scannedCount');

  // 2. Verificación en vivo con el backend Veritas (PaymentGatewayGuard + ThreatIntel + ML)
  try {
    const resp = await fetch(`${VERITAS_API_BASE}/verify_payment_url.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ url })
    });
    const res = await resp.json();
    if (res && res.blocked) {
      triggerBlockPage(
        details.tabId,
        url,
        res.risk_score || 95,
        res.block_explanation || (res.reasons || []).join(' ')
      );
    }
  } catch (err) {}
}

chrome.webNavigation.onBeforeNavigate.addListener(handleNavigationCheck);
chrome.webNavigation.onCommitted.addListener((details) => {
  if (details.frameId !== 0 || !details.url || !details.url.startsWith('http')) return;
  if (details.url.startsWith('http://localhost/') || details.url.startsWith('http://127.0.0.1/')) return;
  const localHit = quickLocalHostileCheck(details.url);
  if (localHit && localHit.blocked) {
    triggerBlockPage(details.tabId, details.url, localHit.score, localHit.reason);
  }
});

chrome.runtime.onMessage.addListener((msg, sender, sendResponse) => {
  if (msg.action === 'allow_once' && msg.url) {
    allowOnceUrls.add(msg.url);
    sendResponse({ ok: true });
    return true;
  }
  if (msg.action === 'classify_email') {
    incrementStat('emailsProtected');
    fetch(`${VERITAS_API_BASE}/ml_classify.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        sender: msg.sender || '',
        subject: msg.subject || '',
        text: msg.body || ''
      })
    })
    .then(r => r.json())
    .then(async (res) => {
      if (res && res.is_phishing) {
        await incrementStat('blockedCount');
        await addRecentLog({
          type: 'CORREO_PHISHING',
          url: msg.sender,
          score: res.risk_score || 90,
          reason: `Correo bloqueado en Webmail: ${msg.subject}`
        });
      }
      sendResponse({ ok: true, data: res });
    })
    .catch(async () => {
      const fallback = localEmailHeuristicFallback(msg.sender || '', msg.subject || '', msg.body || '');
      if (fallback.is_phishing) {
        await incrementStat('blockedCount');
        await addRecentLog({
          type: 'CORREO_PHISHING',
          url: msg.sender,
          score: fallback.risk_score,
          reason: `Correo bloqueado (Modo Local): ${msg.subject}`
        });
      }
      sendResponse({ ok: true, data: fallback });
    });
    return true;
  }
  if (msg.action === 'live_page_study' && msg.payload) {
    const tabId = sender && sender.tab ? sender.tab.id : null;
    const windowId = sender && sender.tab ? sender.tab.windowId : null;

    const sendAuditToServer = (screenshotData) => {
      const bodyPayload = { ...msg.payload, screenshot_data: screenshotData || '' };
      fetch(`${VERITAS_API_BASE}/live_page_audit.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(bodyPayload)
      })
      .then(r => r.json())
      .then(async (res) => {
        if (res && res.blocked) {
          await incrementStat('blockedCount');
          await addRecentLog({
            type: 'DOM_BLOQUEADO',
            url: res.dominio || msg.payload.url,
            score: res.score || 92,
            reason: (res.reasons || []).join(' ')
          });
        }
        sendResponse({ ok: true, data: res });
      })
      .catch(() => sendResponse({ ok: false }));
    };

    if (windowId !== null && chrome.tabs && chrome.tabs.captureVisibleTab) {
      chrome.tabs.captureVisibleTab(windowId, { format: 'jpeg', quality: 25 }, (dataUrl) => {
        if (chrome.runtime.lastError || !dataUrl) {
          sendAuditToServer('');
        } else {
          sendAuditToServer(dataUrl);
        }
      });
    } else {
      sendAuditToServer('');
    }
    return true;
  }
  if (msg.action === 'feedback_email') {
    fetch(`${VERITAS_API_BASE}/ml_classify.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action: 'feedback',
        label: msg.label || 'legitimo',
        sender: msg.sender || '',
        subject: msg.subject || '',
        text: msg.body || ''
      })
    })
    .then(r => r.json())
    .then(res => sendResponse({ ok: true, data: res }))
    .catch(err => sendResponse({ ok: false, error: err.message }));
    return true;
  }
  if (msg.action === 'verify_link') {
    fetch(`${VERITAS_API_BASE}/verify_payment_url.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ url: msg.url })
    })
    .then(r => r.json())
    .then(res => sendResponse({ ok: true, data: res }))
    .catch(() => sendResponse({ ok: true, data: quickLocalHostileCheck(msg.url) || { blocked: false } }));
    return true;
  }
});

// Rastreo pasivo en vivo cuando el usuario cambia de pestaña o carga una página (incluye pestañas ya abiertas como YouTube)
let lastTrackedUrl = '';
let lastTrackedAt = 0;

async function trackActiveTab(tab) {
  if (!tab || !tab.url || !tab.url.startsWith('http')) return;
  if (tab.url.startsWith('http://localhost/') || tab.url.startsWith('http://127.0.0.1/')) return;
  const now = Date.now();
  if (tab.url === lastTrackedUrl && (now - lastTrackedAt) < 10000) return;
  lastTrackedUrl = tab.url;
  lastTrackedAt = now;

  let shot = '';
  try {
    if (tab.windowId !== undefined && chrome.tabs.captureVisibleTab) {
      shot = await chrome.tabs.captureVisibleTab(tab.windowId, { format: 'jpeg', quality: 25 });
    }
  } catch (e) {}

  fetch(`${VERITAS_API_BASE}/live_page_audit.php`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      url: tab.url,
      title: tab.title || tab.url,
      screenshot_data: shot || ''
    })
  }).catch(() => {});
}

chrome.tabs.onActivated.addListener(async (activeInfo) => {
  try {
    const tab = await chrome.tabs.get(activeInfo.tabId);
    if (tab && tab.url) trackActiveTab(tab);
  } catch (e) {}
});

chrome.tabs.onUpdated.addListener((tabId, changeInfo, tab) => {
  if (changeInfo.status === 'complete' && tab && tab.active && tab.url) {
    trackActiveTab(tab);
  }
});
