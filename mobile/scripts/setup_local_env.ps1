# ==============================================================================
# Hajjk Platform - Automatic Local Environment Configuration
# ==============================================================================
# Automatically detects the Windows PC's active LAN IPv4 address,
# validates the backend /health endpoint, and writes env/dev.local.json.
# No hardcoded developer IP addresses. No administrator privileges required.
# ==============================================================================

[CmdletBinding()]
param(
    [switch]$SkipHealthCheck,
    [string]$CustomIp
)

$ErrorActionPreference = 'Stop'

function Get-ActiveLanIPv4 {
    param([string]$ExplicitIp)

    if ($ExplicitIp) {
        if ($ExplicitIp -match '^\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}$') {
            return $ExplicitIp
        }
        Write-Error "Invalid custom IPv4 format: $ExplicitIp"
        exit 1
    }

    # Virtual & container adapter keyword filter
    $virtualPatterns = @('VirtualBox', 'VMware', 'vEthernet', 'Docker', 'Loopback', 'Hyper-V', 'Teredo', 'Bluetooth', 'WSL')

    # 1. Primary Strategy: Default IPv4 route (adapter carrying active default gateway / internet route)
    $defaultRoutes = Get-NetRoute -DestinationPrefix '0.0.0.0/0' -AddressFamily IPv4 -ErrorAction SilentlyContinue |
        Sort-Object RouteMetric, ifMetric

    foreach ($route in $defaultRoutes) {
        $adapter = Get-NetAdapter -ifIndex $route.ifIndex -ErrorAction SilentlyContinue
        if (-not $adapter -or $adapter.Status -ne 'Up') { continue }

        $isVirtual = $false
        foreach ($pat in $virtualPatterns) {
            if ($adapter.Name -like "*$pat*" -or $adapter.InterfaceDescription -like "*$pat*") {
                $isVirtual = $true
                break
            }
        }
        if ($isVirtual) { continue }

        $ipAddresses = Get-NetIPAddress -InterfaceIndex $route.ifIndex -AddressFamily IPv4 -ErrorAction SilentlyContinue |
            Where-Object {
                $_.IPAddress -notmatch '^127\.' -and
                $_.IPAddress -notmatch '^169\.254\.' -and
                $_.IPAddress -notmatch '^192\.168\.56\.'
            }

        foreach ($ipObj in $ipAddresses) {
            $ip = $ipObj.IPAddress
            if ($ip -match '^\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}$') {
                return $ip
            }
        }
    }

    # 2. Secondary Strategy: Any physical Ethernet or Wi-Fi adapter that is Up
    $adapters = Get-NetAdapter -ErrorAction SilentlyContinue | Where-Object { $_.Status -eq 'Up' }
    foreach ($adapter in $adapters) {
        $isVirtual = $false
        foreach ($pat in $virtualPatterns) {
            if ($adapter.Name -like "*$pat*" -or $adapter.InterfaceDescription -like "*$pat*") {
                $isVirtual = $true
                break
            }
        }
        if ($isVirtual) { continue }

        $ipAddresses = Get-NetIPAddress -InterfaceIndex $adapter.ifIndex -AddressFamily IPv4 -ErrorAction SilentlyContinue |
            Where-Object {
                $_.IPAddress -notmatch '^127\.' -and
                $_.IPAddress -notmatch '^169\.254\.' -and
                $_.IPAddress -notmatch '^192\.168\.56\.'
            }

        foreach ($ipObj in $ipAddresses) {
            $ip = $ipObj.IPAddress
            if ($ip -match '^\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}$') {
                return $ip
            }
        }
    }

    Write-Error "No active LAN IPv4 network adapter found. Please connect your PC to Wi-Fi or Ethernet."
    exit 1
}

# Resolve directory locations
$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$mobileDir = Split-Path -Parent $scriptDir
$envDir = Join-Path $mobileDir "env"
$targetJson = Join-Path $envDir "dev.local.json"

if (-not (Test-Path $envDir)) {
    New-Item -ItemType Directory -Path $envDir -Force | Out-Null
}

$detectedIp = Get-ActiveLanIPv4 -ExplicitIp $CustomIp
$baseUrl = "http://$detectedIp/hajj-services-platform/api/v1"
$healthUrl = "$baseUrl/health"

# Health Check verification
if (-not $SkipHealthCheck) {
    Write-Host "Verifying Hajjk API health at $healthUrl ..." -ForegroundColor Cyan
    try {
        $response = Invoke-RestMethod -Uri $healthUrl -Method Get -TimeoutSec 5 -ErrorAction Stop
        $isHealthy = ($response.success -eq $true) -and (
            $response.data.status -eq 'healthy' -or
            $response.data.app_name -like "*حج*" -or
            $response.data.app_name -like "*Hajj*"
        )
        if (-not $isHealthy) {
            Write-Warning "Received response from $healthUrl but payload did not match Hajjk health signature."
        } else {
            Write-Host "Hajjk backend health verified: status healthy." -ForegroundColor Green
        }
    } catch {
        Write-Host ""
        Write-Host "[ERROR] Could not connect to Hajjk backend at: $healthUrl" -ForegroundColor Red
        Write-Host "Please check the following before running Flutter:" -ForegroundColor Yellow
        Write-Host "  1. Apache and MySQL must be running in XAMPP." -ForegroundColor Yellow
        Write-Host "  2. The project directory must be at c:\xampp\htdocs\hajj-services-platform." -ForegroundColor Yellow
        Write-Host "  3. Windows Defender Firewall must allow incoming HTTP connections on port 80." -ForegroundColor Yellow
        Write-Host "  4. Your PC and Android phone must be connected to the exact same Wi-Fi/LAN." -ForegroundColor Yellow
        exit 1
    }
}

# Write valid JSON configuration
$configObj = [ordered]@{
    "HAJJK_API_BASE_URL" = $baseUrl
}
$jsonContent = $configObj | ConvertTo-Json -Compress:$false
Set-Content -Path $targetJson -Value $jsonContent -Encoding UTF8 -Force

Write-Host "Hajjk local API: $baseUrl" -ForegroundColor Green
Write-Host "Environment written to: $targetJson" -ForegroundColor DarkGray

return $baseUrl

