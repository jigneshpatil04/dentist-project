@echo off
cd /d "%~dp0"
if not exist "node_modules" (
  echo Installing WhatsApp background service dependencies...
  set PUPPETEER_SKIP_DOWNLOAD=true
  call npm install
)
echo Starting Lumina WhatsApp Background Service on http://127.0.0.1:3001 ...
node server.js
pause
