<?php
/**
 * API de Auto-Actualización y Auto-Entrenamiento de Threat Intelligence (MySQL + JSON + Scikit-Learn)
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../ml_engine/ThreatIntelligenceService.php';

use VeritasWeb\Security\PhishingDetection\ThreatIntelligenceService;

$input = json_decode(file_get_contents('php://input'), true) ?? $_REQUEST;
$action = $input['action'] ?? 'status';

$pdo = null;
try {
    $pdo = Database::getConnection();
} catch (Exception $e) {}

function resolveSyncPythonBinary(): string {
    $candidates = [
        'C:\\Users\\Admin\\AppData\\Local\\Programs\\Python\\Python310\\python.exe',
        'C:\\Python310\\python.exe',
        'python',
        'python3'
    ];
    foreach ($candidates as $cand) {
        if (str_contains($cand, '\\') && file_exists($cand)) {
            return escapeshellarg($cand);
        }
    }
    return 'python';
}

if ($action === 'sync_github') {
    $res = ThreatIntelligenceService::syncDisposableFromGithub($pdo);
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'learn') {
    $sender  = trim($input['sender'] ?? '');
    $subject = trim($input['subject'] ?? '');
    $body    = trim($input['body'] ?? ($input['text'] ?? ''));
    $label   = ($input['label'] ?? '') === 'phishing' ? 'phishing' : 'legitimo';

    $dbRes = ThreatIntelligenceService::recordFeedback($sender, $subject, $body, $label, $pdo);

    $pythonBin = resolveSyncPythonBinary();
    $script = escapeshellarg(__DIR__ . '/../ml_engine/predict_api.py');
    $fullText = trim($sender . ' ' . $subject . ' ' . $body);
    $cmd = sprintf('%s %s --feedback %s --text %s 2>&1', $pythonBin, $script, escapeshellarg($label), escapeshellarg($fullText));
    $mlOut = @shell_exec($cmd);
    $mlData = @json_decode($mlOut, true);

    echo json_encode([
        'success' => true,
        'db_sync' => $dbRes,
        'ml_retrain' => $mlData ?: ['success' => true, 'message' => 'Corpus guardado']
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'retrain') {
    $pythonBin = resolveSyncPythonBinary();
    $script = escapeshellarg(__DIR__ . '/../ml_engine/predict_api.py');
    $cmd = sprintf('%s %s --retrain 2>&1', $pythonBin, $script);
    $mlOut = @shell_exec($cmd);
    $mlData = @json_decode($mlOut, true);

    echo json_encode($mlData ?: ['success' => false, 'error' => $mlOut], JSON_UNESCAPED_UNICODE);
    exit;
}

// Default: status
$intel = ThreatIntelligenceService::load($pdo, true);
$dsPath = __DIR__ . '/../ml_engine/emails_dataset.json';
$dsTotal = 0;
$dsLegit = 0;
$dsPhish = 0;
if (file_exists($dsPath)) {
    $ds = json_decode((string)file_get_contents($dsPath), true)['dataset'] ?? [];
    $dsTotal = count($ds);
    foreach ($ds as $item) {
        if (($item['label'] ?? '') === 'legitimo') $dsLegit++;
        elseif (($item['label'] ?? '') === 'phishing') $dsPhish++;
    }
}

echo json_encode([
    'success' => true,
    'mysql_connected' => ($pdo !== null),
    'counts' => [
        'trusted_domains'    => count($intel['trusted_domains']),
        'brands_protected'   => count(array_unique(array_values($intel['brands_map']))),
        'authorized_esps'    => count($intel['esps']),
        'disposable_domains' => count($intel['disposable']),
        'malicious_domains'  => count($intel['malicious']),
        'risky_tlds'         => count($intel['risky_tlds']),
        'ml_dataset_total'   => $dsTotal,
        'ml_legit'           => $dsLegit,
        'ml_phishing'        => $dsPhish
    ]
], JSON_UNESCAPED_UNICODE);
