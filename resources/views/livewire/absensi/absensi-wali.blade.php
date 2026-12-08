@php
    $warnaStatus = fn (string $status): string => match ($status) {
        'sakit', 'diajukan' => 'peringatan',
        'diterima' => 'sukses',
        'alpa', 'ditolak' => 'bahaya',
        default => 'netral',
    };
@endphp
<div class="space-y-5" x-data="{ idBatal: null }">
    @if ($terpilih === null)
        <x-keadaan.kosong judul="Belum ada anak yang tertaut" keterangan="Akun Anda belum ditautkan ke data anak. Hubungi sekolah agar anak Anda ditautkan." />
    @else
        <x-pemilih-anak :anak="$daftarAnak" :terpilih="$terpilih['id']" />

        <section class="transisi-warna space-y-3" aria-labelledby="judul-rekap" wire:loading.class="opacity-60 pointer-events-none" wire:target="bulanSebelumnya,bulanBerikutnya">
            <div class="flex items-center justify-between gap-2">
                <button type="button" wire:click="bulanSebelumnya" @disabled(! $adaSebelumnya) aria-label="Bulan sebelumnya"
                    class="transisi-warna inline-flex size-11 items-center justify-center rounded-kontrol border border-garis bg-permukaan hover:bg-permukaan-2 disabled:cursor-not-allowed disabled:opacity-40">
                    <x-heroicon-o-chevron-left class="size-5" aria-hidden="true" />
                </button>
                <h2 id="judul-rekap" class="text-center font-semibold text-tinta" data-bulan="{{ $bulanTampil->format('Y-m') }}">Kehadiran {{ $bulanTampil->translatedFormat('F Y') }}</h2>
                <button type="button" wire:click="bulanBerikutnya" @disabled(! $adaBerikutnya) aria-label="Bulan berikutnya"
                    class="transisi-warna inline-flex size-11 items-center justify-center rounded-kontrol border border-garis bg-permukaan hover:bg-permukaan-2 disabled:cursor-not-allowed disabled:opacity-40">
                    <x-heroicon-o-chevron-right class="size-5" aria-hidden="true" />
                </button>
            </div>

            @if ($rekap['hariEfektif'] === 0)
                <x-keadaan.kosong judul="Belum ada hari sekolah" keterangan="Bulan ini belum punya hari sekolah untuk {{ $terpilih['nama'] }}." />
            @else
                <dl class="grid grid-cols-5 gap-2 text-center" data-rekap="bulan">
                    @foreach (['hadir' => 'Hadir', 'sakit' => 'Sakit', 'izin' => 'Izin', 'alpa' => 'Alpa', 'belum' => 'Belum diisi'] as $kunci => $nama)
                        <div class="rounded-kartu border border-garis bg-permukaan px-1 py-3">
                            <dd class="angka text-xl font-bold text-tinta" data-hitungan="{{ $kunci }}">{{ $rekap['hitungan'][$kunci] }}</dd>
                            <dt class="text-xs text-redup">{{ $nama }}</dt>
                        </div>
                    @endforeach
                </dl>
                <p class="text-sm text-redup">{{ $rekap['hariEfektif'] }} hari sekolah. Hari yang belum diisi guru tidak dihitung hadir.</p>

                @if ($rekap['tidakHadir'] !== [])
                    <ul class="divide-y divide-garis overflow-hidden rounded-kartu border border-garis bg-permukaan" data-daftar="tidak-hadir">
                        @foreach ($rekap['tidakHadir'] as $baris)
                            <li wire:key="tidak-hadir-{{ $baris['tanggal']->toDateString() }}" class="flex items-start justify-between gap-3 px-4 py-3">
                                <div class="min-w-0">
                                    <p class="font-medium text-tinta">{{ $baris['tanggal']->translatedFormat('l, d/m/Y') }}</p>
                                    @if ($baris['keterangan'])
                                        <p class="text-sm text-redup">{{ $baris['keterangan'] }}</p>
                                    @endif
                                </div>
                                <x-label-status :warna="$warnaStatus($baris['status']->value)" class="shrink-0">{{ $baris['status']->label() }}</x-label-status>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="rounded-kartu border border-garis bg-permukaan px-4 py-3 text-sm text-redup">Tidak ada hari tidak hadir yang tercatat bulan ini.</p>
                @endif
            @endif
        </section>

        <section class="space-y-3" aria-labelledby="judul-pengajuan">
            <div class="flex items-center justify-between gap-3">
                <h2 id="judul-pengajuan" class="font-semibold text-tinta">Pengajuan Izin dan Sakit</h2>
            </div>

            @if ($bolehMengajukan)
                <x-tombol :href="route('portal.absensi.ajukan')" class="w-full">
                    <x-heroicon-o-plus class="size-5" aria-hidden="true" />
                    Ajukan Izin atau Sakit
                </x-tombol>
            @endif

            @if ($pengajuan->isEmpty())
                <x-keadaan.kosong judul="Belum ada pengajuan" keterangan="Pengajuan izin atau sakit untuk {{ $terpilih['nama'] }} akan tampil di sini." />
            @else
                <ul class="divide-y divide-garis overflow-hidden rounded-kartu border border-garis bg-permukaan" data-daftar="pengajuan">
                    @foreach ($pengajuan as $item)
                        <li wire:key="pengajuan-{{ $item->id }}" class="space-y-2 px-4 py-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-medium text-tinta">
                                        {{ $item->jenis->label() }}
                                        {{ $item->tanggal_mulai->equalTo($item->tanggal_selesai) ? $item->tanggal_mulai->format('d/m/Y') : $item->tanggal_mulai->format('d/m/Y').' - '.$item->tanggal_selesai->format('d/m/Y') }}
                                    </p>
                                    <p class="text-sm text-redup">{{ $item->keterangan }}</p>
                                </div>
                                <x-label-status :warna="$warnaStatus($item->status->value)" class="shrink-0">{{ $item->status->label() }}</x-label-status>
                            </div>
                            @if ($item->status === \App\Enums\Absensi\StatusPengajuanIzin::Ditolak && $item->alasan_tolak)
                                <p class="rounded-kontrol bg-bahaya-muda px-3 py-2 text-sm text-bahaya">Alasan ditolak: {{ $item->alasan_tolak }}</p>
                            @endif
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($item->lampiran)
                                    <a href="{{ route('berkas', ['jenis' => 'lampiran-izin', 'id' => $item->id]) }}" target="_blank" rel="noopener"
                                        class="transisi-warna inline-flex min-h-11 items-center gap-1 rounded-kontrol px-2 text-sm font-semibold text-utama-teks hover:bg-utama-muda">
                                        <x-heroicon-o-paper-clip class="size-4" aria-hidden="true" />
                                        Lihat Lampiran
                                    </a>
                                @endif
                                @if ($item->status === \App\Enums\Absensi\StatusPengajuanIzin::Diajukan)
                                    <x-tombol jenis="kedua" x-on:click="idBatal = {{ $item->id }}; $dispatch('buka-dialog', 'batal-pengajuan')">Batalkan</x-tombol>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        @if ($grafikKehadiran)
            <x-portal.grafik-tahunan wire:key="grafik-hadir-{{ $terpilih['id'] }}" judul="Kehadiran per Bulan" :grafik="$grafikKehadiran" :saringan="$saringanTahun" keterangan="Persen hadir dari hari yang sudah diisi guru." />
        @endif
    @endif

    <x-dialog id="batal-pengajuan" judul="Batalkan pengajuan ini?">
        Pengajuan yang dibatalkan tidak diproses wali kelas. Anda dapat membuat pengajuan baru.
        <x-slot:aksi>
            <x-tombol jenis="kedua" x-on:click="$dispatch('tutup-dialog', 'batal-pengajuan')">Tidak</x-tombol>
            <x-tombol jenis="bahaya" wire:click="batalkan(idBatal)" x-on:click="$dispatch('tutup-dialog', 'batal-pengajuan')" target="batalkan" teks-memuat="Membatalkan...">Batalkan Pengajuan</x-tombol>
        </x-slot:aksi>
    </x-dialog>
</div>
