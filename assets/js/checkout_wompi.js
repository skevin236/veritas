/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - JAVASCRIPT: checkout_wompi.js
 * Integración de pasarela Wompi (Bancolombia) con firma de integridad SHA-256
 * ==============================================================================
 */

window.WompiGateway = {
    openCheckout: function(data) {
        // En entorno de producción se carga el script oficial: https://checkout.wompi.co/widget.js
        if (typeof WidgetCheckout !== 'undefined') {
            const checkout = new WidgetCheckout({
                currency: 'COP',
                amountInCents: data.monto_centavos,
                reference: data.referencia,
                publicKey: data.wompi_public_key,
                signature: {
                    integrity: data.wompi_signature
                },
                redirectUrl: data.redirect_url
            });
            checkout.open(function (result) {
                const transaction = result.transaction;
                console.log('Transacción Wompi:', transaction);
                window.location.href = data.redirect_url;
            });
        } else {
            // Modo Sandbox / Fallback directo
            console.log("Inicializando Wompi Checkout con firma:", data.wompi_signature);
            window.location.href = data.redirect_url;
        }
    }
};
