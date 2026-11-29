async function refreshPopup() {
  const data = await chrome.storage.local.get({
    shieldEnabled: true,
    blockedCount: 0,
    scannedCount: 0,
    emailsProtected: 0,
    recentLogs: []
  });

  document.getElementById('statScanned').textContent = data.scannedCount;
  document.getElementById('statBlocked').textContent = data.blockedCount;
  document.getElementById('statEmails').textContent = data.emailsProtected;

  const pill = document.getElementById('shieldStatePill');
  const toggleBtn = document.getElementById('btnToggleShield');
  if (data.shieldEnabled) {
    pill.textContent = 'ACTIVO EN VIVO';
    pill.style.background = 'rgba(16, 185, 129, 0.2)';
    pill.style.color = '#6ee7b7';
    toggleBtn.textContent = 'Pausar Escudo';
  } else {
    pill.textContent = 'PAUSADO';
    pill.style.background = 'rgba(239, 68, 68, 0.2)';
    pill.style.color = '#fca5a5';
    toggleBtn.textContent = 'Reactivar Escudo';
  }

  const box = document.getElementById('recentLogsBox');
  if (data.recentLogs && data.recentLogs.length > 0) {
    box.innerHTML = data.recentLogs.slice(0, 5).map(l =>
      `<div class="log-item"><strong>[${l.type}]</strong> ${l.url}<br><span style="color:#94a3b8;">${l.reason} (${l.time})</span></div>`
    ).join('');
  }
}

document.getElementById('btnOpenConsole').addEventListener('click', () => {
  chrome.tabs.create({ url: 'http://localhost/veritas/index.html' });
});

document.getElementById('btnToggleShield').addEventListener('click', async () => {
  const { shieldEnabled = true } = await chrome.storage.local.get({ shieldEnabled: true });
  await chrome.storage.local.set({ shieldEnabled: !shieldEnabled });
  refreshPopup();
});

refreshPopup();
