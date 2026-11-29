const fs = require('fs');
const path = require('path');

const indexPath = path.join(__dirname, '..', 'index.html');
let content = fs.readFileSync(indexPath, 'utf8');

// 1. MODAL HTML DEL ASISTENTE DE VINCULACIÓN DE BUZÓN
const mailboxModalHtml = `
    <!-- ============================================================== -->
    <!-- MODAL DE ASISTENTE DE VINCULACIÓN & ESCÁNER IMAP DE BUZÓN -->
    <!-- ============================================================== -->
    <div id="mailboxConnectModal" class="modal-overlay" role="dialog" aria-modal="true">
        <div class="auth-modal-card" style="max-width:540px;">
            <button class="modal-close" onclick="closeMailboxModal()" aria-label="Cerrar">✕</button>

            <div style="display:flex; align-items:center; gap:8px; margin-bottom:0.4rem;">
                <span class="brand-icon" style="width:30px; height:30px;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="16" x="2" y="4" rx="2"></rect><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path></svg>
                </span>
                <span style="font-size:0.75rem; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; color:var(--teal);">Conexión Pericial IMAP SSL 993</span>
            </div>
            <h2 style="font-size:1.35rem; margin-bottom:0.35rem;">Vincular &amp; Auditar Buzón de Correo</h2>
            <p style="font-size:0.84rem; margin-bottom:1.25rem;">Inspección heurística de cabeceras, firmas SPF/DKIM y neutralización pre-clic de amenazas entrantes.</p>

            <div id="mailboxScanProgress" style="display:none; margin-bottom:1.25rem; background:rgba(7,10,18,0.9); border:1px solid var(--border-strong); border-radius:10px; padding:14px; font-family:var(--font-mono); font-size:0.8rem;">
                <div style="display:flex; align-items:center; gap:8px; color:var(--cyan); font-weight:700; margin-bottom:8px;">
                    <span style="display:inline-block; width:8px; height:8px; border-radius:50%; background:var(--cyan); box-shadow:0 0 8px var(--cyan);"></span>
                    <span id="scanStatusTitle">Iniciando protocolo de auditoría...</span>
                </div>
                <div id="scanTerminalLogs" style="display:flex; flex-direction:column; gap:4px; color:var(--text-dim); font-size:0.75rem;"></div>
            </div>

            <form id="formMailboxConnect" onsubmit="handleMailboxScanSubmit(event)">
                <div style="margin-bottom:0.9rem;">
                    <label style="display:block; font-size:0.78rem; font-weight:600; margin-bottom:0.35rem; color:var(--text-dim);">Servidor / Proveedor de Correo</label>
                    <select id="mbProviderSelect" class="perimeter-input" style="height:42px; padding:0 12px; font-family:inherit; cursor:pointer;" onchange="updateImapProviderHints()">
                        <option value="gmail">🔴 Google Workspace / Gmail (imap.gmail.com:993)</option>
                        <option value="outlook">🔵 Microsoft 365 / Outlook (outlook.office365.com:993)</option>
                        <option value="yahoo">🟣 Yahoo Mail (imap.mail.yahoo.com:993)</option>
                        <option value="corporativo">🏢 Servidor Universitario / Corporativo (IMAP SSL)</option>
                    </select>
                </div>

                <div style="margin-bottom:0.9rem;">
                    <label style="display:block; font-size:0.78rem; font-weight:600; margin-bottom:0.35rem; color:var(--text-dim);">Correo Electrónico a Monitorear</label>
                    <input type="email" id="mbEmailInput" class="perimeter-input" placeholder="ejemplo@gmail.com o @empresa.co" required style="padding-left:14px; height:42px;">
                </div>

                <div style="margin-bottom:1rem;">
                    <label style="display:block; font-size:0.78rem; font-weight:600; margin-bottom:0.35rem; color:var(--text-dim);">Token de Acceso / Contraseña de Aplicación IMAP</label>
                    <div style="position:relative;">
                        <input type="password" id="mbPasswordInput" class="perimeter-input" placeholder="••••••••••••••••" style="padding-left:14px; padding-right:40px; height:42px;">
                        <button type="button" onclick="togglePassVisibility('mbPasswordInput')" style="position:absolute; right:10px; top:50%; transform:translateY(-50%); background:none; border:none; color:var(--text-dim); cursor:pointer;">👁️</button>
                    </div>
                    <div style="font-size:0.72rem; color:var(--text-dim); margin-top:4px;">
                        🔒 <em>Para Gmail/Outlook usa una contraseña de app. Si no tienes una configurada, usa el botón de <strong>Modo Demostración</strong> abajo.</em>
                    </div>
                </div>

                <div style="display:flex; flex-direction:column; gap:8px;">
                    <button type="submit" id="btnSubmitMailboxScan" class="btn btn-primary btn-block" style="padding:11px; font-size:0.9rem;">
                        ⚡ Conectar Bandeja y Ejecutar Auditoría Heurística
                    </button>
                    <button type="button" class="btn btn-secondary btn-block" onclick="runDemoMailboxScan()" style="font-size:0.84rem; padding:9px;">
                        🧪 Modo Demostración Forense Rápida (Sin credenciales)
                    </button>
                </div>
            </form>
        </div>
    </div>
`;

