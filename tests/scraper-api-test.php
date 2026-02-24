#!/usr/bin/env php
<?php
/**
 * Test skripta za Scraper API.
 * Pokretanje: php tests/scraper-api-test.php
 * Zahteva: APP_URL i CATALOG_SCRAPER_API_KEY u .env
 */

$baseUrl = getenv('APP_URL') ?: 'http://localhost';
$apiKey = getenv('CATALOG_SCRAPER_API_KEY') ?: 'test-key';

if (empty($apiKey)) {
    echo "Postavi CATALOG_SCRAPER_API_KEY u .env (npr. CATALOG_SCRAPER_API_KEY=test-key)\n";
    exit(1);
}

$url = rtrim($baseUrl, '/') . '/api/scraper/products';

$payload = [
    'name' => 'Test Proizvod – Pakovanje i Boje',
    'sku' => 'SCRAPER-TEST-' . time(),
    'price' => 99.99,
    'variations' => [
        ['Pakovanje' => 'Tuba', 'Boje' => 'A1'],
        ['Pakovanje' => 'Tuba', 'Boje' => 'A2'],
        ['Pakovanje' => 'Tuba', 'Boje' => 'A3'],
        ['Pakovanje' => 'Kapsula', 'Boje' => 'B1'],
    ],
];

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($payload),
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'X-API-Key: ' . $apiKey,
    ],
    CURLOPT_RETURNTRANSFER => true,
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP $httpCode\n";
echo "Response: " . $response . "\n";

$data = json_decode($response, true);
if ($data['success'] ?? false) {
    echo "\nOK – Proizvod ID: " . ($data['product_id'] ?? '?') . ", varijanti: " . ($data['variants_count'] ?? '?') . "\n";
    echo "Proveri u adminu da li se prikazuju Tuba->A1,A2,A3 i Kapsula->B1.\n";
    exit(0);
}

echo "\nGreška\n";
exit(1);
