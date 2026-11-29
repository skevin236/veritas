<?php
// 1. Simular POST de YouTube en vivo
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = [
    'url' => 'https://www.youtube.com/watch?v=test123',
    'title' => 'YouTube - Música en Vivo',
    'screenshot_data' => 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQEASABIAAD/'
];
ob_start();
include __DIR__ . '/../api/live_page_audit.php';
$postOut = ob_get_clean();
$postRes = json_decode($postOut, true);
if (!$postRes || empty($postRes['success']) || $postRes['dominio'] !== 'youtube.com') {
    echo "FAIL POST YouTube: $postOut\n";
    exit(1);
}

// 2. Simular GET dashboard_feed
$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET['action'] = 'dashboard_feed';
ob_start();
include __DIR__ . '/../api/live_page_audit.php';
$getOut = ob_get_clean();
$getRes = json_decode($getOut, true);
if (!$getRes || empty($getRes['success']) || empty($getRes['events'])) {
    echo "FAIL GET dashboard_feed: $getOut\n";
    exit(1);
}

echo "Total studied in feed: " . $getRes['stats']['total_studied'] . "\n";
echo "Latest event: " . $getRes['events'][0]['dominio'] . " (" . $getRes['events'][0]['estado'] . ") screenshot=" . (!empty($getRes['events'][0]['screenshot']) ? 'YES' : 'NO') . "\n";
echo "LIVE TRACKING & JSON FEED VERIFIED OK!\n";
