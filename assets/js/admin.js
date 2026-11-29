/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - JAVASCRIPT: admin.js
 * Interacciones de la consola administrativa y mesa forense
 * ==============================================================================
 */

document.addEventListener('DOMContentLoaded', function () {
    // Confirmaciones de acciones sensibles
    const dangerForms = document.querySelectorAll('form[data-confirm]');
    dangerForms.forEach(form => {
        form.addEventListener('submit', function (e) {
            const message = form.getAttribute('data-confirm') || '¿Está seguro de ejecutar esta acción?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });

    // Auto-cierre de alertas informativas después de 6 segundos
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(al => {
        setTimeout(() => {
            al.style.transition = 'opacity 0.5s ease';
            al.style.opacity = '0';
            setTimeout(() => al.remove(), 500);
        }, 6000);
    });
});
