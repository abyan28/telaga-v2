{{-- Daftar kelas dan tanggal hari efektif yang absensinya belum disimpan (spec 6.2). --}}
<x-filament::section icon="lucide-calendar-clock" data-halaman="belum-diisi">
    <x-slot name="heading">Hari efektif yang belum diisi</x-slot>
    <x-slot name="description">Hanya hari efektif sampai hari ini. Hari yang belum diisi tidak pernah dianggap Hadir.</x-slot>

    @if ($daftar === [])
        <p class="text-sm text-gray-600 dark:text-gray-400" data-kosong>Semua absensi sudah terisi.</p>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 text-start text-xs uppercase text-gray-500 dark:border-white/10 dark:text-gray-400">
                        <th class="py-2 pe-3 text-start">Kelas</th>
                        <th class="py-2 pe-3 text-start">Tanggal</th>
                        @if ($bisaMengisi)<th class="py-2 text-end">Aksi</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($daftar as $baris)
                        <tr class="border-b border-gray-100 dark:border-white/5" data-baris="belum-diisi">
                            <td class="py-2 pe-3 font-medium">{{ $baris['kelas']->nama }}</td>
                            <td class="py-2 pe-3">{{ $baris['tanggal']->locale('id')->translatedFormat('l, d/m/Y') }}</td>
                            @if ($bisaMengisi)
                                <td class="py-2 text-end">
                                    <a href="{{ \App\Filament\Pages\Absensi\AbsensiKelasHarian::getUrl(['kelas' => $baris['kelas']->id, 'tanggal' => $baris['tanggal']->toDateString()]) }}" class="text-primary-600 hover:underline dark:text-primary-400" style="display: inline-block; padding: 0.625rem 0.875rem; font-weight: 600;">Isi</a>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($terpotong)
            <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">Hanya {{ \App\Filament\Pages\Absensi\AbsensiBelumDiisi::BATAS }} baris terbaru yang ditampilkan.</p>
        @endif
    @endif
</x-filament::section>
