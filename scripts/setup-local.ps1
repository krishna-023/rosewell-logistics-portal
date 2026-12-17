$ErrorActionPreference = 'Stop'

Write-Host 'Rosewell Logistics Laravel setup' -ForegroundColor Cyan

if (-not (Get-Command php -ErrorAction SilentlyContinue)) { throw 'PHP 8.2+ is required.' }
$phpVersion = (php -r 'echo PHP_VERSION;').Trim()
if ([version]$phpVersion -lt [version]'8.2.0') { throw "PHP 8.2+ required. Found $phpVersion" }
if (-not (Get-Command composer -ErrorAction SilentlyContinue)) { throw 'Composer 2 is required.' }

if (-not (Test-Path '.env')) { Copy-Item '.env.example' '.env' }
if (-not (Test-Path 'database/database.sqlite')) { New-Item -ItemType File -Path 'database/database.sqlite' | Out-Null }

Write-Host 'Check .env now. Set a unique DISPATCH_ADMIN_EMAIL and strong DISPATCH_ADMIN_PASSWORD before seeding.' -ForegroundColor Yellow
Read-Host 'Press Enter after updating .env (Ctrl+C to stop)' | Out-Null

composer install
php artisan key:generate
php artisan migrate --seed
Write-Host 'Setup complete. Starting Laravel at http://127.0.0.1:8000' -ForegroundColor Green
php artisan serve
