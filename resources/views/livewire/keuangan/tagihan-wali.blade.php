@php
    $warna = fn (string $w): string => match ($w) { 'danger' => 'bahaya', 'warning' => 'peringatan', 'success' => 'sukses', default => 'netral' };
@endphp
<div class="space-y-5">
    @if ($terpilih === null)
        <x-keadaan.kosong judul="Belum ada anak yang tertaut" keterangan="Akun Anda belum ditautkan ke data anak. Hubungi sekolah agar anak Anda ditautkan." />
    @else
        <x-pemilih-anak :anak="$daftarAnak" :terpilih="$terpilih['id']" />

        <section class="rounded-kartu border border-garis bg-permukaan p-5" aria-labelledby="judul-ringkasan">
            <h2 id="judul-ringkasan" class="text-sm font-semibold text-redup">Sisa Tagihan</h2>
            @if ($ringkasan['jumlah'] === 0)
                <p class="mt-1 text-2xl font-bold text-tinta">Semua tagihan lunas</p>
                <p class="mt-1 text-sm text-redup">Tidak ada tagihan yang perlu dibayar untuk {{ $terpilih['nama'] }}.</p>
            @else
                <p class="angka mt-1 text-3xl font-bold text-tinta">{{ \App\Support\Rupiah::format($ringkasan['sisa']) }}</p>
                <p class="mt-1 text-sm text-redup">
                    {{ $ringkasan['jumlah'] }} tagihan belum lunas.
                    @if ($ringkasan['tunggakan'] > 0)
                        <span class="font-semibold text-bahaya">Tunggakan {{ \App\Support\Rupiah::format($ringkasan['tunggakan']) }}</span> sudah lewat jatuh tempo.
                    @endif
                </p>
                <x-tombol :href="route('portal.tagihan.unggah')" class="mt-4 w-full sm:w-auto">
                    <x-heroicon-o-arrow-up-tray class="size-5" aria-hidden="true" />
                    Unggah Bukti Transfer
                </x-tombol>
            @endif
        </section>

        <section aria-labelledby="judul-tagihan" class="space-y-2">
            <h2 id="judul-tagihan" class="font-semibold text-tinta">Daftar Tagihan</h2>
            @if ($tagihan->isEmpty())
                <x-keadaan.kosong judul="Belum ada tagihan" keterangan="Tagihan {{ $terpilih['nama'] }} akan tampil di sini." />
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
                                <p @class(['text-sm', 'font-semibold text-bahaya' => $lewat, 'text-redup' => ! $lewat])>
                                    Jatuh tempo {{ $satu->jatuh_tempo->format('d/m/Y') }}
                                    @if ($satu->status === \App\Enums\Keuangan\StatusTagihan::Sebagian)
                                        · terbayar {{ \App\Support\Rupiah::format($satu->terbayar) }} dari {{ \App\Support\Rupiah::format($satu->nominal) }}
                                    @endif
                                </p>
                            </div>
                            <div class="flex shrink-0 flex-col items-end gap-1">
                                <span class="angka font-semibold text-tinta">{{ \App\Support\Rupiah::format($belumLunas ? $satu->sisa() : $satu->nominal) }}</span>
                                @if ($satu->getAttribute('bukti_menunggu'))
                                    <x-label-status warna="peringatan">Menunggu verifikasi</x-label-status>
                                @else
                                    <x-label-status :warna="$warna($satu->status->warna())">{{ $satu->status->label() }}</x-label-status>
                                @endif
                            </div>
                            @if ($belumLunas && ! $satu->getAttribute('bukti_menunggu'))
                                <div class="w-full">
                                    <a href="{{ route('portal.tagihan.unggah', ['tagihan' => $satu->id]) }}" class="transisi-warna inline-flex min-h-11 items-center gap-1 rounded-kontrol px-2 text-sm font-semibold text-utama-teks hover:bg-utama-muda">
                                        Bayar Tagihan Ini
                                        <x-heroicon-o-chevron-right class="size-4" aria-hidden="true" />
                                    </a>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section aria-labelledby="judul-riwayat" class="space-y-2">
            <h2 id="judul-riwayat" class="font-semibold text-tinta">Riwayat Pembayaran</h2>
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
        </section>
    @endif
</div>
