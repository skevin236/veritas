<?php
/**
 * VERITAS WEB (PHISHGUARD AI) - VISTA: Política de Cookies
 * Ruta: index.php?route=cookies
 */
$legalUpdated = 'Noviembre de 2026';
?>

<section class="page-head">
    <div class="page-head-main">
        <span class="eyebrow"><span class="eyebrow-dot"></span> Legal · Cookies</span>
        <h1 class="page-title">Política de Cookies</h1>
        <p class="page-sub">
            Qué tecnologías de almacenamiento usa <?= APP_NAME ?> en su navegador, para qué sirven y cómo puede
            gestionarlas. Actualizada en <?= $legalUpdated ?>.
        </p>
    </div>
    <div class="page-actions">
        <a href="<?= BASE_URL ?>/index.php?route=privacidad" class="btn btn-outline">Política de privacidad</a>
        <a href="<?= BASE_URL ?>/index.php?route=home" class="btn btn-primary">Volver al escáner</a>
    </div>
</section>

<div class="legal-layout">

    <aside class="legal-toc card" aria-label="Contenido de la política">
        <h2>Contenido</h2>
        <ol>
            <li><a href="#que-son">1. ¿Qué son las cookies?</a></li>
            <li><a href="#tipos">2. Tipos de cookies</a></li>
            <li><a href="#gestion">3. Cómo gestionarlas</a></li>
            <li><a href="#contacto">4. Actualizaciones y contacto</a></li>
        </ol>
    </aside>

    <article class="legal-doc card">

        <section class="legal-section" id="que-son">
            <h2>1. ¿Qué son las cookies?</h2>
            <p>
                Las cookies son pequeños archivos de texto que un sitio web guarda en el navegador cuando lo visita.
                Permiten que la plataforma recuerde información sobre su visita: si su sesión está iniciada, sus
                preferencias de interfaz o el estado de una operación en curso.
            </p>
            <p>
                Junto a las cookies tradicionales, <?= APP_NAME ?> usa <strong>almacenamiento local</strong>
                (<code>localStorage</code> y <code>sessionStorage</code>) y <strong>tokens</strong> de sesión. Estas
                tecnologías cumplen la misma función práctica que una cookie: conservar un dato en su navegador entre
                una página y otra, sin enviarlo a terceros.
            </p>
            <div class="legal-callout">
                <strong>En resumen:</strong> usamos estas tecnologías para que usted permanezca autenticado, para
                recordar sus preferencias y, cuando lo autoriza, para medir el uso de la plataforma de forma agregada.
            </div>
        </section>

        <section class="legal-section" id="tipos">
            <h2>2. Tipos de cookies que utilizamos</h2>

            <h3>Cookies técnicas y estrictamente necesarias</h3>
            <p>
                Son indispensables para que la plataforma funcione. Mantienen la sesión iniciada del usuario, gestionan
                los <strong>tokens de seguridad de autenticación (OAuth)</strong> y protegen la cuenta frente a ataques
                como <strong>CSRF</strong> (falsificación de peticiones en sitios cruzados). También registran el
                consentimiento de cookies que usted otorga. No pueden desactivarse desde la plataforma: sin ellas no es
                posible iniciar sesión ni sincronizar un correo.
            </p>

            <h3>Cookies de preferencias</h3>
            <p>
                Recuerdan configuraciones de la interfaz para que no tenga que elegirlas en cada visita, por ejemplo el
                <strong>tema claro u oscuro</strong> o el <strong>idioma</strong> de la plataforma. Si las bloquea, la
                plataforma sigue funcionando, pero volverá a los valores por defecto.
            </p>

            <h3>Cookies de análisis (opcionales)</h3>
            <p>
                Nos permiten medir de forma <strong>anónima y agregada</strong> el rendimiento y el uso de la plataforma
                (páginas más consultadas, errores, tiempos de carga) para mejorar el servicio. No identifican a personas
                y solo se activan con su consentimiento.
            </p>

            <div class="legal-callout is-warn">
                <strong>Aclaración importante:</strong> no utilizamos cookies publicitarias, no elaboramos perfiles
                comerciales y no rastreamos el contenido de los correos mediante cookies. El contenido de las
                comunicaciones que usted audita permanece privado y se procesa únicamente para emitir el dictamen
                técnico solicitado.
            </div>

            <table class="data-table" style="margin-top:1.2rem;">
                <thead>
                    <tr>
                        <th>Tecnología</th>
                        <th>Categoría</th>
                        <th>Finalidad</th>
                        <th>Duración</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><code>PHPSESSID</code></td>
                        <td><span class="chip chip-neutral">Técnica</span></td>
                        <td>Sesión autenticada y token anti-CSRF</td>
                        <td>Hasta cerrar sesión</td>
                    </tr>
                    <tr>
                        <td><code>veritas_theme</code></td>
                        <td><span class="chip chip-neutral">Preferencia</span></td>
                        <td>Tema claro u oscuro de la interfaz</td>
                        <td>12 meses</td>
                    </tr>
                    <tr>
                        <td><code>veritas_cookie_consent</code></td>
                        <td><span class="chip chip-neutral">Técnica</span></td>
                        <td>Guarda su decisión sobre este aviso</td>
                        <td>12 meses</td>
                    </tr>
                    <tr>
                        <td><code>veritas_connected_email</code></td>
                        <td><span class="chip chip-neutral">Técnica</span></td>
                        <td>Recuerda el buzón vinculado al monitoreo</td>
                        <td>Hasta desvincular</td>
                    </tr>
                    <tr>
                        <td>Analítica agregada</td>
                        <td><span class="chip chip-neutral">Análisis</span></td>
                        <td>Métricas anónimas de uso y rendimiento</td>
                        <td>Hasta 13 meses</td>
                    </tr>
                </tbody>
            </table>
        </section>

        <section class="legal-section" id="gestion">
            <h2>3. Cómo gestionar o desactivar las cookies</h2>
            <p>
                Puede bloquear o eliminar las cookies de <?= APP_NAME ?> desde la configuración de su navegador. Cada
                navegador agrupa estas opciones en un menú distinto:
            </p>
            <ul>
                <li><strong>Chrome:</strong> Configuración › Privacidad y seguridad › Cookies y otros datos de sitios.</li>
                <li><strong>Firefox:</strong> Preferencias › Privacidad y seguridad › Cookies y datos del sitio.</li>
                <li><strong>Safari:</strong> Preferencias › Privacidad › Gestionar datos de sitios web.</li>
                <li><strong>Edge:</strong> Configuración › Privacidad, búsqueda y servicios › Cookies y permisos de sitios.</li>
            </ul>
            <div class="legal-callout is-warn">
                <strong>Tenga en cuenta:</strong> si bloquea las cookies técnicas, no podrá iniciar sesión ni
                sincronizar su correo con el agente, porque la sesión y los tokens de seguridad dependen de ellas.
            </div>
            <p>
                También puede eliminar el consentimiento guardado borrando los datos del sitio; el aviso de cookies
                volverá a aparecer en su próxima visita.
            </p>
        </section>

        <section class="legal-section" id="contacto">
            <h2>4. Actualizaciones y contacto</h2>
            <p>
                Esta política puede actualizarse para reflejar cambios en las tecnologías que empleamos o en la
                normativa aplicable. La fecha de la última revisión aparece siempre al inicio de esta página.
            </p>
            <p>
                Si tiene dudas sobre el uso de cookies o sobre el tratamiento de sus datos, escriba a
                <a href="mailto:<?= CONTACT_EMAIL ?>"><?= CONTACT_EMAIL ?></a>.
            </p>

            <div class="legal-meta">
                <span><strong>Última actualización:</strong> <?= $legalUpdated ?></span>
                <span><strong>País:</strong> Colombia</span>
                <span><strong>Marco aplicable:</strong> Ley 1581 de 2012 y Decreto 1377 de 2013</span>
            </div>
        </section>

    </article>
</div>
