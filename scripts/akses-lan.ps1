# Menyalakan atau mematikan akses TELAGA dari jaringan lokal (HP, laptop lain) di Apache Laragon.
#
# Pemakaian (PowerShell, tidak perlu Administrator):
#   .\scripts\akses-lan.ps1 status
#   .\scripts\akses-lan.ps1 aktif
#   .\scripts\akses-lan.ps1 mati
#
# Cara kerja: berkas telaga-lan.conf di sites-enabled Apache Laragon diganti namanya menjadi
# telaga-lan.conf.mati (diabaikan Apache) atau dikembalikan. Setelah itu Apache harus di-Stop
# lalu Start dari Laragon (Reload tidak cukup). telaga.test di komputer ini tidak terpengaruh.
param(
    [Parameter(Position = 0)]
    [ValidateSet('status', 'aktif', 'mati')]
    [string]$Aksi = 'status',

    # Folder Laragon, ubah bila Laragon tidak di C:\laragon.
    [string]$Laragon = 'C:\laragon'
)

$ErrorActionPreference = 'Stop'
$folder = Join-Path $Laragon 'etc\apache2\sites-enabled'
$hidup = Join-Path $folder 'telaga-lan.conf'
$mati = Join-Path $folder 'telaga-lan.conf.mati'

if (-not (Test-Path $folder)) {
    Write-Host "Folder tidak ditemukan: $folder" -ForegroundColor Red
    exit 1
}

# Isi berkas bila belum pernah dibuat: satu virtual host yang menerima alamat apa pun.
$isiBawaan = @'
# Akses TELAGA dari jaringan lokal (HP, laptop lain) lewat alamat IP komputer ini, berapa pun IP-nya.
# Dibuat manual atau lewat scripts\akses-lan.ps1, tidak ditimpa Laragon. "ServerAlias *" menangkap
# nama host yang tidak cocok dengan situs lain, termasuk localhost.
<VirtualHost *:80>
    DocumentRoot "C:/laragon/www/telaga/public"
    ServerName telaga-lan.test
    ServerAlias *
    <Directory "C:/laragon/www/telaga/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
'@

# Menampilkan keadaan berkas, yaitu apa yang akan dibaca Apache saat dijalankan ulang.
function Tampilkan-Status {
    if (Test-Path $hidup) {
        Write-Host 'Akses jaringan lokal: AKTIF di berkas (berlaku setelah Apache di-Stop lalu Start).' -ForegroundColor Green
    } else {
        Write-Host 'Akses jaringan lokal: MATI di berkas (berlaku setelah Apache di-Stop lalu Start).' -ForegroundColor Yellow
    }
    $ip = Get-NetIPAddress -AddressFamily IPv4 -ErrorAction SilentlyContinue |
        Where-Object { $_.IPAddress -notmatch '^(127\.|169\.254\.)' -and $_.PrefixOrigin -ne 'WellKnown' } |
        Select-Object -ExpandProperty IPAddress
    if ($ip) { Write-Host ('Alamat dari HP: ' + (($ip | ForEach-Object { "http://$_/" }) -join '  ')) }
}

switch ($Aksi) {
    'aktif' {
        if (Test-Path $mati) {
            Rename-Item -LiteralPath $mati -NewName 'telaga-lan.conf'
        } elseif (-not (Test-Path $hidup)) {
            Set-Content -LiteralPath $hidup -Value $isiBawaan -Encoding ascii
        }
        Write-Host 'Berkas konfigurasi sudah diaktifkan.'
    }
    'mati' {
        if (Test-Path $hidup) {
            if (Test-Path $mati) { Remove-Item -LiteralPath $mati -Force }
            Rename-Item -LiteralPath $hidup -NewName 'telaga-lan.conf.mati'
        }
        Write-Host 'Berkas konfigurasi sudah dimatikan.'
    }
}

Tampilkan-Status

if ($Aksi -ne 'status') {
    Write-Host 'Langkah berikutnya: di Laragon, Stop lalu Start Apache.' -ForegroundColor Cyan
}
