{{-- Keadaan berkas buku induk di halaman Buku Induk (spec 7.9). --}}
@if ($tahun === null)
    <p class="text-sm text-gray-500 dark:text-gray-400">Pilih tahun ajaran.</p>
@else
    {{-- Halaman memuat ulang keadaan sendiri selama berkas dibuat di antrean. --}}
    <div @if ($berjalan) wire:poll.3s @endif class="rounded-lg border border-gray-200 text-sm dark:border-white/10" style="padding: 0.75rem 1rem;" role="status" data-keadaan="buku-induk" data-status="{{ $keadaan['status'] ?? 'belum' }}">
        @if ($berjalan)
            @include('filament.kemajuan-berkas', ['keadaan' => $keadaan, 'apa' => 'Buku induk', 'satuan' => 'murid'])
        @elseif (($keadaan['status'] ?? null) === 'siap')
            Buku induk {{ $tahun->nama }} siap diunduh: {{ $keadaan['total'] }} murid, {{ $keadaan['tambahan']['halaman'] }} halaman, cetak {{ $keadaan['tambahan']['bolak_balik'] ? 'bolak-balik' : 'satu sisi' }}. Dibuat {{ \Carbon\CarbonImmutable::parse($keadaan['pada'])->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}, tersimpan 24 jam.
        @elseif ($keadaan !== null)
            <span class="text-danger-600 dark:text-danger-400">Buku induk gagal dibuat. Tekan Buat Ulang.</span>
        @elseif ($jumlah === 0)
            Belum ada murid yang ditempatkan di kelas pada tahun ajaran {{ $tahun->nama }}.
        @else
            {{ $jumlah }} murid akan masuk buku induk {{ $tahun->nama }}, berurut NIS. Hanya rapor yang sudah Terbit yang disertakan. Pembuatannya dapat memakan beberapa menit; halaman boleh ditinggalkan.
        @endif
    </div>
@endif
