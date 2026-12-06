{{-- Ringkasan dan rekap per kelas untuk halaman Rekap Tunggakan (spec 5.1). --}}
@php
    $rupiah = fn (int $n): string => \App\Support\Rupiah::format($n);
@endphp
<div class="space-y-4">
    <div class="grid gap-4 sm:grid-cols-3">
        <x-filament::section>
            <p class="text-sm text-gray-500 dark:text-gray-400">Total tunggakan</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums" data-rekap="total">{{ $rupiah($ringkasan['total']) }}</p>
        </x-filament::section>
        <x-filament::section>
            <p class="text-sm text-gray-500 dark:text-gray-400">Tagihan bertunggakan</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums" data-rekap="tagihan">{{ number_format($ringkasan['tagihan'], 0, ',', '.') }}</p>
        </x-filament::section>
        <x-filament::section>
            <p class="text-sm text-gray-500 dark:text-gray-400">Anak bertunggakan</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums" data-rekap="anak">{{ number_format($ringkasan['anak'], 0, ',', '.') }}</p>
        </x-filament::section>
    </div>

    <x-filament::section icon="lucide-layout-list" :compact="true">
        <x-slot name="heading">Rekap per Kelas</x-slot>
        <x-slot name="description">Sisa tagihan yang sudah lewat jatuh tempo dan belum lunas, menurut kelas hari ini.</x-slot>

        @if ($perKelas->isEmpty())
            <p class="text-sm text-gray-500 dark:text-gray-400">Tidak ada tunggakan.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-left text-gray-500 dark:border-white/10 dark:text-gray-400">
                            <th class="py-2 pe-3 font-medium">Kelas</th>
                            <th class="py-2 pe-3 text-end font-medium">Anak</th>
                            <th class="py-2 pe-3 text-end font-medium">Tagihan</th>
                            <th class="py-2 text-end font-medium">Total Tunggakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($perKelas as $baris)
                            <tr class="border-b border-gray-100 dark:border-white/5" wire:key="kelas-{{ $loop->index }}">
                                <td class="py-2 pe-3">{{ $baris['kelas'] }}</td>
                                <td class="py-2 pe-3 text-end tabular-nums">{{ $baris['anak'] }}</td>
                                <td class="py-2 pe-3 text-end tabular-nums">{{ $baris['tagihan'] }}</td>
                                <td class="py-2 text-end font-medium tabular-nums">{{ $rupiah($baris['total']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="font-semibold">
                            <td class="py-2 pe-3">Jumlah</td>
                            <td class="py-2 pe-3 text-end tabular-nums">{{ $ringkasan['anak'] }}</td>
                            <td class="py-2 pe-3 text-end tabular-nums">{{ $ringkasan['tagihan'] }}</td>
                            <td class="py-2 text-end tabular-nums">{{ $rupiah($ringkasan['total']) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </x-filament::section>
</div>
