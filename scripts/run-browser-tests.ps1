$ErrorActionPreference = 'Stop'

$testRoot = Join-Path (Get-Location).Path 'storage/framework/testing/browser-e2e'
$database = Join-Path $testRoot 'testing.sqlite'
$storage = Join-Path $testRoot 'storage'
$baseUrl = 'http://127.0.0.1:8012'

New-Item -ItemType Directory -Force -Path $testRoot, $storage, (Join-Path $storage 'framework/views'), (Join-Path $storage 'framework/sessions') | Out-Null
New-Item -ItemType File -Force -Path $database | Out-Null

$env:APP_ENV = 'testing'
$env:APP_URL = $baseUrl
$env:APP_CONFIG_CACHE = 'storage/framework/testing/browser-e2e/config.php'
$env:APP_KEY = (php artisan key:generate --show).Trim()
$env:DB_CONNECTION = 'sqlite'
$env:DB_DATABASE = $database
$env:DB_URL = '(null)'
$env:LARAVEL_STORAGE_PATH = $storage
$env:SESSION_DRIVER = 'file'
$env:SESSION_COOKIE = 'sifora_browser_e2e_session'
$env:SESSION_DOMAIN = '(null)'
$env:SESSION_SECURE_COOKIE = 'false'
$env:CACHE_STORE = 'array'
$env:MAIL_MAILER = 'array'
$env:QUEUE_CONNECTION = 'sync'
$env:BROADCAST_CONNECTION = 'null'
$env:SIFORA_STAGING_DEMO_ENABLED = 'false'
$env:MIDTRANS_PRODUCTION = 'false'
$env:MIDTRANS_SERVER_KEY = '(null)'
$env:MIDTRANS_CLIENT_KEY = '(null)'
$env:MIDTRANS_SIGNATURE_SECRET_KEY = '(null)'
$env:E2E_BASE_URL = $baseUrl
$cachedDriver = Get-ChildItem (Join-Path $env:USERPROFILE '.cache/selenium/chromedriver/win64') -Recurse -Filter 'chromedriver.exe' -ErrorAction SilentlyContinue |
    Sort-Object LastWriteTime -Descending | Select-Object -First 1
if ($cachedDriver) { $env:CHROMEDRIVER_PATH = $cachedDriver.FullName }

php scripts/e2e/setup.php

$server = Start-Process -FilePath 'php' -ArgumentList @('artisan', 'serve', '--host=127.0.0.1', '--port=8012') -WorkingDirectory (Get-Location).Path -WindowStyle Hidden -PassThru
try {
    $ready = $false
    foreach ($attempt in 1..30) {
        try {
            $response = Invoke-WebRequest -Uri $baseUrl -UseBasicParsing -TimeoutSec 2
            if ($response.StatusCode -eq 200) { $ready = $true; break }
        } catch {}
        Start-Sleep -Milliseconds 500
    }
    if (-not $ready) { throw 'Server pengujian tidak siap pada port 8012.' }

    node scripts/e2e/playwright-sifora.mjs
    $playwrightExit = $LASTEXITCODE
    node scripts/e2e/selenium-sifora.mjs
    $seleniumExit = $LASTEXITCODE

    if ($playwrightExit -ne 0 -or $seleniumExit -ne 0) {
        throw "Pengujian browser gagal (Playwright=$playwrightExit, Selenium=$seleniumExit)."
    }
} finally {
    Stop-Process -Id $server.Id -Force -ErrorAction SilentlyContinue
}

