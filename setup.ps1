# BMusic — one-time setup script (Windows PowerShell)
# Run from the bmusic project root: .\setup.ps1

$ErrorActionPreference = "Stop"
Write-Host "=== BMusic Setup ===" -ForegroundColor Cyan

if (-not (Get-Command composer -ErrorAction SilentlyContinue)) {
    Write-Error "Composer not found. Install from https://getcomposer.org"
}
if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
    Write-Error "PHP not found. Install PHP 8.2+"
}
if (-not (Get-Command npm -ErrorAction SilentlyContinue)) {
    Write-Error "Node/npm not found. Install from https://nodejs.org"
}

Write-Host "[1/8] Installing PHP dependencies..." -ForegroundColor Yellow
composer install --no-interaction

if (-not (Test-Path ".env")) {
    Write-Host "[2/8] Creating .env from .env.example..." -ForegroundColor Yellow
    Copy-Item ".env.example" ".env"
} else {
    Write-Host "[2/8] .env already exists, skipping." -ForegroundColor Gray
}

Write-Host "[3/8] Generating application key..." -ForegroundColor Yellow
php artisan key:generate --force

Write-Host "[4/8] Creating SQLite database..." -ForegroundColor Yellow
if (-not (Test-Path "database\database.sqlite")) {
    New-Item -ItemType File -Path "database\database.sqlite" -Force | Out-Null
}

Write-Host "[5/8] Running migrations..." -ForegroundColor Yellow
php artisan migrate --force

Write-Host "[6/8] Seeding demo user (demo@bmusic.local / password)..." -ForegroundColor Yellow
php artisan db:seed --force

Write-Host "[7/8] Installing npm packages..." -ForegroundColor Yellow
npm install

Write-Host "[8/8] Building frontend assets..." -ForegroundColor Yellow
npm run build

Write-Host ""
Write-Host "=== Setup complete! ===" -ForegroundColor Green
Write-Host "Start the server:  php artisan serve" -ForegroundColor White
Write-Host "Dev assets watch:  npm run dev" -ForegroundColor White
Write-Host "Login: demo@bmusic.local / password" -ForegroundColor White
Write-Host "Dashboard: http://127.0.0.1:8000/dashboard" -ForegroundColor White
