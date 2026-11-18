<?php

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$user = User::role('student')->where('login_id', 'DEMO-STUDENT-001')->first()
    ?? User::role('student')->firstOrFail();
Auth::login($user);
view()->share('errors', new \Illuminate\Support\ViewErrorBag());

$htmlDir = base_path('output/html');
$screenDir = base_path('output/screenshots');
if (! is_dir($htmlDir)) mkdir($htmlDir, 0777, true);
if (! is_dir($screenDir)) mkdir($screenDir, 0777, true);

$prefix = $argv[1] ?? 'before';

$routes = [
    'student_dashboard' => function ($req) use ($user) {
        $controller = app(\App\Http\Controllers\DashboardController::class);
        return $controller->mahasiswa($req)->render();
    },
];

$chromePath = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';

foreach ($routes as $name => $renderer) {
    $req = Request::create('/mahasiswa/dashboard', 'GET');
    $req->setUserResolver(fn () => $user);
    $route = app('router')->getRoutes()->match($req);
    $route->bind($req);
    $req->setRouteResolver(fn () => $route);
    app()->instance('request', $req);

    $content = $renderer($req);

    $htmlFile = str_replace('\\', '/', "{$htmlDir}/{$prefix}_{$name}.html");
    file_put_contents($htmlFile, $content);
    echo "Saved HTML: {$htmlFile}\n";

    $desktopPng = str_replace('\\', '/', "{$screenDir}/{$prefix}_{$name}_desktop.png");
    $mobilePng = str_replace('\\', '/', "{$screenDir}/{$prefix}_{$name}_mobile.png");

    // Screenshot Desktop (1366x900)
    $cmdDesktop = "\"{$chromePath}\" --headless=new --disable-gpu --window-size=1366,900 --virtual-time-budget=2000 --screenshot=\"{$desktopPng}\" \"file:///{$htmlFile}\"";
    shell_exec($cmdDesktop);

    // Screenshot Mobile (390x844)
    $cmdMobile = "\"{$chromePath}\" --headless=new --disable-gpu --window-size=390,844 --virtual-time-budget=2000 --screenshot=\"{$mobilePng}\" \"file:///{$htmlFile}\"";
    shell_exec($cmdMobile);

    echo "Captured: {$desktopPng} & {$mobilePng}\n";
}

echo "All captures for {$prefix} finished.\n";
