<#
    Prüft den Plugin-Quellcode vor einem Release:
      1. php -l für jede PHP-Datei (Syntax)
      2. tests/run.php (eigene Tests ohne WordPress)
      3. PHPStan (statische Analyse, Level 4)
    Aufruf:  powershell -File tools/check-plugin.ps1 [-SkipPhpStan]
    PHPStan und die WordPress-Stubs werden beim ersten Lauf nach tools/.cache geladen.
    Entwickelt von Walter Färber · https://wdmin.com
#>
param(
    [switch]$SkipPhpStan
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

$root  = Resolve-Path (Join-Path $PSScriptRoot '..')
$cache = Join-Path $PSScriptRoot '.cache'
$php   = Get-Command php -ErrorAction SilentlyContinue

if (-not $php) {
    throw 'PHP wurde nicht gefunden. Bitte PHP 8.1+ installieren und in den PATH aufnehmen (oder Build mit -SkipChecks starten).'
}

Write-Output '== 1/3 Syntaxprüfung'
$failed = @()
Get-ChildItem -LiteralPath $root -Recurse -File -Filter '*.php' | Where-Object {
    $_.FullName -notmatch '\\(Version|release|demo|\.git|tools\\\.cache)\\'
} | ForEach-Object {
    $output = & $php.Source -l $_.FullName 2>&1
    if ($LASTEXITCODE -ne 0) {
        $failed += "$($_.FullName): $output"
    }
}
if ($failed.Count -gt 0) {
    $failed | ForEach-Object { Write-Output $_ }
    throw "Syntaxfehler in $($failed.Count) Datei(en)."
}
Write-Output 'Syntax OK'

Write-Output '== 2/3 Tests'
& $php.Source (Join-Path $root 'tests/run.php')
if ($LASTEXITCODE -ne 0) {
    throw 'Tests fehlgeschlagen.'
}

if ($SkipPhpStan) {
    Write-Output '== 3/3 PHPStan übersprungen'
    return
}

Write-Output '== 3/3 PHPStan'
New-Item -ItemType Directory -Path $cache -Force | Out-Null
$phar  = Join-Path $cache 'phpstan.phar'
$stubs = Join-Path $cache 'wordpress-stubs.php'
if (-not (Test-Path -LiteralPath $phar)) {
    Invoke-WebRequest -Uri 'https://github.com/phpstan/phpstan/releases/latest/download/phpstan.phar' -OutFile $phar
}
if (-not (Test-Path -LiteralPath $stubs)) {
    Invoke-WebRequest -Uri 'https://raw.githubusercontent.com/php-stubs/wordpress-stubs/master/wordpress-stubs.php' -OutFile $stubs
}

Push-Location $root
try {
    & $php.Source -d memory_limit=2G $phar analyse -c (Join-Path $root 'phpstan.neon.dist') --no-progress
    if ($LASTEXITCODE -ne 0) {
        throw 'PHPStan meldet Fehler.'
    }
} finally {
    Pop-Location
}

Write-Output 'Alle Prüfungen bestanden.'
