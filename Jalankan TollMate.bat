@echo off
setlocal
set "APP_URL=http://127.0.0.1:8010"
set "PHP_EXE=C:\xampp\php\php.exe"
cd /d "%~dp0"

if not exist "%PHP_EXE%" (
    echo PHP XAMPP tidak ditemukan di %PHP_EXE%.
    echo Periksa lokasi instalasi XAMPP.
    pause
    exit /b 1
)

powershell -NoProfile -Command "$deadline = (Get-Date).AddSeconds(20); do { try { $response = Invoke-WebRequest -Uri '%APP_URL%' -UseBasicParsing -TimeoutSec 2; if ($response.StatusCode -eq 200 -and $response.Content -match 'TollMate') { exit 0 } } catch { }; Start-Sleep -Milliseconds 500 } while ((Get-Date) -lt $deadline); exit 1"
if "%errorlevel%"=="0" (
    start "" "%APP_URL%"
    exit /b 0
)

echo Menyalakan server TollMate. Pastikan MySQL di XAMPP sudah Running.
start "TollMate Laravel Server" "%PHP_EXE%" artisan serve --host=127.0.0.1 --port=8010

powershell -NoProfile -Command "$deadline = (Get-Date).AddSeconds(20); do { try { $response = Invoke-WebRequest -Uri '%APP_URL%' -UseBasicParsing -TimeoutSec 2; if ($response.StatusCode -eq 200 -and $response.Content -match 'TollMate') { exit 0 } } catch { }; Start-Sleep -Milliseconds 500 } while ((Get-Date) -lt $deadline); exit 1"
if "%errorlevel%"=="0" (
    start "" "%APP_URL%"
) else (
    echo TollMate belum merespons. Lihat pesan pada jendela server.
    pause
    exit /b 1
)
