<?php
$body = json_encode(['email' => 'usuario@empresa.com', 'demo_mode' => 1, 'limit' => 5]);
$ctx = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/json\r\n",
        'content' => $body,
        'timeout' => 8
    ]
]);
$res = @file_get_contents('http://localhost/veritas/api/scan_mailbox.php', false, $ctx);
if ($res) {
    $data = json_decode($res, true);
    echo "SUCCESS: " . ($data['success'] ? 'YES' : 'NO') . PHP_EOL;
    echo "EMAILS_SCANNED: " . ($data['emails_scanned'] ?? 0) . PHP_EOL;
    echo "THREATS_DETECTED: " . ($data['threats_detected'] ?? 0) . PHP_EOL;
    foreach (($data['messages'] ?? []) as $m) {
        echo sprintf("From: %-35s | Score: %-3s | Estado: %-8s\n", substr($m['from'], 0, 35), $m['score'], $m['estado']);
    }
} else {
    echo "Failed to connect to local Apache server." . PHP_EOL;
}
