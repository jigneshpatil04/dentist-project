@echo off
cd /d "%~dp0"
if not exist "node_modules" (
  echo Installing WhatsApp background service dependencies...
  set PUPPETEER_SKIP_DOWNLOAD=true
  call npm install
)

echo Checking local WhatsApp bridge on http://127.0.0.1:3001 ...
powershell -NoProfile -Command "try { Invoke-WebRequest -Uri 'http://127.0.0.1:3001/status' -TimeoutSec 2 -UseBasicParsing | Out-Null; exit 0 } catch { exit 1 }"
if %errorlevel% neq 0 (
  echo Starting Lumina WhatsApp Background Service in a minimized window...
  start "Lumina WhatsApp Bridge" /MIN cmd /k "cd /d ""%~dp0"" && node server.js"
  timeout /t 3 /nobreak >nul
)

where cloudflared >nul 2>nul
if %errorlevel% neq 0 (
  echo Installing Cloudflare Tunnel CLI ^(cloudflared^)...
  winget install --id Cloudflare.cloudflared -e --accept-source-agreements --accept-package-agreements
  set "PATH=%PATH%;%ProgramFiles(x86)%\cloudflared;%ProgramFiles%\cloudflared;%LOCALAPPDATA%\Microsoft\WinGet\Links"
)

echo.
echo ============================================================================
echo Copy the https://....trycloudflare.com URL below and paste it into:
echo   Render Admin Panel -^> WhatsApp Scanner -^> PC WhatsApp Bridge / Tunnel URL
echo Keep this window open while your clinic is using the live Render website.
echo ============================================================================
echo.
cloudflared tunnel --url http://127.0.0.1:3001
pause
