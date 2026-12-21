{{-- Daftar rapor murid di halaman Pengisian Rapor (spec 7.3): status, kemajuan, dan tautan ke isian. --}}
{{-- Jarak dipasang inline karena kelas Tailwind kustom tidak selalu ikut dibangun di tema panel. --}}
<div style="display: flex; flex-direction: column; gap: 0.75rem;" data-rapor="daftar">
    {{-- Tombol PDF kelas dan Ajukan Semua (Task 14.5 lanjutan): di kartu daftar, bukan di kepala halaman. --}}
    <x-aksi-kartu style="justify-content: flex-end;" />

    @if ($pesan)
        <div class="rounded-lg border border-warning-300 bg-warning-50 text-sm text-warning-800 dark:border-warning-500/30 dark:bg-warning-500/10 dark:text-warning-300" style="padding: 0.75rem 1rem;" data-keadaan="pesan">{{ $pesan }}</div>
    @endif

    @if ($kelas && $tautan !== [])
        <div class="text-sm text-gray-600 dark:text-gray-400" style="display: flex; flex-wrap: wrap; gap: 0.75rem;">
            <a href="{{ $tautan['kokurikuler'] }}" class="font-medium underline">Uraian Kokurikuler Kelas</a>
            <a href="{{ $tautan['foto'] }}" class="font-medium underline">Foto Kegiatan Kelas</a>
        </div>
    @endif

    @if ($pdfKelas)
        {{-- Halaman memuat ulang keadaan sendiri selama PDF dibuat di antrean. --}}
        @php($dibuat = in_array($pdfKelas['status'], ['antre', 'proses'], true))
        <div @if ($dibuat) wire:poll.3s @endif class="rounded-lg border border-gray-200 text-sm dark:border-white/10" style="padding: 0.75rem 1rem; display: flex; align-items: center; gap: 0.5rem;" role="status" data-keadaan="pdf-kelas" data-status="{{ $pdfKelas['status'] }}">
            @if ($dibuat)
                @include('filament.kemajuan-berkas', ['keadaan' => $pdfKelas, 'apa' => 'PDF kelas', 'satuan' => 'rapor'])
            @elseif ($pdfKelas['status'] === 'siap')
                <span>PDF kelas siap diunduh: {{ $pdfKelas['jumlah'] }} rapor{{ $pdfKelas['pratinjau'] > 0 ? ", {$pdfKelas['pratinjau']} di antaranya pratinjau (belum Terbit)" : '' }}. Dibuat {{ \Carbon\CarbonImmutable::parse($pdfKelas['pada'])->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}, tersimpan 24 jam.</span>
            @else
                <span class="text-danger-600 dark:text-danger-400">PDF kelas gagal dibuat. Tekan Buat Ulang PDF Kelas.</span>
            @endif
        </div>
    @endif

    @if ($baris !== [])
        <div class="rounded-lg border border-gray-200 dark:border-white/10" style="overflow-x: auto;">
            <table class="w-full text-sm" style="border-collapse: collapse;">
                <thead>
                    <tr class="bg-gray-50 text-left text-gray-600 dark:bg-white/5 dark:text-gray-300">
                        <th style="padding: 0.6rem 0.9rem;">Murid</th>
                        <th style="padding: 0.6rem 0.9rem;">Status</th>
                        <th style="padding: 0.6rem 0.9rem;">Kemajuan</th>
                        <th style="padding: 0.6rem 0.9rem; text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($baris as $b)
                        <tr class="border-t border-gray-200 dark:border-white/10" data-murid="{{ $b['id'] }}">
                            <td style="padding: 0.6rem 0.9rem;" class="font-medium">{{ $b['nama'] }}</td>
                            <td style="padding: 0.6rem 0.9rem;">
                                <x-filament::badge :color="$b['status']->warna()">{{ $b['status']->label() }}</x-filament::badge>
                            </td>
                            <td style="padding: 0.6rem 0.9rem; min-width: 9rem;">
                                <div class="text-xs text-gray-600 dark:text-gray-400">{{ $b['terisi'] }} dari {{ $b['total'] }}</div>
                                <div class="rounded-full bg-gray-200 dark:bg-white/10" style="height: 0.35rem; margin-top: 0.25rem;">
                                    <div class="rounded-full bg-primary-600" style="height: 0.35rem; width: {{ $b['total'] > 0 ? round($b['terisi'] / $b['total'] * 100) : 0 }}%;"></div>
                                </div>
                            </td>
                            <td style="padding: 0.6rem 0.9rem; text-align: right;">
                                <a href="{{ $b['url'] }}" class="font-medium text-primary-600 underline dark:text-primary-400">{{ $b['dapatDiisi'] ? 'Isi' : 'Lihat' }}</a>
                                <a href="{{ $b['pdf'] }}" target="_blank" rel="noopener" class="font-medium text-primary-600 underline dark:text-primary-400" style="margin-left: 0.75rem;" aria-label="PDF rapor {{ $b['nama'] }}">PDF</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