// Insert modal right after authOnboardingModal
if (!content.includes('id="mailboxConnectModal"')) {
    content = content.replace('<!-- ============================ APPLICATION LOGIC', mailboxModalHtml + '\n    <!-- ============================ APPLICATION LOGIC');
    console.log("✅ Added mailboxConnectModal HTML to index.html");
}

// 2. JAVASCRIPT LOGIC PARA EL ESCÁNER DE BUZÓN
const mailboxJsLogic = `
        // =========================================================================
        // ASISTENTE DE VINCULACIÓN Y AUDITORÍA HEURÍSTICA DE BUZÓN (IMAP SSL 993)
        // =========================================================================
        function openMailboxAssistantModal(prefillEmail) {
            const modal = document.getElementById('mailboxConnectModal');
            const input = document.getElementById('mbEmailInput');
            if (prefillEmail && input) {
                input.value = prefillEmail;
            }
            if (modal) modal.classList.add('active');
        }

        function closeMailboxModal() {
            const modal = document.getElementById('mailboxConnectModal');
            if (modal) modal.classList.remove('active');
            document.getElementById('mailboxScanProgress').style.display = 'none';
            document.getElementById('formMailboxConnect').style.display = 'block';
        }

        function updateImapProviderHints() {
            const sel = document.getElementById('mbProviderSelect').value;
            const passLabel = document.querySelector('label[for="mbPasswordInput"]');
        }

        function handleMailboxScanSubmit(e) {
            e.preventDefault();
            const email = document.getElementById('mbEmailInput').value.trim();
            const pass = document.getElementById('mbPasswordInput').value.trim();
            const provider = document.getElementById('mbProviderSelect').value;

            if (!email) {
                alert('Por favor ingrese su correo electrónico.');
                return;
            }

            executeMailboxScanProcess(email, pass, provider, false);
        }

        function runDemoMailboxScan() {
            const email = document.getElementById('mbEmailInput').value.trim() || 'auditoria.usuario@empresa.co';
            const provider = document.getElementById('mbProviderSelect').value || 'gmail';
            executeMailboxScanProcess(email, '', provider, true);
        }

        function executeMailboxScanProcess(email, password, provider, isDemo) {
            const progressBox = document.getElementById('mailboxScanProgress');
            const formBox = document.getElementById('formMailboxConnect');
            const titleEl = document.getElementById('scanStatusTitle');
            const logsEl = document.getElementById('scanTerminalLogs');

            progressBox.style.display = 'block';
            formBox.style.display = 'none';
            logsEl.innerHTML = '';

            const appendLog = (txt, isOk = true) => {
                const row = document.createElement('div');
                row.innerHTML = (isOk ? '<span style="color:#10b981;">[✓]</span> ' : '<span style="color:#ef4444;">[!]</span> ') + txt;
                logsEl.appendChild(row);
            };

            appendLog('Inicializando agente pericial Veritas Sentinel v2.4...');
            titleEl.innerText = 'Conectando túnel seguro SSL 993...';

            setTimeout(() => {
                appendLog('Negociando protocolo IMAP sobre SSL con el servidor...');
                titleEl.innerText = 'Autenticando buzón y abriendo carpeta INBOX...';

                setTimeout(() => {
                    appendLog('Accediendo a la bandeja de entrada y recuperando correos recientes...');
                    titleEl.innerText = 'Extrayendo cabeceras RFC 5322 y evaluando HeuristicEngine...';

                    // Petición real al backend PHP
                    fetch('api/scan_mailbox.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            email: email,
                            password: password,
                            provider: provider,
                            demo_mode: isDemo ? 1 : 0,
                            limit: 6
                        })
                    })
                    .then(r => r.json())
                    .then(res => {
                        if (res.success && res.messages) {
                            appendLog('Procesados ' + res.emails_scanned + ' mensajes. Amenazas detectadas: ' + res.threats_detected);
                            appendLog('Evaluación heurística finalizada con éxito.', true);
                            titleEl.innerText = '¡Auditoría completada exitosamente!';

                            setTimeout(() => {
                                closeMailboxModal();
                                applyMailboxScanResults(email, provider, res.messages);
                            }, 1200);
                        } else {
                            appendLog('Error: ' + (res.error || 'No se pudo completar el escaneo.'), false);
                            titleEl.innerText = 'Error en la conexión';
                            setTimeout(() => {
                                formBox.style.display = 'block';
                            }, 2000);
                        }
                    })
                    .catch(err => {
                        appendLog('Error de conexión con el servidor local.', false);
                        formBox.style.display = 'block';
                    });

                }, 900);
            }, 700);
        }

        function applyMailboxScanResults(email, provider, messages) {
            // Guardar en persistencia
            localStorage.setItem('veritas_connected_email', email);
            localStorage.setItem('veritas_email_provider', provider);

            // Actualizar etiquetas en la portada
            const currentDisp = document.getElementById('currentProtectedEmail');
            if (currentDisp) currentDisp.innerText = email;
            const statusText = document.getElementById('syncStatusText');
            if (statusText) statusText.innerHTML = 'Monitoreo Activo para: <strong style="color:var(--cyan);">' + escapeHtml(email) + '</strong> (Bandeja Sincronizada // ' + escapeHtml(provider.toUpperCase()) + ')';
            const inboxDisp = document.getElementById('inboxProtectedEmailDisplay');
            if (inboxDisp) inboxDisp.innerHTML = escapeHtml(email) + ' <span style="color:#10b981; font-weight:bold;">(Bandeja Auditada en Tiempo Real)</span>';
            const noticeEmail = document.getElementById('noticeEmailDisplay');
            if (noticeEmail) noticeEmail.innerText = email;

            // Actualizar arreglo de mensajes interceptados
            interceptedEmails.length = 0;
            messages.forEach(m => {
                interceptedEmails.push({
                    id: m.id,
                    radicado: m.radicado,
                    remitente: m.from,
                    asunto: m.subject,
                    fecha: m.date,
                    score: m.score,
                    estado: m.estado,
                    cuerpo: m.body,
                    anomalias: m.anomalias || [],
                    spf: m.spf || 'PASS',
                    dkim: m.dkim || 'PASS',
                    links: m.links || []
                });
            });

            // Actualizar contadores y tabla
            updateFilterButtonCounters();
            renderEmailList();
            if (interceptedEmails.length > 0) {
                selectEmail(interceptedEmails[0]);
            }

            // Cambiar a la pestaña de Bandeja & Cuarentena
            switchTab('inbox');

            if (window.showNotificationToast) {
                showNotificationToast('¡Buzón sincronizado! ' + messages.length + ' correos auditados con éxito.', 'success');
            } else {
                alert('🛡️ ¡Buzón sincronizado con éxito!\\nSe auditaron ' + messages.length + ' correos entrantes. Revisa los resultados a continuación.');
            }
        }
`;

