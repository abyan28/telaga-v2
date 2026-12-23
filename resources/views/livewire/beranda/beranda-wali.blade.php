<div class="space-y-4">
    <x-sambutan :nama="$sapaan" :pesan="false" ringkas />

    @if ($calon)
        {{-- Calon wali belum punya anak berstatus Aktif: Beranda berisi kartu Pendaftaran dan pengumuman bila ada. --}}
        <div class="space-y-4 lg:max-w-3xl">
            @if ($pengumuman->isNotEmpty())
                @include('livewire.beranda.pengumuman-terbaru')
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
        </div>
    @elseif ($terpilih === null)
        <x-keadaan.kosong judul="Belum ada anak yang tertaut" keterangan="Akun Anda belum ditautkan ke data anak. Hubungi sekolah agar anak Anda ditautkan." />
    @else
        {{-- Ponsel: satu kolom berurutan (order). Mulai 1024 px: kiri tagihan dan pengumuman, kanan grid, data tambahan, dan pendaftaran. --}}
        <div class="flex flex-col gap-4 lg:grid lg:grid-cols-12 lg:items-start lg:gap-5">
            <div class="contents lg:col-span-7 lg:flex lg:flex-col lg:gap-4">
                <div class="order-1 lg:order-none">
                    @if ($ringkasan['jumlah'] > 0)
                        <x-kartu-lengkung aria-labelledby="judul-tagihan-beranda" data-kartu="tagihan">
                            <h2 id="judul-tagihan-beranda" class="text-sm font-semibold text-redup">Tagihan {{ $namaAnak }} Belum Dibayar</h2>
                            <p class="angka mt-1 text-3xl font-bold">{{ \App\Support\Rupiah::format($ringkasan['sisa']) }}</p>
                            <p class="mt-1 text-sm text-redup">{{ $ringkasan['jumlah'] }} tagihan</p>
                            @if ($ringkasan['tunggakan'] > 0)
                                <p class="mt-2 inline-flex items-center gap-1.5 rounded-label bg-peringatan-muda px-3 py-1.5 text-sm font-semibold text-peringatan-teks ring-1 ring-peringatan-teks/30" data-tunggakan>
                                    <x-heroicon-o-exclamation-triangle class="size-4 shrink-0" aria-hidden="true" />
                                    {{ \App\Support\Rupiah::format($ringkasan['tunggakan']) }} lewat jatuh tempo
                                </p>
                            @endif
                            <div class="mt-4 flex flex-col gap-2 sm:flex-row sm:justify-center">
                                <x-tombol :href="route('portal.tagihan.unggah')">
                                    <x-heroicon-o-arrow-up-tray class="size-5" aria-hidden="true" />
                                    Unggah Bukti Transfer
                                </x-tombol>
                                <x-tombol jenis="kedua" :href="route('portal.tagihan')">Lihat Tagihan</x-tombol>
                            </div>
                        </x-kartu-lengkung>
                    @else
                        <x-kartu data-kartu="tagihan">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <h2 class="font-semibold text-tinta">Semua tagihan {{ $namaAnak }} lunas</h2>
                                    <p class="text-sm text-redup">Tidak ada tagihan yang perlu dibayar.</p>
                                </div>
                                <x-tombol jenis="teks" :href="route('portal.tagihan')">Riwayat</x-tombol>
                            </div>
                        </x-kartu>
                    @endif
                </div>

                <div class="order-3 lg:order-none">
                    @include('livewire.beranda.pengumuman-terbaru')
                </div>
            </div>

            <div class="contents lg:col-span-5 lg:flex lg:flex-col lg:gap-4">
                <div class="order-2 grid grid-cols-2 gap-3 lg:order-none" data-grid="ringkasan">
                    <a href="{{ route('portal.absensi') }}" data-kartu="kehadiran" class="transisi-warna telaga-tekan block rounded-kartu border border-garis bg-permukaan p-4 hover:bg-permukaan-2">
                        <span class="flex items-center gap-2 text-sm font-semibold text-redup">
                            <x-heroicon-o-calendar-days class="size-5 shrink-0" aria-hidden="true" />
                            Kehadiran {{ today()->translatedFormat('F') }}
                        </span>
                        @if ($kehadiran['hariEfektif'] === 0)
                            <span class="mt-2 block text-sm text-redup">Belum ada hari sekolah bulan ini.</span>
                        @else
                            <span class="angka mt-2 block text-xl font-bold text-tinta" data-hitungan="hadir">{{ $kehadiran['hitungan']['hadir'] }} dari {{ $kehadiran['hariEfektif'] }} hari</span>
                            @php
                                $rincian = collect(['sakit' => 'sakit', 'izin' => 'izin', 'alpa' => 'alpa', 'belum' => 'belum diisi'])
                                    ->filter(fn (string $nama, string $kunci): bool => $kehadiran['hitungan'][$kunci] > 0)
                                    ->map(fn (string $nama, string $kunci): string => $kehadiran['hitungan'][$kunci].' '.$nama)
                                    ->implode(', ');
                            @endphp
                            @if ($rincian !== '')
                                <span class="mt-1 block text-xs text-redup" data-rincian>{{ $rincian }}</span>
                            @endif
                        @endif
                    </a>

                    <a href="{{ route('portal.tabungan') }}" data-kartu="tabungan" class="transisi-warna telaga-tekan block rounded-kartu border border-garis bg-permukaan p-4 hover:bg-permukaan-2">
                        <span class="flex items-center gap-2 text-sm font-semibold text-redup">
                            <x-heroicon-o-wallet class="size-5 shrink-0" aria-hidden="true" />
                            Saldo Tabungan
                        </span>
                        <span class="angka mt-2 block text-xl font-bold text-tinta">{{ \App\Support\Rupiah::format((int) $saldo) }}</span>
                    </a>

                    <a href="{{ route('portal.rapor') }}" data-kartu="rapor" class="transisi-warna telaga-tekan block rounded-kartu border border-garis bg-permukaan p-4 hover:bg-permukaan-2">
                        <span class="flex items-center gap-2 text-sm font-semibold text-redup">
                            <x-heroicon-o-document-text class="size-5 shrink-0" aria-hidden="true" />
                            Rapor
                        </span>
                        @if ($rapor)
                            <span class="mt-2 block font-bold text-tinta">Semester {{ $rapor->semester->jenis->label() }}</span>
                            <span class="block text-xs text-redup">{{ $rapor->semester->tahunAjaran->nama }}, sudah terbit</span>
                        @else
                            <span class="mt-2 block font-bold text-tinta">Belum terbit</span>
                            <span class="block text-xs text-redup">Rapor muncul setelah dibagikan</span>
                        @endif
                    </a>

                    <a href="{{ route('portal.pengumuman') }}" data-kartu="pengumuman-ringkas" class="transisi-warna telaga-tekan block rounded-kartu border border-garis bg-permukaan p-4 hover:bg-permukaan-2">
                        <span class="flex items-center gap-2 text-sm font-semibold text-redup">
                            <x-heroicon-o-megaphone class="size-5 shrink-0" aria-hidden="true" />
                            Pengumuman
                        </span>
                        <span class="angka mt-2 block text-xl font-bold text-tinta">{{ $pengumumanBelumDibaca }}</span>
                        <span class="block text-xs text-redup">{{ $pengumumanBelumDibaca > 0 ? 'belum dibaca' : 'semua sudah dibaca' }}</span>
                    </a>
                </div>

                @if ($perluDataTambahan->isNotEmpty())
                    <div class="order-4 space-y-4 lg:order-none">
                @foreach ($perluDataTambahan as $anak)
                    <x-kartu class="border-peringatan-teks" wire:key="data-tambahan-{{ $anak->id }}" role="status">
                        <p class="font-semibold text-tinta">Lengkapi data tambahan {{ $anak->nama_lengkap }}</p>
                        <p class="mt-1 text-sm text-redup">Sekolah memerlukan data tempat tinggal dan lokasi rumah untuk pelaporan ke EMIS. Bukan syarat menjadi murid aktif.</p>
                        <x-tombol :href="route('portal.data-tambahan', $anak)" class="mt-3">Lengkapi Data</x-tombol>
                    </x-kartu>
                @endforeach
                    </div>
                @endif

                @if ($pendaftaran->isNotEmpty())
                    <div class="order-5 lg:order-none">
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
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
