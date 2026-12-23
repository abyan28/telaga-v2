@props(['tagihan', 'kosong' => ''])
{{-- Daftar tagihan portal wali (spec 3.9, 4.6): sisa, jatuh tempo, status, dan tombol Bayar Tagihan Ini. --}}
@php
    $warna = fn (string $w): string => match ($w) { 'danger' => 'bahaya', 'warning' => 'peringatan', 'success' => 'sukses', default => 'netral' };
@endphp
@if ($tagihan->isEmpty())
    <x-keadaan.kosong judul="Belum ada tagihan" :keterangan="$kosong" />
@else
    <ul class="divide-y divide-garis overflow-hidden rounded-kartu border border-garis bg-permukaan">
        @foreach ($tagihan as $satu)
            @php
                $belumLunas = in_array($satu->status, \App\Enums\Keuangan\StatusTagihan::belumLunas(), true);
                $lewat = $belumLunas && $satu->jatuh_tempo->lt(today());
            @endphp
            <li wire:key="tagihan-{{ $satu->id }}" class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2 px-4 py-3">
                <div class="min-w-0 flex-1">
                    <p class="font-medium text-tinta">{{ $satu->nama }}</p>
                    @if ($satu->keterangan)
                        <p class="text-sm text-redup">{{ ucfirst($satu->keterangan) }}</p>
                    @endif
                    {{-- Label netral keringanan per murid (spec 11.14): hanya persen dan nominal penuh, tanpa alasan. --}}
                    @if ($satu->keringanan_murid_id !== null && $satu->relationLoaded('keringananMurid') && $satu->keringananMurid !== null)
                        <p class="text-sm text-sukses-teks" data-keringanan>Keringanan {{ $satu->keringananMurid->persen }}% · dari {{ \App\Support\Rupiah::format($satu->nominalPenuh()) }}</p>
                    @endif
                    <p @class(['text-sm', 'font-semibold text-bahaya' => $lewat, 'text-redup' => ! $lewat])>
                        Jatuh tempo {{ $satu->jatuh_tempo->format('d/m/Y') }}
                        @if ($satu->status === \App\Enums\Keuangan\StatusTagihan::Sebagian)
                            · terbayar {{ \App\Support\Rupiah::format($satu->terbayar) }} dari {{ \App\Support\Rupiah::format($satu->nominal) }}
                        @endif
                    </p>
                </div>
                <div class="flex max-w-full shrink-0 flex-col items-end gap-1">
                    <span class="angka font-semibold text-tinta">{{ \App\Support\Rupiah::format($belumLunas ? $satu->sisa() : $satu->nominal) }}</span>
                    @if ($satu->getAttribute('bukti_menunggu'))
                        <x-label-status warna="peringatan">Menunggu verifikasi</x-label-status>
                    @else
                        <x-label-status :warna="$warna($satu->status->warna())">{{ $satu->status->label() }}</x-label-status>
                    @endif
                </div>
                @if ($belumLunas && ! $satu->getAttribute('bukti_menunggu'))
                    <div class="w-full">
                        <a href="{{ route('portal.tagihan.unggah', ['tagihan' => $satu->slug]) }}" class="transisi-warna inline-flex min-h-11 items-center gap-1 rounded-kontrol px-2 text-sm font-semibold text-utama-teks hover:bg-utama-muda">
                            Bayar Tagihan Ini
                            <x-heroicon-o-chevron-right class="size-4" aria-hidden="true" />
                        </a>
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
@endif
