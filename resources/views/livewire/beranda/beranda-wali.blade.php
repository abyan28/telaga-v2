<div class="space-y-4">
    @if ($terpilih === null)
        <x-keadaan.kosong judul="Belum ada anak yang tertaut" keterangan="Akun Anda belum ditautkan ke data anak. Hubungi sekolah agar anak Anda ditautkan." />
    @else
        <x-pemilih-anak :anak="$daftarAnak" :terpilih="$terpilih['id']" />

        @if ($ringkasan['jumlah'] > 0)
            <x-kartu-lengkung aria-labelledby="judul-tagihan-beranda">
                <h2 id="judul-tagihan-beranda" class="text-sm font-semibold text-redup">Tagihan Belum Dibayar</h2>
                <p class="angka mt-1 text-3xl font-bold">{{ \App\Support\Rupiah::format($ringkasan['sisa']) }}</p>
                <p class="mt-1 text-sm text-redup">
                    {{ $ringkasan['jumlah'] }} tagihan.
                    @if ($ringkasan['tunggakan'] > 0)
                        <span class="font-semibold text-bahaya">{{ \App\Support\Rupiah::format($ringkasan['tunggakan']) }} sudah lewat jatuh tempo.</span>
                    @endif
                </p>
                <div class="mt-4 flex flex-col gap-2 sm:flex-row sm:justify-center">
                    <x-tombol :href="route('portal.tagihan.unggah')">
                        <x-heroicon-o-arrow-up-tray class="size-5" aria-hidden="true" />
                        Unggah Bukti Transfer
                    </x-tombol>
                    <x-tombol jenis="kedua" :href="route('portal.tagihan')">Lihat Tagihan</x-tombol>
                </div>
            </x-kartu-lengkung>
        @else
            <x-kartu>
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="font-semibold text-tinta">Semua tagihan lunas</h2>
                        <p class="text-sm text-redup">Tidak ada tagihan yang perlu dibayar.</p>
                    </div>
                    <x-tombol jenis="teks" :href="route('portal.tagihan')">Riwayat</x-tombol>
                </div>
            </x-kartu>
        @endif

        <a href="{{ route('portal.tabungan') }}" class="transisi-warna flex min-h-16 items-center justify-between gap-3 rounded-kartu border border-garis bg-permukaan p-5 hover:bg-permukaan-2">
            <span>
                <span class="block text-sm font-semibold text-redup">Saldo Tabungan</span>
                <span class="angka block text-xl font-bold text-tinta">{{ \App\Support\Rupiah::format((int) $saldo) }}</span>
            </span>
            <x-heroicon-o-chevron-right class="size-5 shrink-0 text-redup" aria-hidden="true" />
        </a>

        @if ($murid)
            <x-kartu judul="Data Anak">
                <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                    <div class="col-span-2">
                        <dt class="text-redup">Nama lengkap</dt>
                        <dd class="font-semibold text-tinta">{{ $murid->nama_lengkap }}</dd>
                    </div>
                    <div>
                        <dt class="text-redup">Nama panggilan</dt>
                        <dd class="font-medium text-tinta">{{ $murid->nama_panggilan ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-redup">Kelas</dt>
                        <dd class="font-medium text-tinta">{{ $terpilih['kelas'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-redup">NIS</dt>
                        <dd class="font-medium text-tinta">{{ $murid->nis ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-redup">Jenis kelamin</dt>
                        <dd class="font-medium text-tinta">{{ $murid->jenis_kelamin->label() }}</dd>
                    </div>
                    <div>
                        <dt class="text-redup">Status</dt>
                        <dd class="font-medium text-tinta">{{ $murid->status->label() }}</dd>
                    </div>
                </dl>
            </x-kartu>
        @endif
    @endif
</div>
