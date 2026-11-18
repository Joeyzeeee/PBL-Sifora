<?php

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$user = User::role('student')->where('login_id', '2341720001')->first()
    ?? User::role('student')->firstOrFail();
Auth::login($user);
view()->share('errors', new \Illuminate\Support\ViewErrorBag());

$htmlDir = base_path('output/html');
$screenDir = base_path('output/screenshots');
if (! is_dir($htmlDir)) mkdir($htmlDir, 0777, true);
if (! is_dir($screenDir)) mkdir($screenDir, 0777, true);

$routes = [
    'student_katalog' => [
        'uri' => '/fasilitas',
        'handler' => function ($req) {
            $controller = app(\App\Http\Controllers\SiforaController::class);
            return $controller->fasilitasIndex($req)->render();
        }
    ],
    'student_facility_show' => [
        'uri' => '/fasilitas/GRH-01',
        'handler' => function ($req) {
            $controller = app(\App\Http\Controllers\SiforaController::class);
            return $controller->fasilitasShow($req, 'GRH-01')->render();
        }
    ],
    'student_booking_wizard' => [
        'uri' => '/peminjaman/buat?fasilitas=GRH-01',
        'handler' => function ($req) {
            $controller = app(\App\Http\Controllers\SiforaController::class);
            return $controller->peminjamanCreate()->render();
        }
    ]
];

$chromePath = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';

foreach ($routes as $name => $config) {
    $req = Request::create($config['uri'], 'GET');
    $req->setUserResolver(fn () => $user);
    $route = app('router')->getRoutes()->match($req);
    $route->bind($req);
    $req->setRouteResolver(fn () => $route);
    app()->instance('request', $req);

    $content = $config['handler']($req);

    // Ensure assets resolve properly in headless chrome file:/// context
    $content = str_replace('http://localhost/assets/', 'file:///C:/PBL-Sifora/public/assets/', $content);
    $content = str_replace('http://localhost:8000/assets/', 'file:///C:/PBL-Sifora/public/assets/', $content);
    $content = str_replace('http://localhost/js/', 'file:///C:/PBL-Sifora/public/js/', $content);
    $content = str_replace('http://localhost:8000/js/', 'file:///C:/PBL-Sifora/public/js/', $content);

    $htmlFile = str_replace('\\', '/', "{$htmlDir}/{$name}.html");
    file_put_contents($htmlFile, $content);
    echo "Saved HTML: {$htmlFile}\n";

    $desktopPng = str_replace('\\', '/', "{$screenDir}/{$name}_desktop.png");
    $mobilePng = str_replace('\\', '/', "{$screenDir}/{$name}_mobile.png");

    // Screenshot Desktop (1366x900)
    $cmdDesktop = "\"{$chromePath}\" --headless=new --disable-gpu --window-size=1366,900 --virtual-time-budget=2000 --screenshot=\"{$desktopPng}\" \"file:///{$htmlFile}\"";
    shell_exec($cmdDesktop);

    // Screenshot Mobile (390x844)
    $cmdMobile = "\"{$chromePath}\" --headless=new --disable-gpu --window-size=390,844 --virtual-time-budget=2000 --screenshot=\"{$mobilePng}\" \"file:///{$htmlFile}\"";
    shell_exec($cmdMobile);

    echo "Captured: {$desktopPng} & {$mobilePng}\n";
}

echo "All catalog flow captures completed.\n";
