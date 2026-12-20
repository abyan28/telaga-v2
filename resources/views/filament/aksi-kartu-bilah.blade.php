{{-- Tombol aksi halaman di kepala kartu yang dibangun dari skema (Task 14.5; AksiKartu::bilah()). Halaman tanpa DenganAksiDiKartu (misalnya Buat) tidak menampilkan apa-apa. --}}
@if (method_exists($this, 'aksiKartu'))
    <x-aksi-kartu />
@endif
