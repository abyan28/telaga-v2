@echo off
rem Mengatur akses TELAGA dari jaringan lokal (HP, laptop lain) di Apache Laragon.
rem Tidak perlu Administrator. Klik dua kali untuk melihat status, atau jalankan dari terminal:
rem
rem   (klik dua kali tanpa perintah menampilkan status dan menu pilihan)
rem   scripts\akses-lan.bat status   keadaan sekarang dan alamat untuk HP
rem   scripts\akses-lan.bat aktif    jaringan lokal boleh membuka TELAGA lewat alamat IP
rem   scripts\akses-lan.bat mati     alamat IP tidak membuka TELAGA lagi (port 80 masih terbuka)
rem   scripts\akses-lan.bat tutup    seperti mati, dan Apache hanya menerima sambungan dari komputer ini
rem
rem Cara kerja: berkas telaga-lan.conf di sites-enabled Apache Laragon diganti nama menjadi
rem telaga-lan.conf.mati (diabaikan Apache) atau dikembalikan, dan baris "Listen" di httpd.conf
rem diubah antara "Listen 80" dan "Listen 127.0.0.1:80". Salinan httpd.conf asli disimpan sekali
rem sebagai httpd.conf.sebelum-akses-lan. Setelah mengubah, Stop lalu Start Apache di Laragon
rem (Reload tidak cukup). telaga.test di komputer ini tetap jalan pada semua mode.
rem
rem Bila Laragon tidak di C:\laragon, beri lokasinya sebagai argumen kedua, misalnya: akses-lan.bat status D:\laragon

setlocal
set "LARAGON=C:\laragon"
if not "%~2"=="" set "LARAGON=%~2"
set "SITES=%LARAGON%\etc\apache2\sites-enabled"
set "HIDUP=%SITES%\telaga-lan.conf"
set "MATI=%SITES%\telaga-lan.conf.mati"

set "APACHE="
for /d %%D in ("%LARAGON%\bin\apache\httpd-*") do set "APACHE=%%D"
if not exist "%SITES%" goto :tak_ada
if not defined APACHE goto :tak_ada
set "KONF=%APACHE%\conf\httpd.conf"
set "HTTPD=%APACHE%\bin\httpd.exe"
if not exist "%KONF%" goto :tak_ada

if /i "%~1"=="aktif" goto :aktif
if /i "%~1"=="mati" goto :mati
if /i "%~1"=="tutup" goto :tutup
if /i "%~1"=="status" goto :status
if "%~1"=="" goto :menu
echo Perintah tidak dikenal: %~1
echo Pakai: status, aktif, mati, atau tutup.
exit /b 1

:aktif
call :vhost_nyala
call :listen_semua
goto :periksa

:mati
call :vhost_padam
call :listen_semua
goto :periksa

:tutup
call :vhost_padam
call :listen_lokal
goto :periksa

rem Dipakai saat berkas diklik dua kali (tanpa perintah): tampilkan status, lalu tanya tindakan.
:menu
set "MENU=1"
call :status
echo.
echo Pilih tindakan:
echo   A = aktif    M = mati    T = tutup    K = keluar
choice /c AMTK /n /m "Pilihan: "
if errorlevel 4 exit /b 0
if errorlevel 3 goto :tutup
if errorlevel 2 goto :mati
goto :aktif

rem Menyalakan berkas virtual host: kembalikan namanya, atau buat baru bila belum ada.
:vhost_nyala
if exist "%MATI%" ren "%MATI%" telaga-lan.conf
if exist "%HIDUP%" exit /b 0
>>"%HIDUP%" echo # Akses TELAGA dari jaringan lokal lewat alamat IP komputer ini, berapa pun IP-nya.
>>"%HIDUP%" echo # Dibuat oleh scripts\akses-lan.bat. "ServerAlias *" menangkap nama host yang tidak cocok dengan situs lain.
>>"%HIDUP%" echo ^<VirtualHost *:80^>
>>"%HIDUP%" echo     DocumentRoot "C:/laragon/www/telaga/public"
>>"%HIDUP%" echo     ServerName telaga-lan.test
>>"%HIDUP%" echo     ServerAlias *
>>"%HIDUP%" echo     # Di balik tunnel (Cloudflare) halaman dibuka lewat https; PHP perlu tahu agar tautan aset ikut https.
>>"%HIDUP%" echo     SetEnvIf X-Forwarded-Proto https HTTPS=on
>>"%HIDUP%" echo     ^<Directory "C:/laragon/www/telaga/public"^>
>>"%HIDUP%" echo         AllowOverride All
>>"%HIDUP%" echo         Require all granted
>>"%HIDUP%" echo     ^</Directory^>
>>"%HIDUP%" echo ^</VirtualHost^>
exit /b 0

