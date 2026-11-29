/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - JAVASCRIPT: scanner.js
 * Auditoría Heurística en Tiempo Real, Semáforo 0-100 y Resguardo de IP
 * ==============================================================================
 */

document.addEventListener('DOMContentLoaded', function () {
    const scanForm = document.getElementById('scanForm');
    const scanInput = document.getElementById('scanUrlInput');
    const btnSubmit = document.getElementById('btnScanSubmit');
    const liveContainer = document.getElementById('liveResultContainer');

    if (!scanForm || !scanInput || !btnSubmit) return;

    scanForm.addEventListener('submit', async function (e) {
        // Interceptamos para escaneo AJAX rápido y fluido
        e.preventDefault();

        const targetUrl = scanInput.value.trim();
        if (!targetUrl) return;

        // Feedback de carga
        const originalBtnText = btnSubmit.innerHTML;
        btnSubmit.disabled = true;
        btnSubmit.innerHTML = '⏳ Analizando Heurística & DOM...';

        try {
            const response = await fetch('index.php?route=scan', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ url: targetUrl })
            });

            const data = await response.json();

            if (!data.success) {
                alert(data.error || 'Ocurrió un error al procesar el enlace.');
                btnSubmit.disabled = false;
                btnSubmit.innerHTML = originalBtnText;
                return;
            }

            // Renderizar el resultado con semáforo y resguardo de IP
            renderScanResult(data);

        } catch (error) {
            console.error('Error en escaneo:', error);
            // Fallback: enviar formulario tradicional
            scanForm.submit();
        } finally {
            btnSubmit.disabled = false;
            btnSubmit.innerHTML = originalBtnText;
        }
    });

    function renderScanResult(res) {
        if (!liveContainer) return;

        const estadoClass = 'semaforo-' + res.estado;
        const alertasHtml = (res.alertas && res.alertas.length > 0)
            ? res.alertas.map(a => `<li class="alert-item"><strong>[${escapeHtml(a.tipo || 'ALERTA')}]</strong> ${escapeHtml(a.mensaje || '')}</li>`).join('')
            : '<li class="alert-item-safe">No se identificaron anomalías críticas en el enlace auditado.</li>';

        const whatsappLink = res.whatsapp_url || `https://wa.me/573001234567?text=${encodeURIComponent('Hola Veritas Web, audité el enlace ' + res.url)}`;

        liveContainer.innerHTML = `
            <div class="card" style="border: 2px solid var(--color-border); animation: fadeIn 0.4s ease;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem; flex-wrap:wrap; gap:10px;">
                    <span class="badge-radicado">Radicado Pericial: <strong>${escapeHtml(res.radicado || 'N/A')}</strong></span>
                    <small class="text-muted">Tiempo de respuesta: ${res.tiempo_ejecucion_seg || '0.2'} seg</small>
                </div>

                <div class="semaforo-banner ${estadoClass}">
                    <div class="score-circle">
                        <span class="score-number">${res.score}</span>
                        <span class="score-label">/ 100</span>
                    </div>
                    <div class="score-meta">
                        <h3 style="font-size:1.4rem;">${escapeHtml(res.semaforo_texto || res.estado.toUpperCase())}</h3>
                        <p style="margin-top:4px;">Objetivo inspeccionado: <strong>${escapeHtml(res.dominio)}</strong></p>
                    </div>
                </div>

                <div class="grid-two-columns">
                    <div>
                        <h4 style="margin-bottom:0.75rem;">Resumen de Alertas Heurísticas</h4>
                        <ul class="vuln-list">${alertasHtml}</ul>
                    </div>

                    <div>
                        <h4 style="margin-bottom:0.75rem;">Telemetría del Servidor</h4>
                        <div class="telemetry-box">
                            <div class="telemetry-row">
                                <span class="telemetry-label">Dirección IP:</span>
                                <span class="telemetry-val code-val">${escapeHtml(res.telemetria.ip_host || '[RESERVADO]')}</span>
                            </div>
                            <div class="telemetry-row">
                                <span class="telemetry-label">País de Alojamiento:</span>
                                <span class="telemetry-val">${escapeHtml(res.telemetria.pais || 'Protegido')}</span>
                            </div>
                            <div class="telemetry-row">
                                <span class="telemetry-label">Proveedor / Hosting:</span>
                                <span class="telemetry-val">${escapeHtml(res.telemetria.hosting || '[DISPONIBLE EN DICTAMEN]')}</span>
                            </div>
                        </div>

                        <div class="notice-privacy">
                            <small><em>* La telemetría de red cruda (IP/ASN) se encuentra bajo custodia para el dictamen oficial.</em></small>
                        </div>

                        <div style="display:flex; gap:10px; flex-direction:column;">
                            <a href="index.php?route=solicitar-informe&analisis_id=${res.analisis_id || ''}" class="btn btn-primary btn-block">
                                [DOC] Solicitar Dictamen Formal en PDF
                            </a>
                            <a href="${whatsappLink}" target="_blank" class="btn btn-whatsapp btn-block">
                                [CHAT] Soporte Pericial Inmediato vía WhatsApp
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        `;

        liveContainer.style.display = 'block';
        liveContainer.scrollIntoView({ behavior: 'smooth' });
    }

    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
});
