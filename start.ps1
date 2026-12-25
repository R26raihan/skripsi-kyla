# Papiama Instagram Analytics - Auto Launcher (Windows native)
# Jalankan: powershell -ExecutionPolicy Bypass -File .\start.ps1   (atau klik dua kali start.bat)
#
# Opsi lewat environment variable:
#   $env:LARAVEL_PORT  (default 8000)
#   $env:PMA_PORT      (default 8080)
#   $env:PMA_DIR       (lokasi folder phpMyAdmin, default C:\xampp\phpMyAdmin atau C:\laragon\etc\apps\phpMyAdmin)
#   $env:MYSQL_SERVICE (nama service MySQL kalau bukan MySQL*/MariaDB*)

$ErrorActionPreference = 'Stop'

$RootDir     = Split-Path -Parent $MyInvocation.MyCommand.Path
$AppDir      = Join-Path $RootDir 'papiama'
$LaravelPort = if ($env:LARAVEL_PORT) { [int]$env:LARAVEL_PORT } else { 8000 }
$PmaPort     = if ($env:PMA_PORT)     { [int]$env:PMA_PORT }     else { 8080 }
$TmpDir      = Join-Path $env:TEMP 'papiama'
New-Item -ItemType Directory -Force -Path $TmpDir | Out-Null

$Procs = New-Object System.Collections.ArrayList

function Test-PortOpen([int]$Port) {
    $c = New-Object System.Net.Sockets.TcpClient
    try {
        $iar = $c.BeginConnect('127.0.0.1', $Port, $null, $null)
        $ok = $iar.AsyncWaitHandle.WaitOne(300)
        if ($ok -and $c.Connected) { return $true }
        return $false
    } catch { return $false } finally { $c.Close() }
}

function Wait-Port([int]$Port, [int]$Seconds) {
    for ($i = 0; $i -lt $Seconds * 2; $i++) {
        if (Test-PortOpen $Port) { return $true }
        Start-Sleep -Milliseconds 500
    }
    return $false
}

function Stop-All {
    Write-Host ''
    Write-Host '[STOP] Menghentikan layanan yang dijalankan oleh start.ps1...'
    foreach ($p in $Procs) {
        try {
            if ($p -and -not $p.HasExited) { & taskkill /PID $p.Id /T /F | Out-Null }
        } catch { }
    }
    if ($script:MysqlProc -and -not $script:MysqlProc.HasExited) {
        try { & (Join-Path $script:MysqlBin 'mysqladmin.exe') -uroot shutdown 2>$null } catch { }
        Write-Host '[OK] Selesai. (mysqld milik skrip ikut dimatikan)'
    } else {
        Write-Host '[OK] Selesai. (MySQL service tidak dimatikan)'
    }
}

function Require-Command([string]$Name, [string]$Hint) {
    if (-not (Get-Command $Name -ErrorAction SilentlyContinue)) {
        throw "'$Name' tidak ditemukan di PATH. $Hint"
    }
}

$MysqlProc = $null
$MysqlBin  = $null

function Initialize-Laragon {
    $lg = if ($env:LARAGON_DIR) { $env:LARAGON_DIR } else { 'C:\laragon' }
    if (-not (Test-Path $lg)) { return }
    $dirs = @()
    foreach ($n in 'php', 'mysql', 'nodejs', 'composer') {
        $d = Get-ChildItem (Join-Path $lg "bin\$n") -Directory -ErrorAction SilentlyContinue |
            Sort-Object Name -Descending | Select-Object -First 1
        if ($n -eq 'composer') { $dirs += (Join-Path $lg 'bin\composer') }
        elseif ($d) {
            if ($n -eq 'mysql') { $script:MysqlBin = Join-Path $d.FullName 'bin'; $dirs += $script:MysqlBin }
            elseif ($n -eq 'nodejs') { $dirs += $d.FullName }
            else { $dirs += $d.FullName }
        }
    }
    foreach ($d in $dirs) { if ((Test-Path $d) -and ($env:Path -notlike "*$d*")) { $env:Path = "$d;$env:Path" } }

    # Adminer bawaan Laragon sebagai pengganti phpMyAdmin
    if (-not $env:PMA_DIR -and (Test-Path (Join-Path $lg 'etc\apps\adminer\index.php'))) {
        $env:PMA_DIR = Join-Path $lg 'etc\apps\adminer'
    }
    $script:LaragonDir = $lg
}

