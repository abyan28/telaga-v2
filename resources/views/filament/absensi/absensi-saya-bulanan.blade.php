{{-- Rekap dan rincian bulanan milik pegawai sendiri di halaman Absen Saya (spec 8.2). --}}
<x-filament::section icon="lucide-history" data-halaman="absensi-saya">
    <x-slot name="heading">Absensi Saya per Bulan</x-slot>
    <x-slot name="afterHeader"><x-aksi-kartu /></x-slot>

    <div style="display: flex; flex-direction: column; gap: 1rem;">
        <label class="text-sm" style="display: flex; align-items: center; gap: 0.5rem;">
            <span>Bulan</span>
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="bulan">
                    @foreach ($pilihan as $nilai => $label)
                        <option value="{{ $nilai }}">{{ $label }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </label>

        <dl class="text-sm" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(8rem, 1fr)); gap: 0.75rem;" data-rekap-saya>
            @foreach ($angka as $label => $nilai)
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">{{ $label }}</dt>
                    <dd class="text-lg font-bold tabular-nums">{{ $nilai }}</dd>
                </div>
            @endforeach
        </dl>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10 dark:text-gray-400">
                        <th class="py-2 pe-3 text-start">Tanggal</th>
                        <th class="py-2 pe-3 text-start">Status</th>
                        <th class="py-2 pe-3 text-start">Masuk</th>
                        <th class="py-2 text-start">Pulang</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($hari as $baris)
                        <tr class="border-b border-gray-100 dark:border-white/5" data-baris="hari">
                            <td class="py-2 pe-3 whitespace-nowrap">{{ $baris['tanggal']->locale('id')->translatedFormat('D, j M') }}</td>
                            <td class="py-2 pe-3">
                                <x-filament::badge :color="$baris['status']->warna()">{{ $baris['catatan']?->jenisKetidakhadiran?->nama ?? $baris['status']->label() }}</x-filament::badge>
                                @if ($baris['tanda'])<span class="block text-xs text-warning-700 dark:text-warning-400">{{ implode(', ', $baris['tanda']) }}</span>@endif
                            </td>
                            <td class="py-2 pe-3 tabular-nums">{{ \App\Models\Absensi\AbsensiPegawai::jam($baris['catatan']?->jam_masuk) }}</td>
                            <td class="py-2 tabular-nums">{{ \App\Models\Absensi\AbsensiPegawai::jam($baris['catatan']?->jam_pulang) }}</td>
                        </tr>
                    @empty
                        <tr><td class="py-2 text-gray-500 dark:text-gray-400" colspan="4" data-kosong>Belum ada catatan pada bulan ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-filament::section>
