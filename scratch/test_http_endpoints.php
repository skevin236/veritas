<?php
$url = 'http://localhost/veritas/api/check_breaches.php';
$data = json_encode(['email' => 'juan@ejemplo.com']);
$options = [
    'http' => [
        'header'  => "Content-type: application/json\r\n",
        'method'  => 'POST',
        'content' => $data,
        'timeout' => 5
    ]
];
$context = stream_context_create($options);
$result = @file_get_contents($url, false, $context);
if ($result) {
    $json = json_decode($result, true);
    echo "PILAR 1 STATUS: " . ($json['pilar1']['status'] ?? 'N/A') . PHP_EOL;
    echo "PILAR 1 EXPOSURES: " . count($json['pilar1']['breaches'] ?? []) . PHP_EOL;
    echo "INVENTORY COUNT: " . count($json['pilar2']['inventory'] ?? []) . PHP_EOL;
    foreach (($json['pilar2']['inventory'] ?? []) as $inv) {
        echo " - App: " . ($inv['app'] ?? '') . " | Scope: " . ($inv['permissions'] ?? '') . PHP_EOL;
    }
} else {
    echo "Failed to contact HTTP endpoint." . PHP_EOL;
}