# composer.lock butuh PHP >= 8.4.1; PHP dari winget (PHP.PHP.8.x) didahulukan dari PHP Laragon.
function Initialize-WingetPhp {
    $root = Join-Path $env:LOCALAPPDATA 'Microsoft\WinGet\Packages'
    $d = Get-ChildItem $root -Directory -Filter 'PHP.PHP.*' -ErrorAction SilentlyContinue |
        Where-Object { Test-Path (Join-Path $_.FullName 'php.exe') } |
        Sort-Object Name -Descending | Select-Object -First 1
    if ($d) { $env:Path = "$($d.FullName);$env:Path" }
}

# php.ini + ekstensi yang dibutuhkan Laravel (PHP hasil unduhan zip belum punya php.ini)
function Initialize-PhpIni {
    $php = Get-Command php -ErrorAction SilentlyContinue
    if (-not $php) { return }
    $phpDir = Split-Path $php.Source
    $ini = Join-Path $phpDir 'php.ini'
    if (-not (Test-Path $ini) -and (Test-Path (Join-Path $phpDir 'php.ini-development'))) {
        $c = Get-Content (Join-Path $phpDir 'php.ini-development') -Raw
        $c = $c -replace '(?m)^;\s*extension_dir\s*=\s*"ext"', 'extension_dir = "ext"'
        foreach ($x in 'curl','fileinfo','gd','intl','mbstring','exif','openssl','pdo_mysql','pdo_sqlite','sqlite3','zip') {
            $c = $c -replace "(?m)^;\s*extension=$x\s*$", "extension=$x"
        }
        Set-Content -Path $ini -Value $c -Encoding ASCII
        Write-Host "    [OK] php.ini dibuat di $ini"
    }
}

