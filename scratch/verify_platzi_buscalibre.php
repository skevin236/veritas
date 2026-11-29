<?php
require_once __DIR__ . '/../ml_engine/DnsAuthenticator.php';
require_once __DIR__ . '/../ml_engine/HomoglyphDetector.php';
use VeritasWeb\Security\PhishingDetection\DnsAuthenticator;
use VeritasWeb\Security\PhishingDetection\HomoglyphDetector;

echo "--- DNS AUTHENTICATOR TESTS ---" . PHP_EOL;
$d1 = DnsAuthenticator::authenticateDomain('platzi.com');
echo "platzi.com: " . $d1['status'] . " (Score: " . $d1['risk_score'] . ")" . PHP_EOL;

$d2 = DnsAuthenticator::authenticateDomain('buscalibre.com');
echo "buscalibre.com: " . $d2['status'] . " (Score: " . $d2['risk_score'] . ")" . PHP_EOL;

$d3 = DnsAuthenticator::authenticateDomain('cursos-platzi-descuentos.xyz');
echo "cursos-platzi-descuentos.xyz: " . $d3['status'] . " (Score: " . $d3['risk_score'] . ")" . PHP_EOL;

echo "--- HOMOGLYPH DETECTOR TESTS ---" . PHP_EOL;
$h1 = HomoglyphDetector::analyzeDomain('platzi.com');
echo "platzi.com spoofing: " . ($h1['is_spoofing'] ? 'YES' : 'NO') . PHP_EOL;

$h2 = HomoglyphDetector::analyzeDomain('buscalibre.com');
echo "buscalibre.com spoofing: " . ($h2['is_spoofing'] ? 'YES' : 'NO') . PHP_EOL;

$h3 = HomoglyphDetector::analyzeDomain('platzi-cursos.xyz');
echo "platzi-cursos.xyz spoofing: " . ($h3['is_spoofing'] ? 'YES' : 'NO') . PHP_EOL;
