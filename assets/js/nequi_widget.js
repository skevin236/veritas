/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - JAVASCRIPT: nequi_widget.js
 * Integración de pasarela Nequi Negocios (QR y Notificación Push)
 * ==============================================================================
 */

window.NequiGateway = {
    renderQrModal: function(data) {
        console.log("Generando solicitud de pago Nequi con referencia:", data.referencia);
        window.location.href = data.redirect_url;
    }
};
