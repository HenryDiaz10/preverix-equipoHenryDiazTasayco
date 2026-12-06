param([switch]$AbrirNavegador)
$ErrorActionPreference = 'Stop'
$repoPath = Split-Path -Parent $PSScriptRoot
$xamppPath = 'C:\xampp'
$phpPath = Join-Path $xamppPath 'php\php.exe'
if (-not (Test-Path -LiteralPath $phpPath)) { throw 'No se encontró PHP en C:\xampp. Ajusta $xamppPath a tu instalación.' }
if (-not (Test-Path -LiteralPath (Join-Path $repoPath 'app\config.local.php'))) { throw 'Primero configura app/config.local.php según README.md.' }
function Test-LocalPort([int]$Port) {
    $client = [System.Net.Sockets.TcpClient]::new()
    try { $pending = $client.ConnectAsync('127.0.0.1', $Port); return $pending.Wait(700) -and $client.Connected } catch { return $false } finally { $client.Dispose() }
}
if (-not (Test-LocalPort 3306)) {
    Start-Process -FilePath (Join-Path $xamppPath 'mysql\bin\mysqld.exe') -ArgumentList '--defaults-file=C:/xampp/mysql/bin/my.ini','--standalone','--bind-address=127.0.0.1' -WindowStyle Hidden
    Write-Host 'MySQL iniciándose. Espera a que esté listo antes de abrir la aplicación.'
}
if (-not (Test-LocalPort 8083)) {
    $publicPath = Join-Path $repoPath 'app\public'
    Start-Process -FilePath $phpPath -ArgumentList '-S','127.0.0.1:8083','-t',('"' + $publicPath + '"') -WorkingDirectory $repoPath -WindowStyle Hidden
}
if (-not (Test-LocalPort 8084)) {
    Start-Process -FilePath $phpPath -ArgumentList '-S','127.0.0.1:8084','-t','C:\xampp\phpMyAdmin' -WindowStyle Hidden
}
Write-Host 'Aplicación: http://127.0.0.1:8083/'
Write-Host 'phpMyAdmin: http://127.0.0.1:8084/'
Write-Host 'Servidores de desarrollo limitados a esta máquina. No requieren copiar el proyecto a htdocs.'
if ($AbrirNavegador) { Start-Process 'http://127.0.0.1:8083/' }
