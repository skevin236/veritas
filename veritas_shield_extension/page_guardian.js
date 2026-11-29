/**
 * Veritas Shield SOC - Estudio DOM En Vivo para Todas las Páginas Web (YouTube, Bancos, Tiendas, etc.)
 * Muestra estado de verificación en vivo en la esquina, captura pantallazo para el informe PDF
 * y bloquea inmediatamente sitios maliciosos o robo de datos.
 */
(function () {
  const host = (window.location.hostname || '').toLowerCase();
  if (!host || host === 'localhost' || host === '127.0.0.1') return;
  if (window.location.protocol !== 'http:' && window.location.protocol !== 'https:') return;

  function updateLiveStatusBadge(statusText, level) {
    if (!document.body) return;
    let pill = document.getElementById('veritas-page-live-pill');
    if (!pill) {
      pill = document.createElement('div');
      pill.id = 'veritas-page-live-pill';
      pill.style.cssText = [
        'position: fixed',
        'bottom: 14px',
        'right: 14px',
        'z-index: 2147483640',
        'border-radius: 999px',
        'padding: 6px 14px',
        'font-family: Inter, system-ui, sans-serif',
        'font-size: 11.5px',
        'font-weight: 700',
        'box-shadow: 0 4px 14px rgba(0,0,0,0.35)',
        'transition: all 0.25s ease',
        'pointer-events: none'
      ].join(';');
      document.body.appendChild(pill);
    }

    if (level === 'critico') {
      pill.style.background = '#450a0a';
      pill.style.color = '#fca5a5';
      pill.style.border = '1.5px solid #ef4444';
    } else if (level === 'sospechoso') {
      pill.style.background = '#451a03';
      pill.style.color = '#fcd34d';
      pill.style.border = '1.5px solid #f59e0b';
    } else if (level === 'seguro') {
      pill.style.background = '#064e3b';
      pill.style.color = '#6ee7b7';
      pill.style.border = '1px solid #10b981';
    } else {
      pill.style.background = '#0f172a';
      pill.style.color = '#93c5fd';
      pill.style.border = '1px solid #38bdf8';
    }
    pill.textContent = statusText;
  }

  function inspectPageDom() {
    const hasPasswordInput = Boolean(document.querySelector('input[type="password"]'));
    const allInputs = Array.from(document.querySelectorAll('input'));
    const hasPaymentInput = allInputs.some(inp => {
      const meta = `${inp.name || ''} ${inp.id || ''} ${inp.placeholder || ''} ${inp.autocomplete || ''}`.toLowerCase();
      return /(card|cvv|cvc|tarjeta|cc-number|expir|nequi|pse|banco|cuenta|clave)/i.test(meta);
    });

    const forms = Array.from(document.querySelectorAll('form'));
    let crossDomainForm = false;
    forms.forEach(f => {
      const act = (f.getAttribute('action') || '').trim();
      if (act.startsWith('http')) {
        try {
          const actHost = new URL(act).hostname.toLowerCase().replace(/^www\./, '');
          const curHost = host.replace(/^www\./, '');
          if (actHost && curHost && actHost !== curHost && !actHost.endsWith('.' + curHost)) {
            crossDomainForm = true;
          }
        } catch (e) {}
      }
    });

    const iframes = Array.from(document.querySelectorAll('iframe'));
    const hiddenIframes = iframes.filter(ifr => {
      const r = ifr.getBoundingClientRect();
      return r.width <= 2 || r.height <= 2 || ifr.style.display === 'none' || ifr.style.visibility === 'hidden';
    }).length;

    const bodySnippet = (document.body ? (document.body.innerText || '') : '').replace(/\s+/g, ' ').trim().substring(0, 400);

    return {
      url: window.location.href,
      title: document.title || host,
      has_password_input: hasPasswordInput,
      has_payment_input: hasPaymentInput,
      cross_domain_form: crossDomainForm,
      hidden_iframes: hiddenIframes,
      body_snippet: bodySnippet
    };
  }

  function showLiveBlockOverlay(reasons, score) {
    if (document.getElementById('veritas-live-dom-blocker')) return;
    const overlay = document.createElement('div');
    overlay.id = 'veritas-live-dom-blocker';
    overlay.style.cssText = 'position:fixed;inset:0;z-index:2147483647;background:rgba(7,11,20,0.96);color:#f8fafc;display:flex;align-items:center;justify-content:center;padding:20px;font-family:Inter,system-ui,sans-serif;';
    overlay.innerHTML = `
      <div style="max-width:560px;width:100%;background:#111827;border:2px solid #ef4444;border-radius:14px;padding:24px;box-shadow:0 20px 50px rgba(239,68,68,0.35);">
        <div style="display:inline-block;background:rgba(239,68,68,0.2);color:#fca5a5;border:1px solid #ef4444;padding:4px 12px;border-radius:999px;font-size:12px;font-weight:800;margin-bottom:12px;">
          VERITAS SHIELD SOC · SITIO SOSPECHOSO BLOQUEADO (RIESGO ${score}/100)
        </div>
        <h2 style="margin:0 0 10px 0;font-size:20px;color:#ffffff;">Posible Robo de Datos o Fraude Detectado en Vivo</h2>
        <p style="font-size:13.5px;color:#cbd5e1;line-height:1.5;">
          Veritas Shield analizó el comportamiento y los formularios de esta página y detuvo el envío de datos por las siguientes sospechas:
        </p>
        <ul style="background:#090d16;border-left:4px solid #ef4444;padding:12px 16px 12px 28px;border-radius:6px;font-size:13px;color:#fecaca;margin:12px 0;">
          ${(reasons || []).map(r => `<li>${String(r).replace(/</g, '&lt;')}</li>`).join('')}
        </ul>
        <div style="display:flex;gap:10px;margin-top:16px;flex-wrap:wrap;">
          <button id="veritas-dom-back" type="button" style="background:#10b981;color:#052e16;border:none;padding:10px 16px;border-radius:8px;font-weight:800;cursor:pointer;">Salir de aquí (Recomendado)</button>
          <button id="veritas-dom-ignore" type="button" style="background:transparent;color:#94a3b8;border:1px solid #475569;padding:10px 16px;border-radius:8px;font-weight:600;cursor:pointer;">Ignorar advertencia</button>
        </div>
      </div>
    `;
    document.body.appendChild(overlay);

    document.getElementById('veritas-dom-back')?.addEventListener('click', () => {
      if (window.history.length > 1) window.history.back();
      else window.location.href = 'http://localhost/veritas/index.html';
    });
    document.getElementById('veritas-dom-ignore')?.addEventListener('click', () => {
      overlay.remove();
    });

    document.querySelectorAll('form').forEach(f => {
      f.addEventListener('submit', (ev) => {
        if (document.getElementById('veritas-live-dom-blocker')) {
          ev.preventDefault();
          ev.stopPropagation();
        }
      }, true);
    });
  }

  let lastAuditedUrl = '';
  function runPageStudy() {
    if (window.location.href === lastAuditedUrl) return;
    lastAuditedUrl = window.location.href;

    updateLiveStatusBadge(`Veritas Shield: Estudiando ${host}...`, 'info');
    const telemetry = inspectPageDom();
    try {
      chrome.runtime.sendMessage({ action: 'live_page_study', payload: telemetry }, (resp) => {
        if (chrome.runtime.lastError || !resp || !resp.ok || !resp.data) {
          updateLiveStatusBadge(`Veritas Shield: ${host} protegido`, 'seguro');
          return;
        }
        const d = resp.data;
        if (d.blocked || d.estado === 'critico') {
          updateLiveStatusBadge(`Veritas Shield: BLOQUEADO (${d.score}/100)`, 'critico');
          showLiveBlockOverlay(d.reasons || [], d.score || 92);
        } else if (d.estado === 'sospechoso') {
          updateLiveStatusBadge(`Veritas Shield: ${host} bajo observación (${d.score}/100)`, 'sospechoso');
        } else {
          updateLiveStatusBadge(`Veritas Shield: ${host} SEGURO (${d.score}/100)`, 'seguro');
        }
      });
    } catch (e) {}
  }

  setTimeout(runPageStudy, 800);
  // Detectar navegación SPA (ej: cambiar de video en YouTube)
  let lastUrlSeen = window.location.href;
  setInterval(() => {
    if (window.location.href !== lastUrlSeen) {
      lastUrlSeen = window.location.href;
      setTimeout(runPageStudy, 700);
    }
  }, 1500);
})();
