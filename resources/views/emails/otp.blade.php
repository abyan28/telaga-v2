<!DOCTYPE html>
<html lang="id">
<body style="font-family: system-ui, sans-serif; color: #1f2937;">
    <p>Assalamu'alaikum,</p>
    <p>
        @if ($tujuan === 'reset_kata_sandi')
            Gunakan kode berikut untuk memulihkan kata sandi akun {{ config('app.name') }} Anda:
        @else
            Gunakan kode berikut untuk memverifikasi email akun {{ config('app.name') }} Anda:
        @endif
    </p>
    <p style="font-size: 28px; letter-spacing: 6px; font-weight: 700;">{{ $kode }}</p>
    <p>Kode berlaku {{ $menitBerlaku }} menit dan hanya dapat dipakai sekali. Jangan berikan kode ini kepada siapa pun, termasuk pihak sekolah.</p>
    <p>Jika Anda tidak merasa memintanya, abaikan email ini.</p>
</body>
</html>
