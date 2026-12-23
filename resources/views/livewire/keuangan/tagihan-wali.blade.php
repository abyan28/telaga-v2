<div class="space-y-5">
    @if ($terpilih === null && $punyaPendaftaran)
        <x-keadaan.kosong judul="Belum ada tagihan murid" keterangan="Biaya pendaftaran PPDB dan pembayarannya ada di menu PPDB.">
            <x-tombol :href="route('portal.pendaftaran')">Buka PPDB</x-tombol>
        </x-keadaan.kosong>
    @elseif ($terpilih === null)
        <x-keadaan.kosong judul="Belum ada anak yang tertaut" keterangan="Akun Anda belum ditautkan ke data anak. Hubungi sekolah agar anak Anda ditautkan." />
    @else
        <section class="rounded-kartu border border-garis bg-permukaan p-5" aria-labelledby="judul-ringkasan" data-kartu="ringkasan-tagihan">
            <h2 id="judul-ringkasan" class="text-sm font-semibold text-redup">Sisa Tagihan {{ $namaAnak }}</h2>
            @if ($ringkasan['jumlah'] === 0)
                <p class="mt-1 text-2xl font-bold text-tinta">Semua tagihan lunas</p>
                <p class="mt-1 text-sm text-redup">Tidak ada tagihan yang perlu dibayar untuk {{ $terpilih['nama'] }}.</p>
            @else
                <p class="angka mt-1 text-3xl font-bold text-tinta">{{ \App\Support\Rupiah::format($ringkasan['sisa']) }}</p>
                <p class="mt-1 text-sm text-redup">{{ $ringkasan['jumlah'] }} tagihan belum lunas.</p>
                @if ($ringkasan['tunggakan'] > 0)
                    <p class="mt-2 inline-flex items-center gap-1.5 rounded-label bg-peringatan-muda px-3 py-1.5 text-sm font-semibold text-peringatan-teks ring-1 ring-peringatan-teks/30" data-tunggakan>
                        <x-heroicon-o-exclamation-triangle class="size-4 shrink-0" aria-hidden="true" />
                        Tunggakan {{ \App\Support\Rupiah::format($ringkasan['tunggakan']) }} sudah lewat jatuh tempo
                    </p>
                @endif
                <div>
                    <x-tombol :href="route('portal.tagihan.unggah')" class="mt-4 w-full sm:w-auto">
                        <x-heroicon-o-arrow-up-tray class="size-5" aria-hidden="true" />
                        Unggah Bukti Transfer
                    </x-tombol>
                </div>
            @endif
        </section>

        <section aria-labelledby="judul-tagihan" class="space-y-3">
            <h2 id="judul-tagihan" class="font-semibold text-tinta">Daftar Tagihan</h2>
            <div role="tablist" aria-label="Saring tagihan" class="-mx-4 flex gap-1.5 overflow-x-auto px-4 pb-1 lg:mx-0 lg:px-0" data-tab-tagihan>
                @foreach (\App\Livewire\Keuangan\TagihanWali::TAB as $kunci => $nama)
                    <button
                        type="button"
                        role="tab"
                        wire:click="bukaTab('{{ $kunci }}')"
                        aria-selected="{{ $tab === $kunci ? 'true' : 'false' }}"
                        data-tab="{{ $kunci }}"
                        @class([
                            'telaga-tekan inline-flex min-h-11 shrink-0 items-center gap-2 rounded-full border px-4 text-sm font-semibold',
                            'border-utama bg-utama-muda text-utama-teks' => $tab === $kunci,
                            'border-garis bg-permukaan text-redup hover:bg-permukaan-2 hover:text-tinta' => $tab !== $kunci,
                        ])
                    >
                        {{ $nama }}
                        <span class="angka rounded-full bg-permukaan-2 px-2 py-0.5 text-xs text-tinta">{{ $jumlahTab[$kunci] }}</span>
                    </button>
                @endforeach
            </div>
            <div role="tabpanel">
                <x-portal.tabel-tagihan :tagihan="$tagihanTab" :kosong="$tab === 'semua' ? 'Tagihan '.$terpilih['nama'].' akan tampil di sini.' : 'Tidak ada tagihan di tab ini.'" />
            </div>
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
