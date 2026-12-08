<div class="space-y-5">
    @if ($terpilih === null && $punyaPendaftaran)
        <x-keadaan.kosong judul="Belum ada tagihan murid" keterangan="Biaya pendaftaran PPDB dan pembayarannya ada di menu Pendaftaran.">
            <x-tombol :href="route('portal.pendaftaran')">Buka Pendaftaran</x-tombol>
        </x-keadaan.kosong>
    @elseif ($terpilih === null)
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
            <x-portal.daftar-tagihan :tagihan="$tagihan" :kosong="'Tagihan '.$terpilih['nama'].' akan tampil di sini.'" />
        </section>

        @if ($grafikTagihan)
            <x-portal.grafik-tahunan wire:key="grafik-tagihan-{{ $terpilih['id'] }}" judul="Tagihan per Bulan" :grafik="$grafikTagihan" :saringan="$saringanTahun" keterangan="SPP menurut bulannya, tagihan lain menurut bulan jatuh tempo." />
        @endif

        <section aria-labelledby="judul-riwayat" class="space-y-2">
            <h2 id="judul-riwayat" class="font-semibold text-tinta">Riwayat Pembayaran</h2>
            <x-portal.riwayat-bayar :riwayat="$riwayat" />
        </section>
    @endif
</div>
