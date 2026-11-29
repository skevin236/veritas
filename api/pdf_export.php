<?php
/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - EXPORTACIÓN FORENSE: pdf_export.php
 * Generación de Dictamen Pericial Oficial en formato PDF
 * ==============================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controllers/ForensicController.php';

$forensicController = new ForensicController();
$forensicController->generatePdf();
