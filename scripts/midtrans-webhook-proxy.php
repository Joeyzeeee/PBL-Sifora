<?php

/**
 * Proxy lokal khusus webhook Midtrans Sandbox.
 * Jalankan: php -S 127.0.0.1:8765 scripts/midtrans-webhook-proxy.php
 * Tunnel hanya boleh diarahkan ke port 8765, bukan port aplikasi 8000.
 */

declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
register_shutdown_function(static function () use ($path): void {
    $route = $path === '/midtrans/webhook' ? 'webhook' : 'other';
    $method = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' ? 'POST' : 'other';
    $line = gmdate('Y-m-d\TH:i:s\Z')." method={$method} route={$route} status=".http_response_code().PHP_EOL;
    file_put_contents(__DIR__.'/../storage/app/tunnel/requests.log', $line, FILE_APPEND | LOCK_EX);
});
if ($path !== '/midtrans/webhook' || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(404);
    header('Content-Type: application/json');
    echo '{"message":"Not found"}';
    return;
}

$contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
if ($contentType !== 'application/json') {
    http_response_code(415);
    header('Content-Type: application/json');
    echo '{"message":"JSON required"}';
    return;
}

$body = file_get_contents('php://input', false, null, 0, 65537);
if ($body === false || strlen($body) > 65536) {
    http_response_code(413);
    header('Content-Type: application/json');
    echo '{"message":"Payload too large"}';
    return;
}

$request = curl_init('http://127.0.0.1:8000/midtrans/webhook');
curl_setopt_array($request, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $body,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
    CURLOPT_CONNECTTIMEOUT => 2,
    CURLOPT_TIMEOUT => 15,
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_RETURNTRANSFER => true,
]);
$response = curl_exec($request);
$status = curl_getinfo($request, CURLINFO_HTTP_CODE);
curl_close($request);

header('Content-Type: application/json');
if ($response === false || $status < 100 || $status >= 300) {
    http_response_code($status >= 300 && $status < 400 ? 502 : ($status ?: 502));
    echo $response === false || ($status >= 300 && $status < 400)
        ? '{"message":"Webhook upstream unavailable"}'
        : $response;
    return;
}

http_response_code($status);
echo $response;
