# Installs what the shop needs (PHP and Bun) if they are missing, then starts it.
# Double-click "Start Blush and Bloom.bat" instead of running this file directly.

$ErrorActionPreference = 'Stop'
$root = Split-Path $PSScriptRoot -Parent
Set-Location $root

function Say($text)  { Write-Host $text -ForegroundColor Magenta }
function Good($text) { Write-Host "  [ok]    $text" -ForegroundColor Green }
function Step($text) { Write-Host "  ...     $text" -ForegroundColor Yellow }

function Refresh-Path {
    $machine = [Environment]::GetEnvironmentVariable('Path', 'Machine')
    $user    = [Environment]::GetEnvironmentVariable('Path', 'User')
    $env:Path = "$machine;$user"
}

function Has($name) { return [bool](Get-Command $name -ErrorAction SilentlyContinue) }

# Programs installed by winget don't always show up in the current window straight away, so look for them.
function Find-AndAddToPath($exeName, $folders) {
    foreach ($pattern in $folders) {
        $hit = Get-ChildItem -Path $pattern -Filter $exeName -Recurse -ErrorAction SilentlyContinue | Select-Object -First 1
        if ($hit) { $env:Path = "$($hit.DirectoryName);$env:Path"; return $true }
    }
    return $false
}

function Install-WithWinget($ids) {
    if (-not (Has 'winget')) {
        throw "This computer doesn't have 'winget' (the Windows app installer). Open the Microsoft Store, search for 'App Installer', update it, then double-click Start Blush and Bloom again."
    }
    foreach ($id in $ids) {
        Step "Installing $id (this can take a few minutes)"
        winget install --id $id -e --silent --accept-package-agreements --accept-source-agreements | Out-Null
        # -1978335189 means "already installed"
        if ($LASTEXITCODE -eq 0 -or $LASTEXITCODE -eq -1978335189) { return $true }
    }
    return $false
}

try {
    Write-Host ""
    Say "Blush and Bloom: getting ready"
    Write-Host ""
    Refresh-Path

    # --- PHP ---
    if (-not (Has 'php')) {
        Find-AndAddToPath 'php.exe' @("$env:LOCALAPPDATA\Microsoft\WinGet\Packages\PHP.PHP*", "C:\php") | Out-Null
    }
    if (-not (Has 'php')) {
        Install-WithWinget @('PHP.PHP.NTS.8.5', 'PHP.PHP.NTS.8.4', 'PHP.PHP.NTS.8.3') | Out-Null
        Refresh-Path
        if (-not (Has 'php')) {
            Find-AndAddToPath 'php.exe' @("$env:LOCALAPPDATA\Microsoft\WinGet\Packages\PHP.PHP*") | Out-Null
        }
    }
    if (-not (Has 'php')) { throw "PHP could not be installed automatically. Please send a photo of this window to whoever gave you the shop." }
    Good "PHP is installed"

    # --- Bun ---
    if (-not (Has 'bun')) {
        Find-AndAddToPath 'bun.exe' @("$env:USERPROFILE\.bun\bin", "$env:LOCALAPPDATA\Microsoft\WinGet\Packages\Oven-sh.Bun*") | Out-Null
    }
    if (-not (Has 'bun')) {
        Install-WithWinget @('Oven-sh.Bun') | Out-Null
        Refresh-Path
        if (-not (Has 'bun')) {
            Find-AndAddToPath 'bun.exe' @("$env:USERPROFILE\.bun\bin", "$env:LOCALAPPDATA\Microsoft\WinGet\Packages\Oven-sh.Bun*") | Out-Null
        }
        if (-not (Has 'bun')) {
            Step "Trying Bun's own installer"
            powershell -NoProfile -ExecutionPolicy Bypass -Command "irm bun.sh/install.ps1 | iex" | Out-Null
            Refresh-Path
            Find-AndAddToPath 'bun.exe' @("$env:USERPROFILE\.bun\bin") | Out-Null
        }
    }
    if (-not (Has 'bun')) { throw "Bun could not be installed automatically. Please send a photo of this window to whoever gave you the shop." }
    Good "Bun is installed"

    # --- Hand over to the fixer, which checks the rest and starts the shop ---
    Write-Host ""
    & bun run start
    if ($LASTEXITCODE -ne 0) { throw "The shop stopped because of the problem shown above." }
}
catch {
    Write-Host ""
    Write-Host "----------------------------------------------" -ForegroundColor Red
    Write-Host "Something needs attention:" -ForegroundColor Red
    Write-Host ""
    Write-Host $_.Exception.Message -ForegroundColor Red
    Write-Host "----------------------------------------------" -ForegroundColor Red
    Write-Host ""
    Read-Host "Press Enter to close this window"
    exit 1
}
