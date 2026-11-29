<?php
/**
 * VERITAS WEB (PHISHGUARD AI) - VISTA: Política de Privacidad
 * Ruta: index.php?route=privacidad
 * Mismo layout, tipografía y componentes que la Política de Cookies.
 */
$legalUpdated = 'Noviembre de 2026';
?>

<section class="page-head">
    <div class="page-head-main">
        <span class="eyebrow"><span class="eyebrow-dot"></span> Legal · Privacidad</span>
        <h1 class="page-title">Política de Privacidad</h1>
        <p class="page-sub">
            Cómo <?= APP_NAME ?> recolecta, usa y protege los datos personales de quienes usan la plataforma de
            auditoría heurística y dictámenes periciales. Actualizada en <?= $legalUpdated ?>.
        </p>
    </div>
    <div class="page-actions">
        <a href="<?= BASE_URL ?>/index.php?route=cookies" class="btn btn-outline">Política de cookies</a>
        <a href="<?= BASE_URL ?>/index.php?route=home" class="btn btn-primary">Volver al escáner</a>
    </div>
</section>

<div class="legal-layout">

    <aside class="legal-toc card" aria-label="Contenido de la política">
        <h2>Contenido</h2>
        <ol>
            <li><a href="#responsable">1. Responsable</a></li>
            <li><a href="#datos">2. Datos que tratamos</a></li>
            <li><a href="#finalidad">3. Finalidad y base legal</a></li>
            <li><a href="#conservacion">4. Conservación</a></li>
            <li><a href="#derechos">5. Sus derechos</a></li>
            <li><a href="#seguridad">6. Seguridad</a></li>
            <li><a href="#contacto">7. Contacto</a></li>
        </ol>
    </aside>

    <article class="legal-doc card">

        <section class="legal-section" id="responsable">
            <h2>1. Responsable del tratamiento</h2>
            <p>
                <?= APP_NAME ?> (<?= APP_SUBTITLE ?>) es responsable del tratamiento de los datos personales que se
                recolectan a través de esta plataforma. El tratamiento se realiza conforme a la Ley 1581 de 2012, el
                Decreto 1377 de 2013 y demás normas colombianas sobre protección de datos personales.
            </p>
            <div class="legal-meta">
                <span><strong>País:</strong> Colombia</span>
                <span><strong>Contacto:</strong> <a href="mailto:<?= CONTACT_EMAIL ?>"><?= CONTACT_EMAIL ?></a></span>
            </div>
        </section>

        <section class="legal-section" id="datos">
            <h2>2. Datos que tratamos</h2>
            <ul>
                <li><strong>Datos de cuenta:</strong> nombre, correo electrónico, rol asignado y credenciales almacenadas con cifrado BCRYPT.</li>
                <li><strong>Datos de monitoreo:</strong> direcciones de correo que usted vincula voluntariamente al agente y metadatos técnicos de los mensajes auditados (remitente, asunto, enlaces).</li>
                <li><strong>Telemetría de red:</strong> IP del servidor emisor, país, proveedor de hosting y resultados heurísticos.</li>
                <li><strong>Datos de facturación:</strong> plan adquirido, referencia de la transacción y estado del pago procesado por Wompi o Nequi.</li>
            </ul>
            <div class="legal-callout">
                <strong>No solicitamos</strong> claves de correo distintas a las necesarias para la conexión autorizada,
                ni datos sensibles, ni información financiera completa: los pagos se procesan íntegramente en las
                pasarelas.
            </div>
        </section>

        <section class="legal-section" id="finalidad">
            <h2>3. Finalidad y base legal</h2>
            <p>Tratamos sus datos para:</p>
            <ul>
                <li>Ejecutar la auditoría heurística y emitir los dictámenes periciales solicitados.</li>
                <li>Mantener la sesión, autenticar su identidad y proteger la cuenta frente a accesos no autorizados.</li>
                <li>Gestionar suscripciones, pagos y soporte técnico.</li>
                <li>Enviar alertas de seguridad relacionadas con su buzón protegido.</li>
            </ul>
            <p>
                La base legal es la ejecución del contrato de servicio y su consentimiento previo, informado y expreso,
                que usted otorga al crear la cuenta y vincular un correo.
            </p>
        </section>

        <section class="legal-section" id="conservacion">
            <h2>4. Conservación de la información</h2>
            <p>
                Los datos de cuenta se conservan mientras la cuenta permanezca activa. Los registros de auditoría y
                dictámenes se guardan durante el tiempo necesario para atender obligaciones legales, periciales y de
                soporte. Al desvincular un buzón, se eliminan los metadatos asociados salvo aquellos requeridos por una
                cadena de custodia en curso.
            </p>
        </section>

        <section class="legal-section" id="derechos">
            <h2>5. Sus derechos</h2>
            <p>Como titular de los datos usted puede, en cualquier momento:</p>
            <ul>
                <li>Conocer, actualizar y rectificar sus datos personales.</li>
                <li>Solicitar prueba de la autorización otorgada.</li>
                <li>Ser informado sobre el uso que se da a sus datos.</li>
                <li>Revocar la autorización y solicitar la supresión, cuando no exista un deber legal de conservarlos.</li>
                <li>Presentar quejas ante la Superintendencia de Industria y Comercio (SIC).</li>
            </ul>
            <p>
                Para ejercer estos derechos escriba a <a href="mailto:<?= CONTACT_EMAIL ?>"><?= CONTACT_EMAIL ?></a>
                indicando el derecho que desea ejercer. Responderemos en los términos legales aplicables.
            </p>
        </section>

        <section class="legal-section" id="seguridad">
            <h2>6. Seguridad de la información</h2>
            <p>
                Aplicamos cifrado de credenciales, validación de firmas SHA-256 en los webhooks de pago y controles de
                acceso por rol. Las direcciones IP reales de los emisores fraudulentos se resguardan bajo cadena de
                custodia pericial y solo se entregan a la autoridad competente o al solicitante del dictamen.
            </p>
            <p>
                Para conocer en detalle las tecnologías de almacenamiento que usamos en el navegador, consulte nuestra
                <a href="<?= BASE_URL ?>/index.php?route=cookies">Política de Cookies</a>.
            </p>
        </section>

        <section class="legal-section" id="contacto">
            <h2>7. Contacto</h2>
            <p>
                Dudas, solicitudes o reclamos sobre el tratamiento de sus datos:
                <a href="mailto:<?= CONTACT_EMAIL ?>"><?= CONTACT_EMAIL ?></a>.
            </p>
            <div class="legal-meta">
                <span><strong>Última actualización:</strong> <?= $legalUpdated ?></span>
                <span><strong>País:</strong> Colombia</span>
            </div>
        </section>

    </article>
</div>
