{{-- Pratinjau gambar tanda tangan dan stempel (spec 8.4). Gambarnya privat, jadi ditampilkan sebagai data URI. --}}
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(16rem, 1fr)); gap: 1.5rem;" data-halaman="tanda-tangan">
    <x-filament::section icon="lucide-signature">
        <x-slot name="heading">Tanda Tangan Kepala RA</x-slot>
        <x-slot name="description">Penanda tangan sekarang: {{ $penanda ?? 'belum dipilih di Pengaturan' }}</x-slot>

        @if ($tandaTangan)
            <img src="{{ $tandaTangan }}" alt="Gambar tanda tangan" style="max-height: 10rem; max-width: 100%; margin: 0 auto; background: #fff; border-radius: 0.5rem; padding: 0.5rem;">
            @if ($pemilikBeda)
                <p class="text-sm text-warning-700 dark:text-warning-400" style="margin-top: 0.75rem;" data-pemilik-beda>
                    Gambar ini milik {{ $pemilik ?? 'akun lain' }}, sehingga tidak dicetak. Unggah tanda tangan penanda tangan sekarang.
                </p>
            @endif
        @else
            <p class="text-sm text-gray-500 dark:text-gray-400" data-kosong="tanda-tangan">Belum diunggah. PDF surat menyisakan ruang untuk tanda tangan basah.</p>
        @endif
    </x-filament::section>

    <x-filament::section icon="lucide-stamp">
        <x-slot name="heading">Stempel Sekolah</x-slot>
        <x-slot name="description">Dicetak di PDF surat, menimpa sebagian tanda tangan.</x-slot>

        @if ($stempel)
            <img src="{{ $stempel }}" alt="Gambar stempel" style="max-height: 10rem; max-width: 100%; margin: 0 auto; background: #fff; border-radius: 0.5rem; padding: 0.5rem;">
        @else
            <p class="text-sm text-gray-500 dark:text-gray-400" data-kosong="stempel">Belum diunggah.</p>
        @endif
    </x-filament::section>
</div>