// Insert mailboxJsLogic before closing script
if (!content.includes('// ASISTENTE DE VINCULACIÓN Y AUDITORÍA HEURÍSTICA DE BUZÓN')) {
    content = content.replace('// SISTEMA INTEGRAL DE AUTENTICACIÓN', mailboxJsLogic + '\n        // SISTEMA INTEGRAL DE AUTENTICACIÓN');
    console.log("✅ Added Mailbox Assistant JS logic to index.html");
}

// 3. ACTUALIZAR automateConnectAndSyncEmail PARA QUE ABRA EL ASISTENTE
const oldAutomateFn = `function automateConnectAndSyncEmail() {
            const input = document.getElementById('userEmailInput');
            const email = input ? input.value.trim() : '';
            if (!email || !email.includes('@') || !email.includes('.')) {
                alert('Por favor ingrese su dirección de correo electrónico válida (ej: su_correo@gmail.com).');
                if (input) input.focus();
                return;
            }`;

const newAutomateFn = `function automateConnectAndSyncEmail() {
            const input = document.getElementById('userEmailInput');
            const email = input ? input.value.trim() : '';
            openMailboxAssistantModal(email);
            return;
            const _unusedEmail = email;`;

if (content.includes(oldAutomateFn)) {
    content = content.replace(oldAutomateFn, newAutomateFn);
    console.log("✅ Updated automateConnectAndSyncEmail to open Mailbox Assistant Modal");
}

fs.writeFileSync(indexPath, content, 'utf8');
console.log("🎉 index.html successfully updated with Mailbox Scanner Assistant!");
