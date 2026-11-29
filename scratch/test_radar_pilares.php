<?php
// Simula una petición POST JSON hacia api/check_breaches.php vía CLI
$_SERVER['REQUEST_METHOD'] = 'POST';
$payload = [
    'email' => 'auditoria@empresa.com',
    'is_connected' => true,
    'inbox_messages' => [
        ['sender' => 'billing@openai.com', 'subject' => 'Your OpenAI invoice', 'estado' => 'seguro', 'score' => 6, 'date' => 'Hoy'],
        ['sender' => 'cursos@platzi.com', 'subject' => 'Nueva ruta SOC', 'estado' => 'seguro', 'score' => 5, 'date' => 'Hoy'],
        ['sender' => 'notificaciones-embargos@dian-coactivo-colombia.xyz', 'subject' => 'Mandamiento de embargo', 'estado' => 'critico', 'score' => 98, 'date' => 'Hoy']
    ]
];

// Guardamos en temp stream y llamamos check_breaches.php en subproceso
$tmp = sys_get_temp_dir() . '/radar_test.json';
file_put_contents($tmp, json_encode($payload));
$cmd = 'C:\\xampp\\php\\php.exe -r "$raw = file_get_contents(\'' . str_replace('\\', '\\\\', $tmp) . '\'); $_POST = json_decode($raw, true); include \'api/check_breaches.php\';"';
$out = shell_exec($cmd);
@unlink($tmp);

$res = json_decode($out, true);
if (!$res || empty($res['success'])) {
    echo "FAIL: Invalid JSON output\n$out\n";
    exit(1);
}

echo "Success: " . ($res['success'] ? 'true' : 'false') . "\n";
echo "Score Exposicion: " . $res['score_exposicion'] . " (" . $res['nivel_riesgo'] . ")\n";
echo "Pilar 1 (Timeline count): " . count($res['timeline_history']) . "\n";
echo "Pilar 2 (Insecure apps count): " . count($res['insecure_apps']) . "\n";
echo "Pilar 3 (Urgency): " . $res['password_diagnostics']['urgency_label'] . "\n";
echo "Pilar 4 (Matrix rows): " . count($res['exposed_data_matrix']) . "\n";
echo "Pilar 5 (SHA-256 hash): " . substr($res['legal_hash_sha256'], 0, 16) . "...\n";
echo "Inventario (Linked apps count): " . count($res['linked_apps']) . "\n";

if (count($res['timeline_history']) < 3 || count($res['insecure_apps']) < 1 || count($res['exposed_data_matrix']) !== 4 || count($res['linked_apps']) < 3) {
    echo "FAIL: Missing pillar data\n";
    exit(1);
}
echo "ALL 5 PILARES & INVENTARIO VERIFIED OK!\n";
