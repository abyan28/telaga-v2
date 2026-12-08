<div class="space-y-4">
    @foreach ($perluDataTambahan as $anak)
        <x-kartu class="border-peringatan-teks" wire:key="data-tambahan-{{ $anak->id }}" role="status">
            <p class="font-semibold text-tinta">Lengkapi data tambahan {{ $anak->nama_lengkap }}</p>
            <p class="mt-1 text-sm text-redup">Sekolah memerlukan data tempat tinggal dan lokasi rumah untuk pelaporan ke EMIS. Bukan syarat menjadi murid aktif.</p>
            <x-tombol :href="route('portal.data-tambahan', $anak)" class="mt-3">Lengkapi Data</x-tombol>
        </x-kartu>
    @endforeach

    @if ($pengumuman->isNotEmpty())
        <x-kartu judul="Pengumuman{{ $pengumumanBelumDibaca > 0 ? ' ('.$pengumumanBelumDibaca.' belum dibaca)' : '' }}" data-kartu="pengumuman">
            <ul class="-mx-2 divide-y divide-garis">
                @foreach ($pengumuman as $item)
                    <li wire:key="beranda-pengumuman-{{ $item->id }}">
                        <a href="{{ route('portal.pengumuman.detail', $item->id) }}" class="transisi-warna flex min-h-14 items-center justify-between gap-3 rounded-kontrol px-2 py-2 hover:bg-permukaan-2">
                            <span class="min-w-0">
                                <span class="block font-medium text-tinta">{{ $item->judul }}</span>
                                <span class="block text-sm text-redup">{{ $item->terbit_pada->format('d/m/Y') }}</span>
                            </span>
                            <span class="flex shrink-0 items-center gap-2">
                                @if ($item->dibaca_pada === null)
                                    <x-label-status warna="sukses">Baru</x-label-status>
                                @endif
                                @if ($item->diperbarui_pada)
                                    <x-label-status warna="peringatan">Diperbarui</x-label-status>
                                @endif
                                <x-heroicon-o-chevron-right class="size-5 text-redup" aria-hidden="true" />
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <a href="{{ route('portal.pengumuman') }}" class="transisi-warna -mx-2 mt-2 inline-flex min-h-11 items-center rounded-kontrol px-2 text-sm font-semibold text-utama-teks hover:bg-utama-muda">Lihat Semua Pengumuman</a>
        </x-kartu>
    @endif

    @if ($calon || $pendaftaran->isNotEmpty())
        <x-kartu judul="{{ $calon ? 'Pendaftaran' : 'Pendaftaran PPDB' }}">
            @if ($pendaftaran->isEmpty())
                <p class="text-sm text-redup">{{ $periodeDibuka ? 'Belum ada pendaftaran. Daftarkan anak Anda lewat formulir PPDB.' : 'Belum ada pendaftaran. Pendaftaran PPDB belum dibuka.' }}</p>
                @if ($periodeDibuka)
                    <x-tombol :href="route('ppdb.formulir.baru')" class="mt-3">
                        <x-heroicon-o-plus class="size-5" aria-hidden="true" />
                        Daftarkan Anak
                    </x-tombol>
                @endif
            @else
                <ul class="-mx-2 divide-y divide-garis">
                    @foreach ($pendaftaran->take(3) as $item)
                        <li wire:key="beranda-pendaftaran-{{ $item->id }}">
                            <a href="{{ route('portal.pendaftaran.rincian', $item) }}" class="transisi-warna flex min-h-14 items-center justify-between gap-3 rounded-kontrol px-2 py-2 hover:bg-permukaan-2">
                                <span class="min-w-0">
                                    <span class="block font-medium text-tinta">{{ $item->nama_lengkap }}</span>
                                    <span class="block text-sm text-redup">{{ $item->periode->nama() }}</span>
                                </span>
                                <span class="flex shrink-0 items-center gap-2">
                                    <x-label-status :warna="match ($item->status->warna()) { 'success' => 'sukses', 'warning' => 'peringatan', 'danger' => 'bahaya', default => 'netral' }">
                                        {{ $item->status->label() }}
                                    </x-label-status>
                                    <x-heroicon-o-chevron-right class="size-5 text-redup" aria-hidden="true" />
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
                {{-- Bukan x-tombol: padding px-2 dan -mx-2 seperti butir daftar di atas, agar tulisannya sejajar dengan nama anak. --}}
                <a href="{{ route('portal.pendaftaran') }}" class="transisi-warna -mx-2 mt-2 inline-flex min-h-11 items-center rounded-kontrol px-2 text-sm font-semibold text-utama-teks hover:bg-utama-muda">Lihat Semua Pendaftaran</a>
            @endif
        </x-kartu>
    @endif

    @if ($calon)
        {{-- Calon wali belum punya anak berstatus Aktif:Beranda hanya berisi kartu Pendaftaran. --}}
    @elseif ($terpilih === null)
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

        <a href="{{ route('portal.absensi') }}" data-kartu="kehadiran" class="transisi-warna block rounded-kartu border border-garis bg-permukaan p-5 hover:bg-permukaan-2">
            <span class="flex items-center justify-between gap-3">
                <span class="text-sm font-semibold text-redup">Kehadiran {{ today()->translatedFormat('F Y') }}</span>
                <x-heroicon-o-chevron-right class="size-5 shrink-0 text-redup" aria-hidden="true" />
            </span>
            @if ($kehadiran['hariEfektif'] === 0)
                <span class="mt-1 block text-sm text-redup">Belum ada hari sekolah bulan ini.</span>
            @else
                <span class="mt-2 grid grid-cols-5 gap-2 text-center">
                    @foreach (['hadir' => 'Hadir', 'sakit' => 'Sakit', 'izin' => 'Izin', 'alpa' => 'Alpa', 'belum' => 'Belum'] as $kunci => $nama)
                        <span>
                            <span class="angka block text-xl font-bold text-tinta" data-hitungan="{{ $kunci }}">{{ $kehadiran['hitungan'][$kunci] }}</span>
                            <span class="block text-xs text-redup">{{ $nama }}</span>
                        </span>
                    @endforeach
                </span>
            @endif
        </a>

        @if ($rapor)
            <a href="{{ route('portal.rapor') }}" data-kartu="rapor" class="transisi-warna flex min-h-16 items-center justify-between gap-3 rounded-kartu border border-garis bg-permukaan p-5 hover:bg-permukaan-2">
                <span>
                    <span class="block text-sm font-semibold text-redup">Rapor Terbit</span>
                    <span class="block font-semibold text-tinta">Semester {{ $rapor->semester->jenis->label() }} {{ $rapor->semester->tahunAjaran->nama }}</span>
                </span>
                <x-heroicon-o-chevron-right class="size-5 shrink-0 text-redup" aria-hidden="true" />
            </a>
        @endif

        @if ($murid)
            <x-kartu judul="Data Anak">
                <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                    <div class="col-span-2">
                        <dt class="text-redup">Nama lengkap</dt>
                        <dd class="font-semibold text-tinta">{{ $murid->nama_lengkap }}</dd>
                    </div>
                    <div class="col-span-2">
                        <dt class="text-redup">NIS</dt>
                        <dd class="font-medium text-tinta">{{ $murid->nis ?? '-' }}</dd>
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
                        <dt class="text-redup">Jenis kelamin</dt>
                        <dd class="font-medium text-tinta">{{ $murid->jenis_kelamin->label() }}</dd>
                    </div>
                    <div>
                        <dt class="text-redup">Status</dt>
                        <dd class="font-medium text-tinta">{{ $murid->status->label() }}</dd>
                    </div>
                </dl>
                @can('isiDataTambahan', $murid)
                    <x-tombol jenis="kedua" :href="route('portal.data-tambahan', $murid)" class="mt-4">Data Tambahan Anak</x-tombol>
                @endcan
            </x-kartu>
        @endif
    @endif
</div>