rem Mematikan berkas virtual host dengan mengganti namanya.
:vhost_padam
if not exist "%HIDUP%" exit /b 0
if exist "%MATI%" del "%MATI%"
ren "%HIDUP%" telaga-lan.conf.mati
exit /b 0

rem Apache menerima sambungan dari semua alamat (Listen 80).
:listen_semua
call :cadangkan
set "KONF_PS=%KONF%"
powershell -NoProfile -Command "$p=$env:KONF_PS; $t=[IO.File]::ReadAllText($p); $t=$t -replace '(?m)^Listen 127\.0\.0\.1:80(?=\r?$)','Listen 80'; [IO.File]::WriteAllText($p,$t)"
exit /b 0

rem Apache hanya menerima sambungan dari komputer ini (Listen 127.0.0.1:80).
:listen_lokal
call :cadangkan
set "KONF_PS=%KONF%"
powershell -NoProfile -Command "$p=$env:KONF_PS; $t=[IO.File]::ReadAllText($p); $t=$t -replace '(?m)^Listen 80(?=\r?$)','Listen 127.0.0.1:80'; [IO.File]::WriteAllText($p,$t)"
exit /b 0

rem Menyimpan salinan httpd.conf asli satu kali saja.
:cadangkan
if not exist "%KONF%.sebelum-akses-lan" copy /y "%KONF%" "%KONF%.sebelum-akses-lan" >nul
exit /b 0

rem Memeriksa sintaks konfigurasi Apache setelah perubahan.
:periksa
"%HTTPD%" -t >nul 2>&1
if errorlevel 1 (
    echo PERINGATAN: sintaks konfigurasi Apache bermasalah. Jangan start Apache dulu.
    echo Periksa dengan: "%HTTPD%" -t
    echo Salinan httpd.conf asli: %KONF%.sebelum-akses-lan
    if defined MENU pause
    exit /b 1
)
call :status
echo.
echo Langkah berikutnya: di Laragon, Stop lalu Start Apache.
if defined MENU pause
exit /b 0

:status
set "VHOST=MATI"
if exist "%HIDUP%" set "VHOST=AKTIF"
set "LISTEN=tidak terbaca"
findstr /b /c:"Listen 80" "%KONF%" >nul && set "LISTEN=semua alamat"
findstr /b /c:"Listen 127.0.0.1:80" "%KONF%" >nul && set "LISTEN=hanya komputer ini"
echo Virtual host jaringan lokal : %VHOST%
echo Apache menerima sambungan   : %LISTEN%
if "%LISTEN%"=="hanya komputer ini" (
    echo Hasil: HP tidak bisa menyambung sama sekali.
) else if "%VHOST%"=="AKTIF" (
    echo Hasil: alamat IP membuka TELAGA.
    for /f "tokens=2 delims=:" %%A in ('ipconfig ^| findstr /c:"IPv4"') do for /f "tokens=*" %%B in ("%%A") do echo        http://%%B/
) else (
    echo Hasil: alamat IP hanya menampilkan halaman bawaan Laragon, bukan TELAGA.
)
echo Keadaan di atas adalah isi berkas; berlaku setelah Apache di-Stop lalu Start.
exit /b 0

:tak_ada
echo Folder Apache Laragon tidak ditemukan di "%LARAGON%".
echo Beri lokasi Laragon sebagai argumen kedua, misalnya: akses-lan.bat status D:\laragon
if "%~1"=="" pause
exit /b 1
