<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$outDir = __DIR__ . '/../storage/temp_pages';
if (!is_dir($outDir)) {
    mkdir($outDir, 0777, true);
}

$routes = [
    'home.html' => '/',
    'katalog.html' => '/fasilitas',
    'panduan.html' => '/panduan',
    'lacak.html' => '/lacak',
    'tamu.html' => '/peminjaman/eksternal',
];

foreach ($routes as $file => $uri) {
    $request = Illuminate\Http\Request::create($uri, 'GET');
    $response = $kernel->handle($request);
    $content = str_replace(['http://localhost:8000/', 'http://localhost/'], '/', $response->getContent());
    file_put_contents($outDir . '/' . $file, $content);
    echo 'Rendered ' . $file . ' (' . strlen($content) . ' bytes)' . PHP_EOL;
}
