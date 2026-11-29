<?php
/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - PLANTILLA PERICIAL: pdf_template.php
 * Dictamen Forense Oficial de Evidencia Digital
 * ==============================================================================
 */

$detalles = $scan['detalles'] ?? [];
$vulnerabilidades = $detalles['vulnerabilidades'] ?? [];
$alertas = $detalles['alertas'] ?? [];
$domAudit = $detalles['dom_audit'] ?? [];
$brandCheck = $detalles['brand_check'] ?? [];

// Generar hash de integridad del informe
$hashCadena = ($scan['radicado'] ?? '') . ($scan['url'] ?? '') . ($scan['ip_host'] ?? '') . ($scan['score'] ?? '') . ($scan['creado_en'] ?? '');
$hashIntegridad = hash('sha256', $hashCadena);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>DICTAMEN-PERICIAL-<?= htmlspecialchars($scan['radicado']) ?></title>
    <style>
        @page {
            size: A4;
            margin: 1.5cm;
        }

        body {
            font-family: 'Georgia', 'Times New Roman', serif;
            color: #1a1a1a;
            line-height: 1.5;
            background: #ffffff;
            font-size: 13px;
            margin: 0;
            padding: 20px;
        }

        .pdf-header {
            border-bottom: 2px solid #2f6bff;
            padding-bottom: 15px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }

        .header-left h1 {
            font-size: 22px;
            margin: 0;
            color: #1a1a1a;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .header-left p {
            margin: 3px 0 0;
            color: #666;
            font-size: 11px;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        .header-right {
            text-align: right;
            font-family: monospace;
            font-size: 11px;
        }

        .radicado-badge {
            background: #2f6bff;
            color: white;
            padding: 4px 10px;
            border-radius: 3px;
            font-weight: bold;
            font-size: 12px;
            display: inline-block;
            margin-bottom: 5px;
        }

        .section-title {
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 1px;
            background: #eef3ff;
            color: #2c3e50;
            padding: 6px 12px;
            margin: 20px 0 10px;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            font-weight: bold;
            border-left: 4px solid #2f6bff;
        }

        table.forensic-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        table.forensic-table th, table.forensic-table td {
            border: 1px solid #d3cbbe;
            padding: 7px 10px;
            text-align: left;
        }

        table.forensic-table th {
            background: #faf7f2;
            font-size: 11px;
            text-transform: uppercase;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            color: #555;
            width: 30%;
        }

        .score-box {
            border: 2px solid #2f6bff;
            border-radius: 4px;
            padding: 15px;
            background: #fdfaf6;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .score-val {
            font-size: 32px;
            font-weight: bold;
            color: <?= $scan['score'] >= 70 ? '#b91c1c' : ($scan['score'] >= 26 ? '#b45309' : '#15803d') ?>;
            line-height: 1;
        }

        .stamp-box {
            margin-top: 40px;
            display: flex;
            justify-content: space-between;
            page-break-inside: avoid;
        }

        .signature-line {
            width: 250px;
            border-top: 1px solid #333;
            text-align: center;
            padding-top: 5px;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            font-size: 11px;
        }

        .integrity-hash {
            word-break: break-all;
            font-family: monospace;
            font-size: 10px;
            background: #f1f5ff;
            padding: 6px 10px;
            border-radius: 3px;
            margin-top: 20px;
        }

        .no-print-bar {
            background: #2c3e50;
            color: white;
            padding: 10px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            margin: -20px -20px 20px -20px;
        }

        @media print {
            .no-print-bar {
                display: none;
            }
            body {
                padding: 0;
            }
        }
    </style>
</head>
<body>

<div class="no-print-bar">
    <span>Dictamen Técnico Pericial Generado — Veritas Web (PhishGuard AI)</span>
    <div>
        <button onclick="window.print()" style="background:#2f6bff; color:white; border:none; padding:6px 16px; border-radius:4px; cursor:pointer; font-weight:bold;">
            [IMPRIMIR] Imprimir / Guardar como PDF
        </button>
        <button onclick="window.close()" style="background:#555; color:white; border:none; padding:6px 12px; border-radius:4px; cursor:pointer; margin-left:6px;">
            Cerrar
        </button>
    </div>
</div>

<div class="pdf-header">
    <div class="header-left">
        <h1>Dictamen Pericial Forense Digital</h1>
        <p>LABORATORIO DE AUDITORÍA HEURÍSTICA Y ANÁLISIS DE AMENAZAS // VERITAS WEB</p>
    </div>
    <div class="header-right">
        <span class="radicado-badge">RADICADO: <?= htmlspecialchars($scan['radicado']) ?></span><br>
        Fecha de Emisión: <?= date('d/m/Y H:i:s') ?><br>
        Clasificación: DOCUMENTO PERICIAL RESTRINGIDO
    </div>
</div>

<div class="score-box">
    <div>
        <h3 style="margin:0 0 5px; font-size:16px;">ÍNDICE DE RIESGO HEURÍSTICO</h3>
        <p style="margin:0; font-size:12px; color:#555;">Evaluación de amenazas cibernéticas, ingeniería social y suplantación institucional.</p>
    </div>
    <div style="text-align:right;">
        <span class="score-val"><?= $scan['score'] ?> / 100</span><br>
        <strong>DICTAMEN: <?= strtoupper($scan['estado']) ?></strong>
    </div>
</div>

<div class="section-title">1. Identificación del Objetivo y Telemetría de Servidor</div>
<table class="forensic-table">
    <tr>
        <th>URL Auditada</th>
        <td style="word-break:break-all;"><strong><?= htmlspecialchars($scan['url']) ?></strong></td>
    </tr>
    <tr>
        <th>Nombre de Dominio</th>
        <td><?= htmlspecialchars($scan['dominio']) ?></td>
    </tr>
    <tr>
        <th>Dirección IP Pública (Host)</th>
        <td><code><?= htmlspecialchars($scan['ip_host'] ?: 'No resuelta en DNS') ?></code></td>
    </tr>
    <tr>
        <th>País de Ubicación Física</th>
        <td><?= htmlspecialchars($scan['pais']) ?></td>
    </tr>
    <tr>
        <th>Proveedor de Red / Hosting / ASN</th>
        <td><?= htmlspecialchars($scan['hosting']) ?> <?= !empty($detalles['asn']) ? ' // ' . htmlspecialchars($detalles['asn']) : '' ?></td>
    </tr>
</table>

<div class="section-title">2. Auditoría Profunda del DOM (DOMDocument & XPath)</div>
<table class="forensic-table">
    <tr>
        <th>Campos Password (&lt;input type="password"&gt;)</th>
        <td><?= !empty($domAudit['has_password_input']) ? 'SÍ (Detectado formulario de captura de contraseña)' : 'No detectados' ?></td>
    </tr>
    <tr>
        <th>Exfiltración de Formularios (Cross-domain)</th>
        <td>
            <?php if (!empty($domAudit['malicious_forms'])): ?>
                <strong>ALERTA CRÍTICA:</strong> El formulario envía datos a servidores externos:
                <ul>
                    <?php foreach ($domAudit['malicious_forms'] as $mf): ?>
                        <li>Destino: <code><?= htmlspecialchars($mf['target']) ?></code> (Método: <?= htmlspecialchars($mf['method']) ?>)</li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                Sin envíos anómalos a dominios externos.
            <?php endif; ?>
        </td>
    </tr>
    <tr>
        <th>Cabecera del Servidor Web</th>
        <td><code><?= htmlspecialchars($domAudit['server_header'] ?? 'Oculto / No detectable') ?></code></td>
    </tr>
</table>

<div class="section-title">3. Hallazgos Heurísticos y Vulnerabilidades Técnicas</div>
<ul style="margin:10px 0 20px 20px;">
    <?php if (!empty($alertas)): ?>
        <?php foreach ($alertas as $al): ?>
            <li style="margin-bottom:6px;">
                <strong>[<?= htmlspecialchars($al['tipo'] ?? 'OBSERVACIÓN') ?>]</strong>
                <?= htmlspecialchars($al['mensaje'] ?? '') ?>
            </li>
        <?php endforeach; ?>
    <?php else: ?>
        <li>No se registraron anomalías críticas durante la inspección algorítmica.</li>
    <?php endif; ?>
</ul>

<div class="section-title">4. Conclusión Pericial y Cadena de Custodia Digital</div>
<p>
    El presente dictamen certifica la inspección técnica realizada sobre el enlace objetivo.
    <?php if ($scan['score'] >= 70): ?>
        Se concluye que el sitio presenta <strong>ALTO RIESGO DE SUPLANTACIÓN Y PHISHING</strong>. Se recomienda su bloqueo inmediato a nivel de DNS y pasarela de navegación corporativa.
    <?php elseif ($scan['score'] >= 26): ?>
        El sitio presenta <strong>RIESGO MODERADO / SOSPECHOSO</strong> debido a anomalías estructurales o configuración insegura.
    <?php else: ?>
        El sitio cumple con los estándares institucionales oficiales analizados en la fecha del dictamen.
    <?php endif; ?>
</p>

<div class="integrity-hash">
    <strong>SELLO CRIPTOGRÁFICO DE INTEGRIDAD (SHA-256):</strong><br>
    <?= $hashIntegridad ?>
</div>

<div class="stamp-box">
    <div class="signature-line">
        <strong>PERITO FORENSE DIGITAL</strong><br>
        Laboratorio Veritas Web // PhishGuard AI<br>
        Mesa Técnica de Ciberseguridad
    </div>

    <div class="signature-line">
        <strong>VALIDACIÓN INSTITUCIONAL</strong><br>
        Dictamen emitido bajo norma pericial<br>
        Fecha límite de custodia: <?= APP_LIMIT_DATE ?>
    </div>
</div>

</body>
</html>
