param()
$ErrorActionPreference = 'Stop'
Set-Location (Split-Path $PSScriptRoot -Parent)
if (Test-Path .env) {
    throw '.env already exists. Preserve it; use docker/environment.example to configure Docker manually.'
}
function New-RandomBase64 {
    param([int]$Length)
    $bytes = New-Object byte[] $Length
    $rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    try { $rng.GetBytes($bytes) } finally { $rng.Dispose() }
    [Convert]::ToBase64String($bytes)
}
$config = Get-Content docker/environment.example -Raw
$config = $config.Replace('APP_KEY=', ('APP_KEY=base64:' + (New-RandomBase64 32)))
$config = $config.Replace('DB_PASSWORD=', ('DB_PASSWORD=' + (New-RandomBase64 36)))
$config = $config.Replace('DB_ROOT_PASSWORD=', ('DB_ROOT_PASSWORD=' + (New-RandomBase64 36)))
[System.IO.File]::WriteAllText((Join-Path (Get-Location) '.env'), $config)
Write-Output 'Local .env created with unique credentials. Run docker compose up -d --build.'
