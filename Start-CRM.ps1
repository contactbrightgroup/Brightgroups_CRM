param(
    [int]$Port = 8188,
    [switch]$LocalOnly
)
$ErrorActionPreference = 'Stop'
$php = Get-Command php -ErrorAction SilentlyContinue
$phpPath = if ($php) { $php.Source } else { 'C:\xampp\php\php.exe' }
if (!(Test-Path -LiteralPath $phpPath)) { throw 'Install PHP with PDO SQLite and mbstring, or provide php.exe on PATH.' }
& $phpPath -r 'exit(extension_loaded("pdo_sqlite") && extension_loaded("mbstring") ? 0 : 1);'
if ($LASTEXITCODE -ne 0) { throw 'Enable PDO SQLite and mbstring in php.ini.' }
$bindAddress = if ($LocalOnly) { '127.0.0.1' } else { '0.0.0.0' }
Write-Host "On this computer, open http://127.0.0.1:$Port/"
if (!$LocalOnly) {
    Write-Host 'On the second PC, use the host Wi-Fi IPv4 address shown by ipconfig.'
    Write-Host "The URL format is http://HOST-IP:$Port/"
}
& $phpPath -d display_errors=0 -S "$($bindAddress):$Port" -t (Join-Path $PSScriptRoot 'public')
