{{-- Ringkasan dan hitungan per isian untuk halaman Kelengkapan Data (spec 5.5). Hanya menampilkan, tidak mengubah data. --}}
<div class="space-y-4">
    <div class="grid gap-4 sm:grid-cols-3">
        <x-filament::section>
            <p class="text-sm text-gray-500 dark:text-gray-400">Murid Aktif</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums" data-kelengkapan="murid">{{ number_format($ringkasan['murid'], 0, ',', '.') }}</p>
        </x-filament::section>
        <x-filament::section>
            <p class="text-sm text-gray-500 dark:text-gray-400">Isian wajib sudah lengkap</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums" data-kelengkapan="wajib-lengkap">{{ number_format($ringkasan['wajibLengkap'], 0, ',', '.') }}</p>
        </x-filament::section>
        <x-filament::section>
            <p class="text-sm text-gray-500 dark:text-gray-400">Semua isian sudah lengkap</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums" data-kelengkapan="semua-lengkap">{{ number_format($ringkasan['semuaLengkap'], 0, ',', '.') }}</p>
        </x-filament::section>
    </div>

    <x-filament::section icon="lucide-list-checks" :compact="true">
        <x-slot name="heading">Isian Terisi per Isian EMIS</x-slot>
        <x-slot name="description">Jumlah murid Aktif yang sudah mengisi. Isian wajib ditandai merah. Isian orang tua dan wali hanya dihitung bagi murid yang isian itu berlaku.</x-slot>

        @if ($ringkasan['murid'] === 0)
            <p class="text-sm text-gray-500 dark:text-gray-400">Tidak ada murid Aktif.</p>
        @else
            <div class="grid gap-6 lg:grid-cols-2">
                @foreach ($hitungan as $kelompok => $baris)
                    <div wire:key="kelompok-{{ $loop->index }}">
                        <h3 class="mb-2 text-sm font-semibold">{{ $kelompok }}</h3>
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-gray-200 text-left text-gray-500 dark:border-white/10 dark:text-gray-400">
                                    <th class="py-1.5 pe-3 font-medium">Isian</th>
                                    <th class="py-1.5 pe-3 text-end font-medium">Terisi</th>
                                    <th class="py-1.5 pe-3 text-end font-medium">Kosong</th>
                                    <th class="py-1.5 text-end font-medium">%</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($baris as $isian)
                                    <tr class="border-b border-gray-100 dark:border-white/5" wire:key="isian-{{ $isian['kunci'] }}" data-isian="{{ $isian['kunci'] }}">
                                        <td class="py-1.5 pe-3">
                                            {{ $isian['nama'] }}
                                            @if ($isian['wajib'])
                                                <span class="ms-1 rounded bg-danger-50 px-1.5 py-0.5 text-xs font-medium text-danger-700 dark:bg-danger-500/10 dark:text-danger-400">Wajib</span>
                                            @else
                                                <span class="ms-1 rounded bg-gray-100 px-1.5 py-0.5 text-xs text-gray-600 dark:bg-white/5 dark:text-gray-400">Opsional</span>
                                            @endif
                                        </td>
                                        <td class="py-1.5 pe-3 text-end tabular-nums" data-terisi>{{ $isian['terisi'] }}<span class="text-gray-500 dark:text-gray-400"> / {{ $isian['berlaku'] }}</span></td>
                                        <td class="py-1.5 pe-3 text-end tabular-nums {{ $isian['kosong'] > 0 && $isian['wajib'] ? 'font-semibold text-danger-600 dark:text-danger-400' : '' }}" data-kosong>{{ $isian['kosong'] }}</td>
                                        <td class="py-1.5 text-end tabular-nums">{{ $isian['persen'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endforeach
            </div>
        @endif
    </x-filament::section>
</div>
