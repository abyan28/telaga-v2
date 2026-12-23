@php
    $pembayaran = $this->pembayaran();
    $bukti = filled($pembayaran->bukti) ? route('berkas', ['jenis' => 'bukti-transfer', 'id' => $pembayaran->slug]) : null;
    $pdf = $bukti !== null && str_ends_with(strtolower($pembayaran->bukti), '.pdf');
@endphp

<x-filament-panels::page>
    <div class="grid grid-cols-[minmax(0,1fr)] gap-4 lg:grid-cols-2">
        <x-filament::section icon="lucide-image">
            <x-slot name="heading">Bukti Transfer</x-slot>

            @if ($bukti === null)
                <p class="text-sm text-gray-500 dark:text-gray-400">Pembayaran ini tidak punya bukti transfer.</p>
            @elseif ($pdf)
                <a href="{{ $bukti }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 text-sm font-medium text-primary-600 hover:underline dark:text-primary-400">
                    <x-filament::icon icon="lucide-file-text" class="size-4" />
                    Buka bukti (PDF)
                </a>
            @else
                <a href="{{ $bukti }}" class="block" target="_blank" rel="noopener" title="Buka ukuran penuh">
                    <img src="{{ $bukti }}" alt="Bukti transfer {{ $pembayaran->namaMurid() }}" class="max-h-[32rem] w-full rounded-lg border border-gray-200 object-contain dark:border-white/10">
                </a>
            @endif
        </x-filament::section>

        <div class="flex flex-col gap-4">
            <x-filament::section icon="lucide-receipt">
                <x-slot name="heading">Rincian</x-slot>

                <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-sm">
                    <dt class="text-gray-500 dark:text-gray-400">Status</dt>
                    <dd><x-filament::badge :color="$pembayaran->status->warna()" class="w-fit">{{ $pembayaran->status->label() }}</x-filament::badge></dd>
                    <dt class="text-gray-500 dark:text-gray-400">Murid</dt>
                    <dd class="font-medium">{{ $pembayaran->namaMurid() }}</dd>
                    <dt class="text-gray-500 dark:text-gray-400">Pengunggah</dt>
                    <dd>{{ $pembayaran->wali?->nama ?? $pembayaran->dicatatOleh?->nama }}</dd>
                    <dt class="text-gray-500 dark:text-gray-400">Jumlah</dt>
                    <dd class="font-semibold tabular-nums">{{ \App\Support\Rupiah::format($pembayaran->jumlah) }}</dd>
                    <dt class="text-gray-500 dark:text-gray-400">Tanggal Transfer</dt>
                    <dd>{{ $pembayaran->tanggal_bayar->format('d/m/Y') }}</dd>
                    <dt class="text-gray-500 dark:text-gray-400">Bank Asal</dt>
                    <dd>{{ $pembayaran->bank_asal ?? '-' }}</dd>
                    <dt class="text-gray-500 dark:text-gray-400">Rekening Tujuan</dt>
                    <dd>{{ $pembayaran->akunKas?->labelPilihan() ?? '-' }}</dd>
                    <dt class="text-gray-500 dark:text-gray-400">Diunggah</dt>
                    <dd>{{ $pembayaran->created_at->format('d/m/Y H.i') }}</dd>
                    @if ($pembayaran->nomor_kuitansi)
                        <dt class="text-gray-500 dark:text-gray-400">Kuitansi</dt>
                        <dd>{{ $pembayaran->nomor_kuitansi }}</dd>
                    @endif
                    @if ($pembayaran->diverifikasiOleh)
                        <dt class="text-gray-500 dark:text-gray-400">Diperiksa Oleh</dt>
                        <dd>{{ $pembayaran->diverifikasiOleh->nama }}</dd>
                    @endif
                    @if ($pembayaran->alasan_tolak)
                        <dt class="text-gray-500 dark:text-gray-400">Alasan Tolak</dt>
                        <dd>{{ $pembayaran->alasan_tolak }}</dd>
                    @endif
                </dl>
            </x-filament::section>

            <x-filament::section icon="lucide-split">
                <x-slot name="heading">Pembagian ke Tagihan</x-slot>
                @if ($this->menunggu())
                    <x-slot name="description">Usulan dari tagihan paling lama. Ubah jika perlu sebelum mengesahkan. Jumlahnya harus sama dengan jumlah transfer.</x-slot>
                @endif

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-gray-200 text-xs text-gray-500 dark:border-white/10 dark:text-gray-400">
                            <tr>
                                <th class="py-2 pe-3 font-medium">Tagihan</th>
                                <th class="py-2 pe-3 text-end font-medium">Sisa</th>
                                <th class="py-2 text-end font-medium">Bagian</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                            @foreach ($pembayaran->tagihan as $tagihan)
                                <tr wire:key="pembagian-{{ $tagihan->id }}">
                                    <td class="py-2 pe-3">
                                        <div class="font-medium">{{ $tagihan->nama }}</div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400">{{ $tagihan->namaAnak() }} · jatuh tempo {{ $tagihan->jatuh_tempo->format('d/m/Y') }}{{ $tagihan->bolehDicicil() ? '' : ' · bayar penuh' }}</div>
                                    </td>
                                    <td class="py-2 pe-3 text-end tabular-nums">{{ \App\Support\Rupiah::format($tagihan->sisa()) }}</td>
                                    <td class="py-2 text-end">
                                        @if ($this->bolehVerifikasi())
                                            <x-filament::input.wrapper prefix="Rp" class="ms-auto w-40">
                                                <x-filament::input type="text" inputmode="numeric" x-data x-mask:dynamic="$money($input, ',', '.', 0)" class="text-end tabular-nums"
                                                    wire:model.live.debounce.400ms="pembagian.{{ $tagihan->id }}" aria-label="Bagian untuk {{ $tagihan->label() }}" />
                                            </x-filament::input.wrapper>
                                        @else
                                            <span class="tabular-nums">{{ \App\Support\Rupiah::format((int) $tagihan->pivot->jumlah) }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-t border-gray-200 dark:border-white/10">
                            <tr>
                                <td class="py-2 pe-3 font-medium" colspan="2">Jumlah Pembagian</td>
                                <td class="py-2 text-end font-semibold tabular-nums">{{ $this->totalPembagian() }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                @if ($this->bolehVerifikasi())
                    <div class="mt-4 flex flex-wrap justify-end gap-2">
                        {{ $this->tolakAction }}
                        {{ $this->sahkanAction }}
                    </div>
                @elseif ($this->menunggu())
                    <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">Anda hanya dapat melihat pembayaran ini.</p>
                @endif
            </x-filament::section>
        </div>
    </div>

    <x-filament-actions::modals />
</x-filament-panels::page>
