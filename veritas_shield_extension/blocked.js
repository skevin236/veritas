const params = new URLSearchParams(window.location.search);
const targetUrl = params.get('url') || '';
const score = params.get('score') || '95';
const reason = params.get('reason') || 'Amenaza de fraude, suplantación de pasarela o phishing detectada.';

document.getElementById('riskBadge').textContent = `BLOQUEADO AUTOMÁTICAMENTE · RIESGO ${score}/100`;
document.getElementById('blockedUrl').textContent = targetUrl;
document.getElementById('blockedReason').textContent = reason;

document.getElementById('btnBackSafe').addEventListener('click', () => {
  if (window.history.length > 1) {
    window.history.back();
  } else {
    window.location.href = 'http://localhost/veritas/index.html';
  }
});

document.getElementById('btnOpenVeritas').addEventListener('click', () => {
  window.location.href = 'http://localhost/veritas/index.html';
});

document.getElementById('btnAllowOnce').addEventListener('click', () => {
  if (!targetUrl) return;
  chrome.runtime.sendMessage({ action: 'allow_once', url: targetUrl }, () => {
    window.location.href = targetUrl;
  });
});
