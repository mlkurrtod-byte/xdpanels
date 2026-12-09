# Jalankan panel di lokal (Windows): MariaDB + server PHP di http://127.0.0.1:8000
# Pakai: powershell -ExecutionPolicy Bypass -File .\start-local.ps1
$root = $PSScriptRoot

if (-not (Get-Process mysqld -ErrorAction SilentlyContinue)) {
    Write-Host "Menyalakan MariaDB..."
    Start-Process mysqld -ArgumentList '--console' -WindowStyle Minimized
    Start-Sleep 3
}

$router = Join-Path $root 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'
Write-Host "Panel jalan di http://127.0.0.1:8000  (Ctrl+C untuk stop)"
Set-Location (Join-Path $root 'public')
php -S 127.0.0.1:8000 $router
