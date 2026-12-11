@echo off
rem Membuka TELAGA ke internet lewat Cloudflare Quick Tunnel, supaya bisa diakses dari luar jaringan.
rem Klik dua kali, atau jalankan dari terminal:  scripts\tunnel-cloudflare.bat
rem
rem Yang terjadi: cloudflared membuat alamat acak https://<kata-kata>.trycloudflare.com yang meneruskan
rem permintaan ke Apache Laragon di komputer ini. Alamatnya baru setiap kali dijalankan dan tidak
rem membutuhkan akun Cloudflare. Tunnel mati bila jendela ini ditutup atau ditekan Ctrl+C.
rem
rem Syarat:
rem   1. Apache dan MariaDB Laragon menyala.
rem   2. Akses jaringan lokal AKTIF (scripts\akses-lan.bat aktif, lalu Stop dan Start Apache), karena
rem      alamat trycloudflare.com baru dikenali Apache lewat virtual host telaga-lan.conf.
rem   3. cloudflared terpasang (bagian PATH, atau C:\Users\<nama>\.cloudflared\cloudflared.exe).
rem
rem Tambahan: argumen "ya" melewati pertanyaan konfirmasi, misalnya: tunnel-cloudflare.bat ya

setlocal
set "AKAR=%~dp0.."
set "ENVFILE=%AKAR%\.env"

rem Mencari cloudflared.
set "CF="
for /f "delims=" %%P in ('where cloudflared 2^>nul') do if not defined CF set "CF=%%P"
if not defined CF if exist "%USERPROFILE%\.cloudflared\cloudflared.exe" set "CF=%USERPROFILE%\.cloudflared\cloudflared.exe"
if not defined CF goto :tak_ada_cf

rem Memeriksa Apache menyajikan TELAGA untuk nama host asing, seperti yang akan dikirim Cloudflare.
set "KODE=000"
for /f %%C in ('curl -s -m 10 -o nul -w "%%{http_code}" -H "Host: uji.trycloudflare.com" http://127.0.0.1/login 2^>nul') do set "KODE=%%C"
if not "%KODE%"=="200" goto :apache_belum

rem Membaca APP_DEBUG dari .env.
set "DEBUG=tidak terbaca"
for /f "tokens=2 delims==" %%D in ('findstr /b /c:"APP_DEBUG=" "%ENVFILE%" 2^>nul') do set "DEBUG=%%D"

echo ============================================================
echo  TUNNEL CLOUDFLARE UNTUK TELAGA
echo ============================================================
echo  Siapa pun yang mengetahui alamatnya bisa membuka TELAGA dari internet.
echo.
echo  APP_DEBUG saat ini : %DEBUG%
if /i "%DEBUG%"=="true" echo  ! APP_DEBUG=true memperlihatkan rincian kesalahan (jalur berkas, kueri) ke pengunjung.
echo  ! Akun uji memakai kata sandi sederhana. Jangan buka tunnel bila isinya data anak asli.
echo  ! Bagikan alamatnya hanya ke orang yang perlu, lalu tutup tunnel bila sudah selesai.
echo.

if /i "%~1"=="ya" goto :mulai
choice /c YN /n /m "Buka tunnel sekarang? (Y = ya, N = batal): "
if errorlevel 2 goto :batal

:mulai
echo.
echo Alamat tunnel akan muncul di kotak di bawah ini (cari tulisan trycloudflare.com).
echo Tekan Ctrl+C atau tutup jendela ini untuk menutup tunnel.
echo.
"%CF%" tunnel --no-autoupdate --url http://127.0.0.1:80
echo.
echo Tunnel sudah ditutup.
if "%~1"=="" pause
exit /b 0

:batal
echo Dibatalkan, tunnel tidak dibuka.
if "%~1"=="" pause
exit /b 0

:apache_belum
echo Apache belum menyajikan TELAGA untuk alamat asing (kode %KODE%, seharusnya 200).
echo Periksa berurutan:
echo   1. Apache dan MariaDB di Laragon sudah Start.
echo   2. Jalankan scripts\akses-lan.bat aktif, lalu Stop dan Start Apache di Laragon.
echo      Bila mode "tutup" yang terakhir dipilih, ubah ke aktif dulu.
if "%~1"=="" pause
exit /b 1

:tak_ada_cf
echo cloudflared tidak ditemukan.
echo Pasang dari https://developers.cloudflare.com/cloudflare-one/connections/connect-networks/downloads/
echo atau letakkan cloudflared.exe di C:\Users\%USERNAME%\.cloudflared\ lalu jalankan ulang.
if "%~1"=="" pause
exit /b 1
