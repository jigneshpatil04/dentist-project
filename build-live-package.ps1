# Builds a clean, production-ready ZIP package in dist/dentist-live-site.zip
# Excludes local Node/Puppeteer WhatsApp bridge files and temporary session/lock files.
$ErrorActionPreference = 'Stop'

$root = Split-Path -Parent $MyInvocation.MyCommand.Path
$distDir = Join-Path $root 'dist'
$stageDir = Join-Path $distDir 'dentist-live-site'
$zipPath = Join-Path $distDir 'dentist-live-site.zip'

if (Test-Path $stageDir) { Remove-Item -Recurse -Force $stageDir }
if (Test-Path $zipPath) { Remove-Item -Force $zipPath }
New-Item -ItemType Directory -Path $stageDir -Force | Out-Null

$rootFiles = @(
    '.htaccess',
    'about.php',
    'admin.php',
    'book.php',
    'composer.json',
    'contact.php',
    'database.sql',
    'DEPLOY.md',
    'doctors.php',
    'index.php',
    'prescription.php',
    'README.md',
    'services.php',
    'whatsapp-webhook.php'
)

foreach ($f in $rootFiles) {
    $src = Join-Path $root $f
    if (Test-Path $src) {
        Copy-Item -Path $src -Destination (Join-Path $stageDir $f) -Force
    }
}

foreach ($dir in @('assets', 'config', 'includes')) {
    Copy-Item -Path (Join-Path $root $dir) -Destination (Join-Path $stageDir $dir) -Recurse -Force
}

# Copy data folder excluding volatile session files and local bridge lock
$dataDest = Join-Path $stageDir 'data'
New-Item -ItemType Directory -Path $dataDest -Force | Out-Null
New-Item -ItemType Directory -Path (Join-Path $dataDest 'sessions') -Force | Out-Null
New-Item -ItemType Directory -Path (Join-Path $dataDest 'prescriptions') -Force | Out-Null

Get-ChildItem -Path (Join-Path $root 'data') -File | Where-Object {
    $_.Name -notin @('whatsapp-bridge-start.lock', 'feedback-pending.json')
} | ForEach-Object {
    Copy-Item -Path $_.FullName -Destination (Join-Path $dataDest $_.Name) -Force
}

$rxSrc = Join-Path $root 'data\prescriptions'
if (Test-Path $rxSrc) {
    Get-ChildItem -Path $rxSrc -File | ForEach-Object {
        Copy-Item -Path $_.FullName -Destination (Join-Path $dataDest "prescriptions\$($_.Name)") -Force
    }
}

# Pre-set packaged whatsapp-settings.json to meta_cloud without exposing local tokens
$waSettingsFile = Join-Path $dataDest 'whatsapp-settings.json'
$liveWaSettings = [ordered]@{
    mode = 'meta_cloud'
    country_code = '91'
    bridge_url = 'http://127.0.0.1:3001'
    ultramsg_instance = ''
    ultramsg_token = ''
    meta_phone_number_id = ''
    meta_access_token = ''
    meta_verify_token = 'lumina_wa_verify_2026'
    twilio_sid = ''
    twilio_token = ''
    twilio_from = ''
} | ConvertTo-Json -Depth 3
[System.IO.File]::WriteAllText($waSettingsFile, $liveWaSettings, [System.Text.UTF8Encoding]::new($false))

Add-Type -AssemblyName System.IO.Compression.FileSystem
[System.IO.Compression.ZipFile]::CreateFromDirectory($stageDir, $zipPath, [System.IO.Compression.CompressionLevel]::Optimal, $false)
$sizeMb = [Math]::Round((Get-Item $zipPath).Length / 1MB, 2)
Write-Host "Built $zipPath ($sizeMb MB)"
