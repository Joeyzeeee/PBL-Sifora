<?php

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$user = User::role('bau')->firstOrFail();
Auth::login($user);
view()->share('errors', new \Illuminate\Support\ViewErrorBag());

$htmlDir = base_path('output/html');
$screenDir = base_path('output/screenshots');
if (! is_dir($htmlDir)) mkdir($htmlDir, 0777, true);
if (! is_dir($screenDir)) mkdir($screenDir, 0777, true);

$prefix = $argv[1] ?? 'before';

$routes = [
    'dashboard' => fn ($req) => app(\App\Http\Controllers\DashboardController::class)->bau($req)->render(),
    'calendar' => fn ($req) => app(\App\Http\Controllers\Admin\MaintenanceController::class)->calendar($req)->render(),
    'facility_edit' => fn ($req) => app(\App\Http\Controllers\Admin\FacilityCatalogController::class)->index($req)->render(),
    'invoices' => fn ($req) => app(\App\Http\Controllers\Admin\BookingQueueController::class)->index($req)->render(),
];

$chromePath = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';

foreach ($routes as $name => $renderer) {
    if ($name === 'facility_edit') {
        $req = Request::create('/admin/fasilitas?edit=GRH-01', 'GET', ['edit' => 'GRH-01']);
    } elseif ($name === 'invoices') {
        $req = Request::create('/admin/pengajuan?invoice=1', 'GET', ['invoice' => '1']);
    } else {
        $req = Request::create('/admin/'.$name, 'GET');
    }
    $req->setUserResolver(fn () => $user);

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
