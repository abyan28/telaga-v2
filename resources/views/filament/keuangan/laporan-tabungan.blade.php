{{-- Laporan tabungan satu periode (spec 5.2): rekap mutasi dan saldo per kelas pada akhir periode. --}}
@php
    $rupiah = fn (?int $n): string => \App\Support\Rupiah::format($n);
@endphp
<div class="space-y-4" data-laporan="tabungan">
    <x-filament::section icon="lucide-vault">
        <x-slot name="heading">Rekap {{ $laporan['periode']->nama }}</x-slot>
        <x-slot name="afterHeader"><x-aksi-kartu /></x-slot>
        <x-slot name="description">
            Perubahan saldo tabungan semua murid, {{ $laporan['dari']->format('d/m/Y') }} sampai {{ $laporan['sampai']->format('d/m/Y') }}. Pembatalan dihitung bertanda kebalikan pada tanggal catatan semula.
            Saldo tiap murid ada di <a class="text-primary-600 underline dark:text-primary-400" href="{{ \App\Filament\Resources\Keuangan\SaldoTabungan\SaldoTabunganResource::getUrl() }}" wire:navigate>Saldo Tabungan</a>,
            dan daftar pembagian akhir tahun di Pembagian Akhir Tahun.
        </x-slot>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <tbody>
                    <tr class="border-b border-gray-200 font-semibold dark:border-white/10">
                        <td class="py-2 pe-3">Saldo awal periode</td>
                        <td class="py-2 text-end tabular-nums" data-baris="saldo-awal">{{ $rupiah($laporan['saldoAwal']) }}</td>
                    </tr>
                    @foreach ($laporan['perJenis'] as $baris)
                        <tr class="border-b border-gray-100 dark:border-white/5">
                            <td class="py-2 ps-3 pe-3">{{ $baris['jenis'] }}</td>
                            <td class="py-2 text-end tabular-nums">{{ $rupiah($baris['jumlah']) }}</td>
                        </tr>
                    @endforeach
                    <tr class="text-base font-semibold">
                        <td class="pt-4 pe-3">Saldo akhir periode</td>
                        <td class="pt-4 text-end tabular-nums" data-baris="saldo-akhir">{{ $rupiah($laporan['saldoAkhir']) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </x-filament::section>

    <x-filament::section icon="lucide-layout-list" :compact="true">
        <x-slot name="heading">Saldo per Kelas</x-slot>
        <x-slot name="description">Murid yang masih bersaldo pada {{ $laporan['sampai']->format('d/m/Y') }}, menurut kelas pada tanggal itu.</x-slot>

        @if ($laporan['perKelas'] === [])
            <p class="text-sm text-gray-500 dark:text-gray-400">Tidak ada murid bersaldo.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-left text-gray-500 dark:border-white/10 dark:text-gray-400">
                            <th class="py-2 pe-3 font-medium">Kelas</th>
                            <th class="py-2 pe-3 text-end font-medium">Anak Bersaldo</th>
                            <th class="py-2 text-end font-medium">Total Saldo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($laporan['perKelas'] as $baris)
                            <tr class="border-b border-gray-100 dark:border-white/5" wire:key="kelas-{{ $loop->index }}">
                                <td class="py-2 pe-3">{{ $baris['kelas'] }}</td>
                                <td class="py-2 pe-3 text-end tabular-nums">{{ $baris['anak'] }}</td>
                                <td class="py-2 text-end font-medium tabular-nums">{{ $rupiah($baris['saldo']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="font-semibold">
                            <td class="py-2 pe-3">Jumlah</td>
                            <td class="py-2 pe-3 text-end tabular-nums">{{ array_sum(array_column($laporan['perKelas'], 'anak')) }}</td>
                            <td class="py-2 text-end tabular-nums" data-baris="saldo-kelas">{{ $rupiah(array_sum(array_column($laporan['perKelas'], 'saldo'))) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </x-filament::section>
</div>
