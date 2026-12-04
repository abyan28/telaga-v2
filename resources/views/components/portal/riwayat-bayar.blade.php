@props(['riwayat'])
{{-- Riwayat pembayaran portal wali (spec 3.9, 4.6): status, alasan tolak, kuitansi, dan bukti transfer. --}}
@php
    $warna = fn (string $w): string => match ($w) { 'danger' => 'bahaya', 'warning' => 'peringatan', 'success' => 'sukses', default => 'netral' };
@endphp
@if ($riwayat === [])
    <x-keadaan.kosong judul="Belum ada pembayaran" keterangan="Bukti transfer yang Anda unggah dan pembayaran di sekolah akan tampil di sini." />
@else
    <ul class="divide-y divide-garis overflow-hidden rounded-kartu border border-garis bg-permukaan">
        @foreach ($riwayat as $baris)
            @php($p = $baris['pembayaran'])
            <li wire:key="pembayaran-{{ $p->id }}" class="space-y-2 px-4 py-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="angka font-semibold text-tinta">{{ \App\Support\Rupiah::format($p->jumlah) }}</p>
                        <p class="text-sm text-redup">{{ $p->tanggal_bayar->format('d/m/Y') }} · {{ $p->cara->label() }}@if ($p->nomor_kuitansi) · {{ $p->nomor_kuitansi }}@endif</p>
                    </div>
                    <x-label-status :warna="$warna($p->status->warna())" class="shrink-0">{{ $p->status->label() }}</x-label-status>
                </div>
                <p class="text-sm text-tinta">{{ implode(', ', $baris['tagihan']) }}</p>
                @if ($p->status === \App\Enums\Keuangan\StatusPembayaran::Ditolak && filled($p->alasan_tolak))
                    <p class="rounded-kontrol bg-bahaya-muda px-3 py-2 text-sm text-bahaya">Alasan ditolak: {{ $p->alasan_tolak }}</p>
                @endif
                @if ($baris['kuitansi'] || $baris['bukti'])
                    <div class="flex flex-wrap gap-2">
                        @if ($baris['kuitansi'])
                            <x-tombol jenis="kedua" :href="$baris['kuitansi']" target="_blank" rel="noopener">
                                <x-heroicon-o-document-text class="size-5" aria-hidden="true" />
                                Lihat Kuitansi
                            </x-tombol>
                        @endif
                        @if ($baris['bukti'])
                            <x-tombol jenis="teks" :href="$baris['bukti']" target="_blank" rel="noopener">
                                <x-heroicon-o-photo class="size-5" aria-hidden="true" />
                                Lihat Bukti
                            </x-tombol>
                        @endif
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
@endif
