<?php
/**
 * API REST: Auto-Training Worker para Reentrenamiento Continuo del Modelo Ensemble
 * - Sincroniza nuevos registros de ml_feedback_corpus en MySQL hacia ml_engine/emails_dataset.json
 - Llance predict_api.py --retrain en segundo plano cuando haya nuevos datos aprendidos
 - Devuelve el estado actual del entrenamiento
 * 
 * Acceso: api/auto_retrain_worker.php?action=check_training
 * O POST con JSON: { "trigger": true }
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

@session_write_close();

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../ml_engine/ThreatIntelligenceService.php';

$pdo = null;
try {
    $pdo = Database::getConnection();
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Error de conexión a la base de datos: ' . $e->getMessage()]);
    exit;
}

$action = $_GET['action'] ?? ($_POST['action'] ?? 'check_training');

if ($action === 'check_training') {
    // Verificar si hay nuevos datos aprendidos desde el último chequeo
    // Consultar la tabla ml_feedback_corpus por registros no sincronizados
    $stmt = $pdo->prepare("
        SELECT COUNT(*) AS nuevo_total, 
               MAX(creado_en) AS ultimo_registro
        FROM ml_feedback_corpus
    ");
    $stmt->execute();
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);

    $nuevo_total = (int)$stats['nuevo_total'];
    $ultimo_registro = $stats['ultimo_registro'];

    // Verificar dataset actual
    $dataset_path = __DIR__ . '/../ml_engine/emails_dataset.json';
    $dataset_actual = 0;
    $legitimos_actual = 0;
    $phishing_actual = 0;

    if (file_exists($dataset_path)) {
        $data = json_decode(file_get_contents($dataset_path), true);
        if (is_array($data) && isset($data['dataset'])) {
            $dataset_actual = count($data['dataset']);
            $legitimos_actual = count(array_filter($data['dataset'], function($item) {
                return $item['label'] === 'legitimo';
            }));
            $phishing_actual = count(array_filter($data['dataset'], function($item) {
                return $item['label'] === 'phishing';
            }));
        }
    }

    // Determinar si hay suficientes nuevos datos para disparar reentrenamiento
    // Umbral: al menos 5 nuevos dominios aprendidos o 10% de crecimiento
    $hay_nuevos = false;
    $motivo = '';

    if ($nuevo_total >= 5) {
        $hay_nuevos = true;
        $motivo = 'Se detectaron ' . $nuevo_total . ' registros de feedback aprendidos en la base de datos.';
    } elseif ($dataset_actual > 0 && $nuevo_total > 0) {
        $tasa_crecimiento = $nuevo_total / max(1, $dataset_actual);
        if ($tasa_crecimiento >= 0.10) {
            $hay_nuevos = true;
            $motivo = 'Crecimiento del ' . number_format($tasa_crecimiento * 100, 1) . '% en el dataset de ' . $dataset_actual . ' a ' . ($dataset_actual + $nuevo_total) . ' registros.';
        }
    }

    if ($hay_nuevos) {
        // Sincronizar registros hacia emails_dataset.json
        $registros_sincronizados = sincronizarDataset($pdo, $dataset_path);

        // lanzar reentrenamiento en segundo plano
        $training_id = 'train_' . date('Ymd_His') . '_' . uniqid();
        $comando_python = 'C:\Users\Admin\AppData\Local\Programs\Python\Python310\python.exe';
        $script_predict = 'C:\Users\Admin\Desktop\univertidad\Desarrollo web\ml_engine\predict_api.py';
        $bg_cmd = 'start /B "" ' . escapeshellarg($comando_python) . ' ' . escapeshellarg($script_predict) . ' --retrain > NUL 2> NUL';

        $proceso_lanzado = exec($bg_cmd, $output, $return_code);

        // Registrar el entrenamiento en un archivo de estado temporal
        $estado_path = __DIR__ . '/../temp/training_state.json';
        $estado = [
            'training_id' => $training_id,
            'timestamp' => date('Y-m-d H:i:s'),
            'dataset_anterior' => $dataset_actual,
            'nuevos_registros' => $registros_sincronizados,
            'estado' => 'en_progreso',
            'mensaje' => 'Reentrenamiento iniciado en segundo plano'
        ];
        $directorio = dirname($estado_path);
        if (!is_dir($directorio)) {
            mkdir($directorio, 0777, true);
        }
        file_put_contents($estado_path, json_encode($estado, JSON_UNESCAPED_UNICODE));

        echo json_encode([
            'success' => true,
            'training_id' => $training_id,
            'dataset_anterior' => $dataset_actual,
            'nuevos_registros' => $registros_sincronizados,
            'dataset_nuevo' => $dataset_actual + $registros_sincronizados,
            'estado' => 'iniciado',
            'mensaje' => $motivo . ' Reentrenamiento lanzado en segundo plano.'
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'dataset_actual' => $dataset_actual,
            'registros_corpus' => $nuevo_total,
            'hay_nuevos' => false,
            'mensaje' => 'No hay suficientes nuevos datos aprendidos para desencadenar reentrenamiento. Se requiere al menos 5 nuevos registros o 10% de crecimiento.'
        ]);
    }
}

function sincronizarDataset($pdo, string $dataset_path): int {
    $data = ['dataset' => []];
    if (file_exists($dataset_path)) {
        $decoded = json_decode(file_get_contents($dataset_path), true);
        if (is_array($decoded) && isset($decoded['dataset']) && is_array($decoded['dataset'])) {
            $data = $decoded;
        }
    }

    // Obtener registros reales del corpus que aún no están en el dataset
    $stmt = $pdo->prepare("
        SELECT id, remitente, dominio, asunto, cuerpo, etiqueta, creado_en
        FROM ml_feedback_corpus
        WHERE creado_en > DATE_SUB(NOW(), INTERVAL 30 DAY)
        ORDER BY creado_en DESC
        LIMIT 500
    ");
    $stmt->execute();
    $nuevos_registros = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $registros_sincronizados = 0;

    foreach ($nuevos_registros as $registro) {
        $etiqueta = $registro['etiqueta'] ?? 'legitimo';
        if (!in_array($etiqueta, ['legitimo', 'phishing'], true)) {
            $etiqueta = 'legitimo';
        }

        $dominio = trim((string)($registro['dominio'] ?? ''));
        $remitente = trim((string)($registro['remitente'] ?? $dominio));
        $asunto = trim((string)($registro['asunto'] ?? ''));
        $cuerpo = trim((string)($registro['cuerpo'] ?? ''));
        $textoCorreo = trim($asunto . ' ' . $cuerpo);
        if ($textoCorreo === '') {
            $textoCorreo = 'Dominio auditado: ' . $dominio;
        }
        if ($remitente !== '') {
            $textoCorreo .= ' - Remitente: ' . $remitente;
        }

        $existe = false;
        foreach ($data['dataset'] as $item) {
            $existingText = strtolower((string)($item['correo'] ?? ''));
            if ($existingText === strtolower($textoCorreo) || ($dominio !== '' && str_contains($existingText, strtolower($dominio)))) {
                $existe = true;
                break;
            }
        }

        if (!$existe) {
            $data['dataset'][] = [
                'label' => $etiqueta,
                'correo' => $textoCorreo
            ];
            $registros_sincronizados++;
        }
    }

    if ($registros_sincronizados > 0) {
        file_put_contents($dataset_path, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }

    return $registros_sincronizados;
}