function Start-LaragonMysql {
    if (-not $MysqlBin -or -not (Test-Path (Join-Path $MysqlBin 'mysqld.exe'))) { return }
    $base = Split-Path $MysqlBin
    $data = Join-Path $LaragonDir 'data\mysql-8'
    if (-not (Test-Path (Join-Path $data 'mysql'))) {
        Write-Host '    -> Inisialisasi data MySQL (sekali saja, root tanpa password)...'
        if (Test-Path $data) { Remove-Item -Recurse -Force $data }
        New-Item -ItemType Directory -Force -Path $data | Out-Null
        $init = Start-Process (Join-Path $MysqlBin 'mysqld.exe') `
            -ArgumentList '--initialize-insecure', "--basedir=`"$base`"", "--datadir=`"$data`"", '--console' `
            -WindowStyle Hidden -Wait -PassThru `
            -RedirectStandardOutput (Join-Path $TmpDir 'mysql-init.out.log') `
            -RedirectStandardError  (Join-Path $TmpDir 'mysql-init.err.log')
        if ($init.ExitCode -ne 0) { throw "Inisialisasi data MySQL gagal. Lihat $TmpDir\mysql-init.err.log" }
    }
    Write-Host '    -> Menyalakan mysqld milik Laragon...'
    $script:MysqlProc = Start-Process (Join-Path $MysqlBin 'mysqld.exe') `
        -ArgumentList "--basedir=$base", "--datadir=$data", '--port=3306', '--bind-address=127.0.0.1', '--console' `
        -WindowStyle Hidden -PassThru `
        -RedirectStandardOutput (Join-Path $TmpDir 'mysql.out.log') `
        -RedirectStandardError  (Join-Path $TmpDir 'mysql.err.log')
}

try {
    Write-Host '============================================================'
    Write-Host 'Papiama Instagram Analytics - Auto Launcher (Windows)'
    Write-Host '============================================================'

    Initialize-Laragon
    Initialize-WingetPhp
    Initialize-PhpIni
    $phpVer = (& php -r 'echo PHP_VERSION;')
    Write-Host "    PHP $phpVer ($((Get-Command php).Source))"

    Require-Command php    'Install PHP 8.2+ (XAMPP/Laragon/scoop) dan tambahkan ke PATH.'
    Require-Command composer 'Install dari https://getcomposer.org'
    Require-Command npm      'Install Node.js dari https://nodejs.org'

    # 1. MySQL
    Write-Host '1/5 Memeriksa MySQL...'
    if (-not (Test-PortOpen 3306)) {
        Write-Host '    -> MySQL belum aktif, mencoba menyalakan service Windows...'
        $svcName = $env:MYSQL_SERVICE
        $svc = $null
        if ($svcName) {
            $svc = Get-Service -Name $svcName -ErrorAction SilentlyContinue
        } else {
            $svc = Get-Service -ErrorAction SilentlyContinue |
                Where-Object { $_.Name -match '^(MySQL|MariaDB)' } | Select-Object -First 1
        }
        if ($svc) {
            try { Start-Service -Name $svc.Name } catch {
                Write-Host "    [!] Gagal start service '$($svc.Name)' (coba jalankan PowerShell sebagai Administrator)."
            }
        } else {
            Start-LaragonMysql
        }
        Wait-Port 3306 30 | Out-Null
    }
    if (-not (Test-PortOpen 3306)) {
        throw 'MySQL tidak aktif di port 3306. Nyalakan MySQL (XAMPP/Laragon/service) lalu jalankan ulang.'
    }

    $createDb = Join-Path $TmpDir 'create_db.php'
    @'
<?php
try {
    $p = new PDO('mysql:host=127.0.0.1;port=3306', 'root', '');
    $p->exec('CREATE DATABASE IF NOT EXISTS papiama CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    echo 'ok';
} catch (Throwable $e) { echo 'ERR: ' . $e->getMessage(); exit(1); }
'@ | Set-Content -Encoding ASCII $createDb
    $r = & php $createDb
    if ($LASTEXITCODE -ne 0) { throw "Gagal membuat database 'papiama': $r (cek user/password root & ekstensi pdo_mysql di php.ini)" }
    Write-Host "    [OK] MySQL aktif & database 'papiama' siap."

    # 2. Migrasi & data dummy
    Write-Host '2/5 Memeriksa migrasi & data dummy Laravel...'
    Set-Location $AppDir

    if (-not (Test-Path '.env')) {
        Copy-Item '.env.example' '.env'
        Write-Host '    -> .env dibuat dari .env.example'
    }
    if (-not (Test-Path 'vendor')) {
        & composer install --no-interaction
        if ($LASTEXITCODE -ne 0) { throw 'composer install gagal.' }
    }
    if (-not (Select-String -Path '.env' -Pattern '^APP_KEY=.+' -Quiet)) {
        & php artisan key:generate --force | Out-Null
    }

    & php artisan migrate --force | Out-Null
    if ($LASTEXITCODE -ne 0) { throw 'php artisan migrate gagal.' }

    $countFile = Join-Path $TmpDir 'user_count.php'
    @'
<?php
chdir(getenv('APP_DIR'));
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
echo \App\Models\User::count();
'@ | Set-Content -Encoding ASCII $countFile
    $env:APP_DIR = $AppDir
    $userCount = [int](& php $countFile)

    if ($userCount -eq 0) {
        Write-Host '    -> Database kosong, mengisi data dummy (@papiama)...'
        & php artisan db:seed --force | Out-Null
        if ($LASTEXITCODE -ne 0) { throw 'php artisan db:seed gagal.' }
        Write-Host '    [OK] Database ter-migrasi & data dummy berhasil diisi.'
    } else {
        Write-Host "    [OK] Database ter-migrasi & sudah berisi data ($userCount pengguna)."
    }

    # 3. Build aset
    Write-Host '3/5 Build aset frontend (Vite)...'
    Remove-Item -Force -ErrorAction SilentlyContinue 'public\hot'
    if (-not (Test-Path 'node_modules')) {
        & npm install --ignore-scripts | Out-Null
        if ($LASTEXITCODE -ne 0) { throw 'npm install gagal.' }
    }
    & npm run build | Out-Null
    if ($LASTEXITCODE -ne 0) { throw 'npm run build gagal.' }
    Write-Host '    [OK] Aset frontend siap.'

    # 4. Laravel + phpMyAdmin
    Write-Host '4/5 Menjalankan Laravel & phpMyAdmin...'
    if (Test-PortOpen $LaravelPort) {
        Write-Host "    [i] Laravel sudah berjalan di http://127.0.0.1:$LaravelPort"
    } else {
        $p = Start-Process php -ArgumentList 'artisan', 'serve', '--host=127.0.0.1', "--port=$LaravelPort" `
            -WorkingDirectory $AppDir -WindowStyle Hidden -PassThru `
            -RedirectStandardOutput (Join-Path $TmpDir 'laravel.out.log') `
            -RedirectStandardError  (Join-Path $TmpDir 'laravel.err.log')
        [void]$Procs.Add($p)
        if (-not (Wait-Port $LaravelPort 15)) { throw "Laravel gagal start. Lihat $TmpDir\laravel.err.log" }
        Write-Host "    [OK] Laravel aktif di http://127.0.0.1:$LaravelPort"
    }

    $PmaDir = $env:PMA_DIR
    if (-not $PmaDir) {
        foreach ($c in 'C:\xampp\phpMyAdmin', 'C:\laragon\etc\apps\phpMyAdmin', 'C:\tools\phpmyadmin') {
            if (Test-Path $c) { $PmaDir = $c; break }
        }
    }
    if ($PmaDir -and (Test-Path $PmaDir)) {
        if (Test-PortOpen $PmaPort) {
            Write-Host "    [i] phpMyAdmin sudah berjalan di http://127.0.0.1:$PmaPort"
        } else {
            $p = Start-Process php -ArgumentList '-d', 'error_reporting=E_ALL^E_DEPRECATED', '-S', "127.0.0.1:$PmaPort", '-t', "`"$PmaDir`"" `
                -WindowStyle Hidden -PassThru `
                -RedirectStandardOutput (Join-Path $TmpDir 'pma.out.log') `
                -RedirectStandardError  (Join-Path $TmpDir 'pma.err.log')
            [void]$Procs.Add($p)
            Start-Sleep -Milliseconds 500
            Write-Host "    [OK] phpMyAdmin aktif di http://127.0.0.1:$PmaPort"
        }
    } else {
        Write-Host '    [!] phpMyAdmin tidak ditemukan (lewati). Set $env:PMA_DIR jika ingin dipakai.'
    }

    # 5. Cloudflare Quick Tunnel
    Write-Host '5/5 Menjalankan Cloudflare Quick Tunnel...'
    foreach ($cf in "${env:ProgramFiles(x86)}\cloudflared", "$env:ProgramFiles\cloudflared") {
        if ((Test-Path "$cf\cloudflared.exe") -and ($env:Path -notlike "*$cf*")) { $env:Path = "$cf;$env:Path" }
    }
    if (-not (Get-Command cloudflared -ErrorAction SilentlyContinue)) {
        throw 'cloudflared tidak ditemukan. Install: winget install Cloudflare.cloudflared'
    }
    $tunnelLog = Join-Path $TmpDir 'tunnel.log'
    $tunnelOut = Join-Path $TmpDir 'tunnel.out.log'
    Remove-Item -Force -ErrorAction SilentlyContinue $tunnelLog, $tunnelOut
    $t = Start-Process cloudflared -ArgumentList 'tunnel', '--url', "http://127.0.0.1:$LaravelPort" `
        -WindowStyle Hidden -PassThru `
        -RedirectStandardOutput $tunnelOut -RedirectStandardError $tunnelLog
    [void]$Procs.Add($t)

    $publicUrl = ''
    for ($i = 0; $i -lt 30; $i++) {
        if ($t.HasExited) {
            Write-Host '[X] Cloudflare Tunnel berhenti tak terduga. Log:'
            Get-Content $tunnelLog
            throw 'Tunnel gagal.'
        }
        if (Test-Path $tunnelLog) {
            $m = Select-String -Path $tunnelLog -Pattern 'https://[a-zA-Z0-9-]+\.trycloudflare\.com' -ErrorAction SilentlyContinue |
                Select-Object -First 1
            if ($m) { $publicUrl = $m.Matches[0].Value; break }
        }
        Start-Sleep -Seconds 1
    }

    Write-Host ''
    Write-Host '============================================================'
    Write-Host 'SEMUA LAYANAN AKTIF!'
    Write-Host '============================================================'
    if ($publicUrl) {
        Write-Host "Web Publik (Share)  : $publicUrl"
        Write-Host "  Halaman Rekomendasi: $publicUrl/rekomendasi"
    } else {
        Write-Host "Web Publik          : (menunggu URL di $tunnelLog)"
    }
    Write-Host "Web Lokal           : http://127.0.0.1:$LaravelPort"
    Write-Host "phpMyAdmin (lokal)  : http://127.0.0.1:$PmaPort (user: root, pass: kosong)"
    Write-Host 'Login Demo          : admin@papiama.test / password'
    Write-Host '                      marketing@papiama.test / password'
    Write-Host '------------------------------------------------------------'
    Write-Host 'Tekan Ctrl+C untuk menghentikan semua layanan.'
    Write-Host '============================================================'

    $t.WaitForExit()
}
catch {
    Write-Host ''
    Write-Host "[X] $($_.Exception.Message)" -ForegroundColor Red
    $script:failed = $true
}
finally {
    Stop-All
    Set-Location $RootDir
}
if ($script:failed) { exit 1 }
