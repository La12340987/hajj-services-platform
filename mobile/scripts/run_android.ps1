# ==============================================================================
# Hajjk Platform - Android Local Development Runner
# ==============================================================================
# Automatically rediscovers PC LAN IP, validates backend /health,
# generates fresh env/dev.local.json, detects Android device, and launches Flutter.
#
# Usage:
#   .\scripts\run_android.ps1                         # Auto-detects single Android device
#   .\scripts\run_android.ps1 -DeviceId <device-id>   # Explicit target device
# ==============================================================================

[CmdletBinding()]
param(
    [string]$DeviceId,
    [switch]$SkipHealthCheck,
    [string]$CustomIp,
    [string[]]$FlutterArgs
)

$ErrorActionPreference = 'Stop'

$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$mobileDir = Split-Path -Parent $scriptDir
$setupScript = Join-Path $scriptDir "setup_local_env.ps1"
$envFile = Join-Path $mobileDir "env\dev.local.json"

Set-Location $mobileDir

Write-Host "========================================================" -ForegroundColor DarkCyan
Write-Host " Hajjk Mobile - Automatic Local Environment Runner      " -ForegroundColor Cyan
Write-Host "========================================================" -ForegroundColor DarkCyan

# Step 1: Execute setup_local_env.ps1 to rediscover current PC LAN IP and write dev.local.json
$setupParams = @{}
if ($SkipHealthCheck) { $setupParams['SkipHealthCheck'] = $true }
if ($CustomIp) { $setupParams['CustomIp'] = $CustomIp }

$detectedApiUrl = & powershell -ExecutionPolicy Bypass -File $setupScript @setupParams
if ($LASTEXITCODE -ne 0) {
    Write-Host "[ERROR] Environment setup failed. Aborting Flutter run." -ForegroundColor Red
    exit $LASTEXITCODE
}

Write-Host ""
Write-Host "Detecting connected Flutter devices..." -ForegroundColor Cyan

# Step 2: Query connected devices via Flutter CLI
$devicesOutput = & flutter devices --machine 2>$null
if (-not $devicesOutput) {
    Write-Host "[ERROR] Flutter CLI failed to query devices." -ForegroundColor Red
    exit 1
}

try {
    $devices = $devicesOutput | ConvertFrom-Json
} catch {
    Write-Host "[ERROR] Could not parse flutter devices output." -ForegroundColor Red
    exit 1
}

$androidDevices = @($devices | Where-Object { $_.targetPlatform -like 'android*' })

$targetDevice = $null

if ($DeviceId) {
    $targetDevice = $DeviceId
    Write-Host "Using explicitly requested device: $targetDevice" -ForegroundColor Green
} elseif ($androidDevices.Count -eq 1) {
    $targetDevice = $androidDevices[0].id
    $deviceName = $androidDevices[0].name
    Write-Host "Auto-detected Android device: $deviceName ($targetDevice)" -ForegroundColor Green
} elseif ($androidDevices.Count -gt 1) {
    Write-Host "Multiple Android devices detected:" -ForegroundColor Yellow
    for ($i = 0; $i -lt $androidDevices.Count; $i++) {
        Write-Host "  [$($i+1)] $($androidDevices[$i].name) - ID: $($androidDevices[$i].id)" -ForegroundColor Yellow
    }
    Write-Host ""
    Write-Host "Please specify -DeviceId <id> to target a specific device, e.g.:" -ForegroundColor Cyan
    Write-Host "  .\scripts\run_android.ps1 -DeviceId $($androidDevices[0].id)" -ForegroundColor White
    exit 1
} else {
    Write-Host ""
    Write-Host "[WARNING] No physical Android phone or emulator currently detected." -ForegroundColor Yellow
    Write-Host "To run on Android:" -ForegroundColor Yellow
    Write-Host "  1. Connect your Android device via USB." -ForegroundColor Yellow
    Write-Host "  2. Enable USB Debugging in Developer Options." -ForegroundColor Yellow
    Write-Host "  3. Accept the USB debugging RSA prompt on your phone screen." -ForegroundColor Yellow
    Write-Host ""
    Write-Host "Available local development targets:" -ForegroundColor DarkCyan
    foreach ($d in $devices) {
        Write-Host "  - $($d.name) [ID: $($d.id), Platform: $($d.targetPlatform)]" -ForegroundColor Gray
    }
    Write-Host ""
    Write-Host "When your device is connected, run:" -ForegroundColor Cyan
    Write-Host "  .\scripts\run_android.ps1" -ForegroundColor White
    exit 0
}

# Step 3: Launch Flutter with local environment injection
Write-Host ""
Write-Host "Launching Flutter with compile-time configuration: env/dev.local.json" -ForegroundColor Cyan
Write-Host "Target Device: $targetDevice" -ForegroundColor Green
Write-Host ""

$flutterCmd = @(
    "run",
    "-d", $targetDevice,
    "--dart-define-from-file=env/dev.local.json"
)

if ($FlutterArgs) {
    $flutterCmd += $FlutterArgs
}

& flutter @flutterCmd

