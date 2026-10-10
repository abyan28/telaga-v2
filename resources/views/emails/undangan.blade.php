<!DOCTYPE html>
<html lang="id">
<body style="font-family: system-ui, sans-serif; color: #1f2937;">
    <p>Assalamu'alaikum {{ $nama }},</p>
    <p>Anda diundang untuk membuat akun {{ config('app.name') }}. Klik tautan berikut untuk menetapkan kata sandi:</p>
    <p><a href="{{ $tautan }}">{{ $tautan }}</a></p>
    <p>Tautan hanya dapat dipakai sekali dan berlaku {{ $jamBerlaku }} jam. Jangan bagikan tautan ini.</p>
</body>
</html>
