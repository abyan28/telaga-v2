{{-- Ringkasan keuangan satu periode (Task 14.11): strip kartu, saldo per akun kas, dan butir yang perlu ditindaklanjuti. --}}
@php
    $rupiah = fn (?int $n): string => \App\Support\Rupiah::format($n);
    $ikonJenis = ['tunai' => 'lucide-banknote', 'bank' => 'lucide-landmark'];
@endphp
<div class="space-y-4" data-halaman="ringkasan">
    <x-strip-kartu :kartu="$kartu" nama="ringkasan" />

    <div class="grid items-start gap-4 xl:grid-cols-5">
        <x-filament::section icon="lucide-wallet" class="xl:col-span-3">
            <x-slot name="heading">Saldo per Akun Kas</x-slot>
            <x-slot name="description">Posisi pada {{ $ringkasan['saldoPada']->format('d/m/Y') }}, akhir periode {{ $periode->nama }}.</x-slot>

            @if ($ringkasan['akun'] === [])
                <p class="text-sm text-gray-600 dark:text-gray-400">Belum ada akun kas.</p>
            @else
                <ul class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach ($ringkasan['akun'] as $baris)
                        <li wire:key="akun-{{ $baris['id'] }}" data-akun="{{ $baris['id'] }}">
                            @if ($bolehMutasi)
                                <a href="{{ \App\Filament\Pages\Keuangan\MutasiAkun::getUrl(['akun' => $baris['id']]) }}" class="flex items-center gap-3 rounded-lg px-1 py-3 transition hover:bg-gray-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary-600 dark:hover:bg-white/5">
                            @else
                                <div class="flex items-center gap-3 px-1 py-3">
                            @endif
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300">
                                    <x-filament::icon :icon="$ikonJenis[$baris['jenis']] ?? 'lucide-wallet'" class="size-5" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-baseline justify-between gap-3">
                                        <span class="truncate text-sm font-medium text-gray-950 dark:text-white">{{ $baris['nama'] }}</span>
                                        <span class="shrink-0 text-sm font-semibold tabular-nums text-gray-950 dark:text-white" data-saldo>{{ $rupiah($baris['saldo']) }}</span>
                                    </span>
                                    <span class="mt-1 flex items-center gap-2">
                                        <span class="h-1.5 flex-1 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10" role="presentation">
                                            <span class="block h-full rounded-full bg-primary-600 dark:bg-primary-400" style="width: {{ $baris['porsi'] }}%"></span>
                                        </span>
                                        <span class="w-24 shrink-0 text-end text-xs text-gray-600 tabular-nums dark:text-gray-400">{{ \App\Enums\Keuangan\JenisAkunKas::from($baris['jenis'])->label() }} · {{ $baris['porsi'] }}%</span>
                                    </span>
                                </span>
                            @if ($bolehMutasi)
                                </a>
                            @else
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>

                <dl class="mt-3 space-y-2 border-t border-gray-200 pt-3 text-sm dark:border-white/10">
                    <div class="flex justify-between gap-3">
                        <dt class="text-gray-700 dark:text-gray-300">Total saldo semua akun</dt>
                        <dd class="font-medium tabular-nums text-gray-950 dark:text-white" data-baris="total-saldo">{{ $rupiah($ringkasan['totalSaldo']) }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-gray-700 dark:text-gray-300">Dikurangi saldo tabungan murid</dt>
                        <dd class="font-medium tabular-nums text-gray-950 dark:text-white" data-baris="saldo-tabungan">−{{ $rupiah($ringkasan['saldoTabungan']) }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 rounded-lg bg-gray-100 px-3 py-2 text-base font-bold dark:bg-white/10">
                        <dt class="text-gray-950 dark:text-white">Uang milik sekolah</dt>
                        <dd class="tabular-nums text-gray-950 dark:text-white" data-baris="uang-sekolah">{{ $rupiah($ringkasan['uangSekolah']) }}</dd>
                    </div>
                </dl>
            @endif
        </x-filament::section>

        <x-filament::section icon="lucide-bell-ring" class="xl:col-span-2">
            <x-slot name="heading">Perlu Ditindaklanjuti</x-slot>
            <x-slot name="description">Pekerjaan keuangan yang menunggu. Ketuk satu butir untuk membukanya.</x-slot>

            <div class="space-y-3" data-bagian="tindak-lanjut">
                @foreach ($butir as $satu)
                    @if ($satu->url)
                        <a href="{{ $satu->url }}" wire:key="butir-{{ $loop->index }}" @class(['block rounded-xl border p-3 transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary-600', 'border-gray-200 hover:border-primary-500 dark:border-white/10 dark:hover:border-primary-400' => ! $satu->peringatan, 'border-amber-300 bg-amber-50 hover:border-amber-500 dark:border-amber-500/40 dark:bg-amber-500/10' => $satu->peringatan])>
                    @else
                        <div wire:key="butir-{{ $loop->index }}" @class(['rounded-xl border p-3', 'border-gray-200 dark:border-white/10' => ! $satu->peringatan, 'border-amber-300 bg-amber-50 dark:border-amber-500/40 dark:bg-amber-500/10' => $satu->peringatan])>
                    @endif
                        <p class="flex items-center gap-1.5 text-sm font-medium text-gray-950 dark:text-white">
                            @if ($satu->peringatan)
                                <x-filament::icon icon="lucide-triangle-alert" class="size-4 shrink-0 text-amber-700 dark:text-amber-400" />
                            @endif
                            {{ $satu->label }}
                        </p>
                        @if ($satu->jumlah !== null || $satu->nilai !== null)
                            <p @class(['mt-0.5 break-words text-2xl font-semibold tabular-nums', 'text-primary-700 dark:text-primary-400' => ! $satu->peringatan, 'text-amber-800 dark:text-amber-400' => $satu->peringatan])>{{ $satu->nilai ?? number_format($satu->jumlah, 0, ',', '.') }}</p>
                        @endif
                        @if ($satu->keterangan)
                            <p class="mt-0.5 text-sm text-gray-600 dark:text-gray-400">{{ $satu->keterangan }}</p>
                        @endif
                    @if ($satu->url)
                        </a>
                    @else
                        </div>
                    @endif
                @endforeach
            </div>
        </x-filament::section>
    </div>
</div>
