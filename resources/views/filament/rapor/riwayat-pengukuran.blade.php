{{-- Riwayat pengukuran tumbuh kembang satu anak di halaman Pengukuran (spec 7.6), terbaru dulu. --}}
{{-- Jarak dipasang inline karena kelas Tailwind kustom tidak selalu ikut dibangun di tema panel. --}}
@php use App\Enums\Rapor\IndeksAntropometri; use App\Models\Rapor\Pengukuran; @endphp
<div data-rapor="riwayat-pengukuran">
    @if ($riwayat->isEmpty())
        <p class="text-sm text-gray-600 dark:text-gray-400">Belum ada catatan pengukuran.</p>
    @else
        <x-grafik-tumbuh-kembang :grafik="$grafik" />

        <div class="rounded-lg border border-gray-200 dark:border-white/10" style="overflow-x: auto; margin-top: 1rem;">
            <table class="w-full text-sm" style="border-collapse: collapse;">
                <thead>
                    <tr class="bg-gray-50 text-left text-gray-600 dark:bg-white/5 dark:text-gray-300">
                        <th style="padding: 0.5rem 0.75rem;">Tanggal</th>
                        <th style="padding: 0.5rem 0.75rem;">Umur</th>
                        <th style="padding: 0.5rem 0.75rem;">Kelas</th>
                        @foreach (IndeksAntropometri::cases() as $indeks)
                            <th style="padding: 0.5rem 0.75rem;">{{ $indeks->label() }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($riwayat as $catatan)
                        <tr class="border-t border-gray-200 dark:border-white/10">
                            <td style="padding: 0.5rem 0.75rem;" class="tabular-nums">{{ $catatan->tanggal_ukur->format('d/m/Y') }}</td>
                            <td style="padding: 0.5rem 0.75rem;">{{ $catatan->umur_bulan }} bulan</td>
                            <td style="padding: 0.5rem 0.75rem;">{{ $catatan->kelas->nama }}</td>
                            @foreach (IndeksAntropometri::cases() as $indeks)
                                <td style="padding: 0.5rem 0.75rem;">
                                    <span class="tabular-nums">{{ Pengukuran::angka($catatan->ukuran($indeks)) }} {{ mb_strtolower($indeks->satuan()) }}</span>
                                    <span class="text-gray-600 dark:text-gray-400">· {{ $catatan->keteranganUntuk($indeks) }}</span>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
