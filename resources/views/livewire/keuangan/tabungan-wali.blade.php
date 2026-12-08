<div class="space-y-5">
    @if ($terpilih === null)
        <x-keadaan.kosong judul="Belum ada anak yang tertaut" keterangan="Akun Anda belum ditautkan ke data anak. Hubungi sekolah agar anak Anda ditautkan." />
    @else
        <x-pemilih-anak :anak="$daftarAnak" :terpilih="$terpilih['id']" />

        <section class="rounded-kartu border border-garis bg-permukaan p-5" aria-labelledby="judul-saldo">
            <h2 id="judul-saldo" class="text-sm font-semibold text-redup">Saldo Tabungan</h2>
            <p class="angka mt-1 text-3xl font-bold text-tinta">{{ \App\Support\Rupiah::format($saldo) }}</p>
            <p class="mt-1 text-sm text-redup">Setoran tampil setelah diterima Bendahara.</p>
        </section>

        @if ($grafikTabungan)
            <x-portal.grafik-tahunan wire:key="grafik-tabungan-{{ $terpilih['id'] }}" judul="Saldo per Bulan" :grafik="$grafikTabungan" :saringan="$saringanTahun" keterangan="Saldo tabungan pada akhir setiap bulan." />
        @endif

        <section aria-labelledby="judul-mutasi" class="space-y-2">
            <h2 id="judul-mutasi" class="font-semibold text-tinta">Riwayat Tabungan</h2>
            @if ($mutasi === [])
                <x-keadaan.kosong judul="Belum ada riwayat" keterangan="Setoran dan penggunaan tabungan {{ $terpilih['nama'] }} akan tampil di sini." />
            @else
                <ul class="divide-y divide-garis overflow-hidden rounded-kartu border border-garis bg-permukaan">
                    @foreach ($mutasi as $i => $baris)
                        <li wire:key="mutasi-{{ $i }}" class="flex items-start justify-between gap-3 px-4 py-3">
                            <div class="min-w-0">
                                <p class="font-medium text-tinta">
                                    {{ $baris['jenis'] }}
                                    @if ($baris['keadaan'])
                                        <x-label-status class="ml-1 align-middle">{{ $baris['keadaan'] }}</x-label-status>
                                    @endif
                                </p>
                                <p class="text-sm text-redup">{{ $baris['tanggal'] }} · {{ $baris['keterangan'] }}</p>
                            </div>
                            <div class="shrink-0 text-right">
                                @if ($baris['masuk'] !== null)
                                    <p class="angka font-semibold text-sukses-teks">+{{ \App\Support\Rupiah::format($baris['masuk']) }}</p>
                                @else
                                    <p class="angka font-semibold text-tinta">−{{ \App\Support\Rupiah::format((int) $baris['keluar']) }}</p>
                                @endif
                                <p class="angka text-xs text-redup">Saldo {{ \App\Support\Rupiah::format($baris['saldo']) }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
                @if ($adaLagi)
                    <x-tombol jenis="kedua" wire:click="muatLagi" target="muatLagi" teks-memuat="Memuat..." class="w-full">Muat Lebih Banyak</x-tombol>
                @endif
            @endif
        </section>
    @endif
</div>
