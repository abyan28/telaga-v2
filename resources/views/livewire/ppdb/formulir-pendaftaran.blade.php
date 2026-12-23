@php
    use App\Enums\Kesiswaan\Agama;
    use App\Enums\Kesiswaan\Disabilitas;
    use App\Enums\Kesiswaan\JenisKelamin;
    use App\Enums\Kesiswaan\KebutuhanKhusus;
    use App\Enums\Kesiswaan\Kewarganegaraan;
    use App\Enums\Kesiswaan\PekerjaanOrangTua;
    use App\Enums\Kesiswaan\PendidikanOrangTua;
    use App\Enums\Kesiswaan\PenghasilanOrangTua;
    use App\Enums\Kesiswaan\RiwayatBelajar;
    use App\Enums\Kesiswaan\StatusOrangTua;
    use App\Enums\Kesiswaan\UkuranBaju;
    use App\Enums\Ppdb\StatusDokumen;
    use App\Livewire\Ppdb\FormulirPendaftaran;

    $warnaLabel = fn (string $warna): string => match ($warna) { 'success' => 'sukses', 'warning' => 'peringatan', 'danger' => 'bahaya', default => 'netral' };
    $hariIni = today()->toDateString();
@endphp

{{--
    Wali pemilik formulir memakai kerangka portal (Task 14.28): bilah atas yang sama dengan halaman portal lain, pil lompat
    bagian, bilah Simpan Draf dan Kirim yang menempel, serta dialog tiga pilihan saat meninggalkan isian yang belum
    disimpan. Staf yang mengisi atas nama wali atau membetulkan tetap melihat tampilan lama.
--}}
<div
    @class(['mx-auto space-y-5', 'max-w-3xl' => ! $pakaiPortal, 'max-w-4xl' => $pakaiPortal])
    @if ($pakaiPortal && $dapatDiubah && ! $betulkan)
        x-data="{
            kotor: false,
            tujuan: null,
            init() {
                // Respons yang memindahkan halaman (kirim, hapus draf, simpan lalu lanjut) tidak boleh memicu peringatan peramban.
                $wire.$interceptMessage(({ onSuccess }) => {
                    onSuccess(({ payload }) => { if (payload.effects.redirect) this.kotor = false });
                });
            },
            tandai(e) { if (e.target.type !== 'file') this.kotor = true },
            cegat(e) {
                if (! this.kotor || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
                const a = e.target.closest('a[href]');
                if (! a || a.target === '_blank' || a.hasAttribute('download') || a.getAttribute('href').startsWith('#')) return;
                const url = new URL(a.href, location.href);
                if (url.origin !== location.origin || (url.pathname === location.pathname && url.search === location.search)) return;
                e.preventDefault();
                e.stopImmediatePropagation();
                this.tujuan = url.pathname + url.search + url.hash;
                $dispatch('buka-dialog', 'tinggalkan-formulir');
            },
            tinggalkan() { this.kotor = false; window.location.href = this.tujuan },
        }"
        x-on:input="tandai($event)"
        x-on:change="tandai($event)"
        x-on:click.window.capture="cegat($event)"
        x-on:beforeunload.window="if (kotor) { $event.preventDefault(); $event.returnValue = '' }"
        x-on:formulir-tersimpan.window="kotor = false"
    @endif
>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <a href="{{ $halamanKembali }}" class="transisi-warna inline-flex min-h-11 items-center gap-1 rounded-kontrol pr-3 text-sm font-semibold text-utama-teks hover:bg-utama-muda">
            <x-heroicon-o-chevron-left class="size-4" aria-hidden="true" />
            {{ $atasNama ? 'Kembali ke Periksa Pendaftaran' : 'Kembali ke Daftar Pendaftaran' }}
        </a>
        @if ($pakaiPortal && $dapatDiubah && ! $betulkan)
            <span x-show="kotor" x-cloak class="rounded-label bg-peringatan-muda px-2.5 py-1 text-xs font-bold text-peringatan-teks" role="status" data-belum-disimpan>Perubahan belum disimpan</span>
        @endif
    </div>

    @if ($betulkan)
        <p class="rounded-kontrol bg-utama-muda px-3 py-2 text-sm font-medium text-utama-teks" role="status">
            Perubahan langsung tersimpan tanpa mengubah dokumen dan status pendaftaran. Wali akan menerima notifikasi portal berisi bagian yang diperbaiki beserta alasannya.
        </p>
    @elseif ($atasNama)
        <p class="rounded-kontrol bg-utama-muda px-3 py-2 text-sm font-medium text-utama-teks" role="status">
            Anda mengisi formulir ini atas nama {{ $atasNama->nama }} ({{ $atasNama->email }}). Wali juga dapat melengkapinya dari akunnya.
        </p>
    @endif

    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            @if ($pakaiPortal)
                <h2 class="text-2xl font-bold text-tinta">Formulir Pendaftaran</h2>
            @else
                <h1 class="text-2xl font-bold text-tinta">Formulir Pendaftaran</h1>
            @endif
            <p class="mt-1 text-sm text-redup">
                {{ $periode?->nama() }}
                @if ($pendaftaran?->nomor)
                    · Nomor {{ $pendaftaran->nomor }}
                @endif
                @if ($pendaftaran)
                    · {{ $pendaftaran->tingkat->nama }}
                @endif
            </p>
        </div>

        @if ($pendaftaran)
            <x-label-status :warna="$warnaLabel($pendaftaran->status->warna())">{{ $pendaftaran->status->label() }}</x-label-status>
        @endif
    </div>

    @if ($catatanPerbaikan)
        <x-kartu class="border-peringatan-teks">
            <p class="font-semibold text-tinta">Catatan perbaikan dari sekolah</p>
            <p class="mt-1 text-sm text-redup">{{ $catatanPerbaikan }}</p>
        </x-kartu>
    @endif

    @if ($dapatDiubah && $masukDaftarTunggu)
        <p class="rounded-kontrol bg-peringatan-muda px-3 py-2 text-sm font-medium text-peringatan-teks" role="status">
            Kuota sudah penuh. Formulir yang dikirim sekarang masuk daftar tunggu dan diproses jika ada kursi yang kosong.
        </p>
    @endif

    @if ($dapatDiubah && $pesanTunggakan)
        <p class="rounded-kontrol bg-peringatan-muda px-3 py-2 text-sm font-medium text-peringatan-teks" role="status">
            {{ $pesanTunggakan }} Draf tetap dapat disimpan.
        </p>
    @endif

    @if ($dapatDiubah && ! $betulkan)
        <p class="text-sm text-redup">
            Isian bertanda <span class="text-bahaya">*</span> wajib diisi sebelum formulir dikirim. Draf boleh disimpan walau belum lengkap.
            Kelompok tujuan diusulkan dari usia anak. {{ $syaratUsia }}
        </p>
    @endif

    @if ($pakaiPortal)
        {{-- Pil lompat bagian: tautan jangkar biasa, tidak memuat ulang halaman. --}}
        <nav aria-label="Lompat ke bagian formulir" class="-mx-4 flex gap-2 overflow-x-auto px-4 py-1 lg:mx-0 lg:flex-wrap lg:overflow-visible lg:px-0" data-pil-bagian>
            @foreach ($bagianFormulir as $kunci => $nama)
                <a href="#bagian-{{ $kunci }}" class="telaga-tekan inline-flex min-h-11 shrink-0 items-center rounded-full border border-garis bg-permukaan px-4 text-sm font-semibold text-redup hover:bg-permukaan-2 hover:text-tinta">{{ $nama }}</a>
            @endforeach
        </nav>
    @endif

    @error('formulir')
        <p class="rounded-kontrol bg-bahaya-muda px-3 py-2 text-sm font-medium text-bahaya" role="alert">{{ $message }}</p>
    @enderror

    <form wire:submit="{{ $betulkan ? 'simpanPembetulan' : 'kirim' }}" class="space-y-5">
        <fieldset @disabled(! $dapatDiubah) class="space-y-5">
            <x-kartu id="bagian-identitas" class="scroll-mt-24" judul="A. Identitas Anak">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-isian nama="isian.nama_lengkap" label="Nama Lengkap" wire:model="isian.nama_lengkap" :panjang-max="100" wajib class="sm:col-span-2" />
                    <x-isian nama="isian.nama_panggilan" label="Nama Panggilan" wire:model="isian.nama_panggilan" :panjang-max="50" wajib />
                    <x-isian.nik nama="isian.nik" label="NIK Anak" wire:model.live.blur="isian.nik" wajib />

                    @if ($peringatanNik)
                        <p class="rounded-kontrol bg-peringatan-muda px-3 py-2 text-sm font-medium text-peringatan-teks sm:col-span-2" role="status">{{ $peringatanNik }}</p>
                    @endif

                    <x-isian.nik nama="isian.no_kk" label="Nomor KK" wire:model="isian.no_kk" wajib petunjuk="Tepat 16 digit angka, sesuai kartu keluarga." />

                    <x-isian.pilihan nama="isian.jenis_kelamin" label="Jenis Kelamin" wire:model="isian.jenis_kelamin" kosong="Pilih jenis kelamin" wajib>
                        @foreach (JenisKelamin::cases() as $pilihan)
                            <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                        @endforeach
                    </x-isian.pilihan>

                    <x-isian.pilihan nama="isian.agama" label="Agama" wire:model="isian.agama" kosong="Pilih agama" wajib>
                        @foreach (Agama::cases() as $pilihan)
                            <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                        @endforeach
                    </x-isian.pilihan>

                    <x-isian nama="isian.tempat_lahir" label="Tempat Lahir" wire:model="isian.tempat_lahir" data-saran-kota :panjang-max="100" wajib petunjuk="Ketik lalu pilih kota atau kabupaten. Jika tidak ada, tulis sendiri." />
                    <x-isian nama="isian.tanggal_lahir" label="Tanggal Lahir" jenis="date" wire:model.live.blur="isian.tanggal_lahir" :max="$hariIni" wajib />

                    <x-isian.pilihan nama="isian.anak_ke" label="Anak ke" wire:model="isian.anak_ke" kosong="Pilih urutan" wajib batas-dari="isian-isian-jumlah_saudara" pesan-batas="Anak Ke paling besar :maks, karena jumlah saudara kandung :dasar.">
                        @foreach (range(1, 15) as $angka)
                            <option value="{{ $angka }}">{{ $angka }}</option>
                        @endforeach
                    </x-isian.pilihan>

                    <x-isian.pilihan nama="isian.jumlah_saudara" label="Jumlah Saudara Kandung" wire:model="isian.jumlah_saudara" kosong="Pilih jumlah" wajib petunjuk="Tidak termasuk anak ini.">
                        @foreach (range(0, 15) as $angka)
                            <option value="{{ $angka }}">{{ $angka }}</option>
                        @endforeach
                    </x-isian.pilihan>

                    <x-isian.pilihan nama="isian.kewarganegaraan" label="Kewarganegaraan" wire:model="isian.kewarganegaraan" kosong="Pilih kewarganegaraan" wajib>
                        @foreach (Kewarganegaraan::cases() as $pilihan)
                            <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                        @endforeach
                    </x-isian.pilihan>

                    <fieldset class="sm:col-span-2">
                        <legend class="mb-1.5 text-sm font-semibold text-tinta">
                            Bahasa Sehari-hari <span class="text-bahaya" aria-hidden="true">*</span><span class="sr-only">(wajib diisi)</span>
                        </legend>
                        <div class="flex flex-wrap gap-x-5 gap-y-1">
                            @foreach ([...FormulirPendaftaran::BAHASA, FormulirPendaftaran::LAINNYA] as $pilihan)
                                <label class="flex min-h-11 cursor-pointer items-center gap-2 text-sm text-tinta">
                                    <input type="checkbox" value="{{ $pilihan }}" wire:model.live="bahasa" class="size-5 rounded border-garis text-utama focus:ring-2 focus:ring-utama-teks/40">
                                    {{ $pilihan }}
                                </label>
                            @endforeach
                        </div>
                        @if (in_array(FormulirPendaftaran::LAINNYA, $bahasa, true))
                            <x-isian nama="bahasaLainnya" label="Bahasa Lainnya" wire:model="bahasaLainnya" :panjang-max="50" class="mt-2" />
                        @endif
                        <x-isian.galat id="isian-bahasa" :pesan="$errors->first('isian.bahasa_sehari_hari')" />
                    </fieldset>

                    <x-isian nama="isian.riwayat_penyakit" label="Kelainan Jasmani atau Penyakit yang Pernah Dialami" wire:model="isian.riwayat_penyakit" :panjang-max="255" petunjuk="Kosongkan jika tidak ada." class="sm:col-span-2" />
                </div>
            </x-kartu>

            <x-kartu id="bagian-alamat" class="scroll-mt-24" judul="Alamat Anak">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-isian nama="isian.alamat_jalan" label="Jalan, Perumahan, Blok, atau Nomor Rumah" wire:model="isian.alamat_jalan" autocomplete="address-line1" :panjang-max="255" wajib class="sm:col-span-2" />
                    <x-isian nama="isian.alamat_rt" label="RT" wire:model="isian.alamat_rt" wajib angka :panjang-max="3" />
                    <x-isian nama="isian.alamat_rw" label="RW" wire:model="isian.alamat_rw" wajib angka :panjang-max="3" />

                    <x-isian.pilihan nama="provinsi" label="Provinsi" wire:model.live="provinsi" kosong="Pilih provinsi">
                        @foreach ($pilihanProvinsi as $kode => $nama)
                            <option value="{{ $kode }}">{{ $nama }}</option>
                        @endforeach
                    </x-isian.pilihan>

                    <x-isian.pilihan nama="kabupaten" label="Kabupaten/Kota" wire:model.live="kabupaten" kosong="Pilih kabupaten/kota" :disabled="$provinsi === ''">
                        @foreach ($pilihanKabupaten as $kode => $nama)
                            <option value="{{ $kode }}">{{ $nama }}</option>
                        @endforeach
                    </x-isian.pilihan>

                    <x-isian.pilihan nama="kecamatan" label="Kecamatan" wire:model.live="kecamatan" kosong="Pilih kecamatan" :disabled="$kabupaten === ''">
                        @foreach ($pilihanKecamatan as $kode => $nama)
                            <option value="{{ $kode }}">{{ $nama }}</option>
                        @endforeach
                    </x-isian.pilihan>

                    <x-isian.pilihan nama="isian.kode_wilayah" label="Desa/Kelurahan" wire:model.live="isian.kode_wilayah" kosong="Pilih desa/kelurahan" :disabled="$kecamatan === ''" wajib>
                        @foreach ($pilihanDesa as $kode => $nama)
                            <option value="{{ $kode }}">{{ $nama }}</option>
                        @endforeach
                    </x-isian.pilihan>

                    <x-isian nama="isian.kode_pos" label="Kode Pos" wire:model="isian.kode_pos" angka :panjang-min="5" :panjang-max="5" petunjuk="Terisi otomatis saat desa dipilih, dan boleh diubah." />
                </div>
            </x-kartu>

            @foreach (['ayah' => ['B', 'Ayah'], 'ibu' => ['C', 'Ibu']] as $orangTua => [$huruf, $sebutan])
                @php
                    $status = $isian["{$orangTua}_status"] ?? '';
                    $hidup = $status === StatusOrangTua::Hidup->value;
                    $alamatSama = $orangTua === 'ayah' ? $ayahAlamatSama : $ibuAlamatSama;
                @endphp
                <x-kartu id="bagian-{{ $orangTua }}" class="scroll-mt-24" :judul="$huruf.'. Identitas '.$sebutan" wire:key="kartu-{{ $orangTua }}">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-isian.pilihan nama="isian.{{ $orangTua }}_status" label="Keadaan {{ $sebutan }}" wire:model.live="isian.{{ $orangTua }}_status" kosong="Pilih keadaan" wajib>
                            @foreach (StatusOrangTua::cases() as $pilihan)
                                <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                            @endforeach
                        </x-isian.pilihan>

                        @if ($hidup || $status === StatusOrangTua::Meninggal->value)
                            <x-isian nama="isian.{{ $orangTua }}_nama" label="Nama {{ $sebutan }}" wire:model="isian.{{ $orangTua }}_nama" :panjang-max="100" wajib />
                        @endif

                        @if ($hidup)
                            <x-isian.nik nama="isian.{{ $orangTua }}_nik" label="NIK {{ $sebutan }}" wire:model="isian.{{ $orangTua }}_nik" wajib petunjuk="Tepat 16 digit angka." />
                            <x-isian nama="isian.{{ $orangTua }}_tempat_lahir" label="Tempat Lahir" wire:model="isian.{{ $orangTua }}_tempat_lahir" data-saran-kota :panjang-max="100" wajib />
                            <x-isian nama="isian.{{ $orangTua }}_tanggal_lahir" label="Tanggal Lahir" jenis="date" wire:model="isian.{{ $orangTua }}_tanggal_lahir" :max="$hariIni" wajib />

                            <x-isian.pilihan nama="isian.{{ $orangTua }}_agama" label="Agama" wire:model="isian.{{ $orangTua }}_agama" kosong="Pilih agama" wajib>
                                @foreach (Agama::cases() as $pilihan)
                                    <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                                @endforeach
                            </x-isian.pilihan>

                            <x-isian.pilihan nama="isian.{{ $orangTua }}_pendidikan" label="Pendidikan Terakhir" wire:model="isian.{{ $orangTua }}_pendidikan" kosong="Pilih pendidikan" wajib>
                                @foreach (PendidikanOrangTua::cases() as $pilihan)
                                    <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                                @endforeach
                            </x-isian.pilihan>

                            <x-isian.pilihan nama="isian.{{ $orangTua }}_pekerjaan" label="Pekerjaan" wire:model.live="isian.{{ $orangTua }}_pekerjaan" kosong="Pilih pekerjaan" wajib>
                                @foreach (PekerjaanOrangTua::cases() as $pilihan)
                                    <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                                @endforeach
                            </x-isian.pilihan>

                            @if (($isian["{$orangTua}_pekerjaan"] ?? '') === PekerjaanOrangTua::Lainnya->value)
                                <x-isian nama="isian.{{ $orangTua }}_pekerjaan_lainnya" label="Pekerjaan Lainnya" wire:model="isian.{{ $orangTua }}_pekerjaan_lainnya" :panjang-max="100" wajib />
                            @endif

                            <x-isian.pilihan nama="isian.{{ $orangTua }}_penghasilan" label="Penghasilan per Bulan" wire:model="isian.{{ $orangTua }}_penghasilan" kosong="Pilih penghasilan" wajib>
                                @foreach (PenghasilanOrangTua::cases() as $pilihan)
                                    <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                                @endforeach
                            </x-isian.pilihan>

                            <x-isian.no-hp nama="isian.{{ $orangTua }}_no_hp" label="Nomor HP {{ $sebutan }}" wire:model="isian.{{ $orangTua }}_no_hp" wajib />

                            <label class="flex min-h-11 cursor-pointer items-center gap-2 text-sm text-tinta sm:col-span-2">
                                <input type="checkbox" wire:model.live="{{ $orangTua }}AlamatSama" class="size-5 rounded border-garis text-utama focus:ring-2 focus:ring-utama-teks/40">
                                Alamat {{ strtolower($sebutan) }} sama dengan alamat anak
                            </label>

                            @if (! $alamatSama)
                                <x-isian nama="isian.{{ $orangTua }}_alamat" label="Alamat {{ $sebutan }}" wire:model="isian.{{ $orangTua }}_alamat" :panjang-max="255" wajib class="sm:col-span-2" />
                            @endif
                        @endif
                    </div>
                </x-kartu>
            @endforeach

            @if (\App\Actions\Kesiswaan\AturanIsianMurid::perluWali($isian))
                <x-kartu id="bagian-wali" class="scroll-mt-24" judul="Wali" wire:key="kartu-wali">
                    <p class="mb-4 text-sm text-redup">Diisi karena ayah dan ibu tidak ada. Data wali lengkap diisi setelah pendaftaran diterima.</p>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-isian nama="isian.wali_nama" label="Nama Wali" wire:model="isian.wali_nama" :panjang-max="100" wajib />
                        <x-isian.no-hp nama="isian.wali_no_hp" label="Nomor HP Wali" wire:model="isian.wali_no_hp" wajib />
                    </div>
                </x-kartu>
            @endif

            <x-kartu id="bagian-keterangan" class="scroll-mt-24" judul="D. Keterangan Lain">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-isian.pilihan nama="isian.sudah_mengaji" label="Sudah Mengaji" wire:model.live="isian.sudah_mengaji" kosong="Pilih jawaban" wajib>
                        <option value="1">Sudah</option>
                        <option value="0">Belum</option>
                    </x-isian.pilihan>

                    @if (($isian['sudah_mengaji'] ?? '') === '1')
                        <x-isian nama="isian.tempat_mengaji" label="Tempat Mengaji" wire:model="isian.tempat_mengaji" :panjang-max="100" wajib />

                        <x-isian.pilihan nama="metode" label="Metode Mengaji" wire:model.live="metode" kosong="Pilih metode" wajib>
                            @foreach ([...FormulirPendaftaran::METODE, FormulirPendaftaran::LAINNYA] as $pilihan)
                                <option value="{{ $pilihan }}">{{ $pilihan }}</option>
                            @endforeach
                        </x-isian.pilihan>

                        @if ($metode === FormulirPendaftaran::LAINNYA)
                            <x-isian nama="metodeLainnya" label="Metode Lainnya" wire:model="metodeLainnya" :panjang-max="100" wajib />
                        @endif

                        <x-isian.pilihan nama="isian.jilid_mengaji" label="Jilid" wire:model="isian.jilid_mengaji" kosong="Pilih jilid" wajib>
                            @foreach (FormulirPendaftaran::JILID as $pilihan)
                                <option value="{{ $pilihan }}">{{ $pilihan }}</option>
                            @endforeach
                        </x-isian.pilihan>
                    @endif

                    <x-isian.pilihan nama="isian.riwayat_belajar" label="Sudah Pernah Belajar di" wire:model.live="isian.riwayat_belajar" kosong="Pilih jawaban" wajib>
                        @foreach (RiwayatBelajar::cases() as $pilihan)
                            <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                        @endforeach
                    </x-isian.pilihan>

                    @if (in_array($isian['riwayat_belajar'] ?? '', [RiwayatBelajar::Paud->value, RiwayatBelajar::Les->value], true))
                        <x-isian nama="isian.tempat_belajar" label="Nama PAUD atau Tempat Les" wire:model="isian.tempat_belajar" :panjang-max="100" wajib />
                    @endif

                    <x-isian.pilihan nama="isian.ukuran_baju" label="Ukuran Baju" wire:model="isian.ukuran_baju" kosong="Pilih ukuran" wajib>
                        @foreach (UkuranBaju::cases() as $pilihan)
                            <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                        @endforeach
                    </x-isian.pilihan>

                    <x-isian.pilihan nama="isian.kebutuhan_khusus" label="Kebutuhan Khusus" wire:model="isian.kebutuhan_khusus" petunjuk="Biarkan Tidak Ada jika anak tidak memiliki kebutuhan khusus.">
                        @foreach (KebutuhanKhusus::cases() as $pilihan)
                            <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                        @endforeach
                    </x-isian.pilihan>

                    <x-isian.pilihan nama="isian.disabilitas" label="Disabilitas" wire:model="isian.disabilitas" petunjuk="Biarkan Tidak Ada jika anak tidak memiliki disabilitas.">
                        @foreach (Disabilitas::cases() as $pilihan)
                            <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                        @endforeach
                    </x-isian.pilihan>
                </div>
            </x-kartu>
        </fieldset>

        @unless ($betulkan)
        <x-kartu id="bagian-dokumen" class="scroll-mt-24" judul="E. Dokumen">
            @if ($pendaftaran === null)
                <p class="text-sm text-redup">Isi nama anak, lalu tekan Simpan Draf untuk mulai mengunggah dokumen.</p>
            @else
                <ul class="space-y-5">
                    @foreach ($periode->dokumenWajib as $jenis)
                        @php
                            $ada = $dokumen->get($jenis->id);
                            $foto = FormulirPendaftaran::fotoAnak($jenis);
                        @endphp
                        <li wire:key="dokumen-{{ $jenis->id }}" class="space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="font-semibold text-tinta">{{ $jenis->nama }} <span class="text-bahaya" aria-hidden="true">*</span><span class="sr-only">(wajib)</span></p>
                                @if ($ada)
                                    <x-label-status :warna="match ($ada->status) { StatusDokumen::Diterima => 'sukses', StatusDokumen::Ditolak => 'bahaya', default => 'netral' }">
                                        {{ $ada->status === StatusDokumen::Menunggu ? 'Terunggah, menunggu pemeriksaan' : $ada->status->label() }}
                                    </x-label-status>
                                @endif
                            </div>

                            @if ($ada)
                                <a href="{{ route('berkas', ['jenis' => 'dokumen-pendaftaran', 'id' => $ada->slug]) }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center gap-1 text-sm font-semibold text-utama-teks hover:underline">
                                    <x-heroicon-o-document-text class="size-4" aria-hidden="true" />
                                    {{ $ada->nama_berkas_asli }}
                                </a>
                                @if ($ada->status === StatusDokumen::Ditolak)
                                    <p class="text-sm text-bahaya">{{ filled($ada->catatan) ? 'Alasan ditolak: '.$ada->catatan : 'Sekolah meminta berkas ini diunggah ulang.' }}</p>
                                @endif
                            @endif

                            @if ($dapatDiubah && $ada?->status !== StatusDokumen::Diterima)
                                <x-unggah-berkas
                                    nama="unggahan.{{ $jenis->id }}"
                                    :label="$ada ? 'Ganti berkas' : 'Pilih berkas'"
                                    wire:model="unggahan.{{ $jenis->id }}"
                                    :accept="$foto ? 'image/jpeg,image/png,image/webp' : 'image/jpeg,image/png,image/webp,application/pdf'"
                                    :format-teks="$foto ? 'JPG, PNG, atau WebP' : 'JPG, PNG, WebP, atau PDF'"
                                    :batas-mb="5"
                                />
                                <p wire:loading wire:target="unggahan.{{ $jenis->id }}" class="text-sm text-redup" role="status">Mengunggah...</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif

            @error('dokumen')
                <p class="mt-3 rounded-kontrol bg-bahaya-muda px-3 py-2 text-sm font-medium text-bahaya" role="alert">{{ $message }}</p>
            @enderror
        </x-kartu>
        @endunless

        @if ($betulkan)
            <x-kartu judul="Alasan Pembetulan">
                <x-isian nama="alasan" label="Alasan" wire:model="alasan" :panjang-max="255" wajib petunjuk="Contoh: NIK salah ketik, sudah dicocokkan dengan kartu keluarga. Alasan dikirim ke wali lewat notifikasi portal." />
            </x-kartu>

            @error('formulir')
                <p class="rounded-kontrol bg-bahaya-muda px-3 py-2 text-sm font-medium text-bahaya" role="alert">{{ $message }}</p>
            @enderror

            <div class="flex flex-wrap items-center justify-end gap-2">
                <x-tombol jenis="kedua" :href="$halamanKembali">Batal</x-tombol>
                <x-tombol type="submit" target="simpanPembetulan" teks-memuat="Menyimpan...">Simpan Pembetulan</x-tombol>
            </div>
        @elseif ($dapatDiubah)
            {{-- Portal: bilah menempel di atas menu bawah (ponsel) atau di dasar kartu isi (PC), jadi tidak tertutup. --}}
            <div @class([
                'flex flex-wrap items-center justify-end gap-2',
                'sticky bottom-[calc(4rem+env(safe-area-inset-bottom))] z-30 -mx-4 border-t border-garis bg-permukaan/95 px-4 py-3 backdrop-blur lg:bottom-2.5 lg:mx-0 lg:rounded-kartu lg:border' => $pakaiPortal,
            ]) @if ($pakaiPortal) data-bilah-aksi @endif>
                @if ($dapatDihapus)
                    <x-tombol jenis="teks" x-on:click="$dispatch('buka-dialog', 'hapus-draf')" class="mr-auto">Hapus Draf</x-tombol>
                @endif
                <x-tombol jenis="kedua" wire:click="simpanDraf" target="simpanDraf" teks-memuat="Menyimpan...">Simpan Draf</x-tombol>
                <x-tombol type="submit" target="kirim" teks-memuat="Mengirim...">{{ $masukDaftarTunggu ? 'Kirim ke Daftar Tunggu' : 'Kirim Formulir' }}</x-tombol>
            </div>
        @endif
    </form>

    @if ($pakaiPortal && $dapatDiubah && ! $betulkan)
        <x-dialog id="tinggalkan-formulir" judul="Isian belum disimpan">
            Perubahan di formulir ini belum disimpan. Simpan sebagai draf dulu agar isian tidak hilang.
            <x-slot:aksi>
                <x-tombol jenis="kedua" x-on:click="$dispatch('tutup-dialog', 'tinggalkan-formulir')">Tetap di Sini</x-tombol>
                <x-tombol jenis="bahaya" x-on:click="tinggalkan()">Tinggalkan Tanpa Menyimpan</x-tombol>
                <x-tombol x-on:click="await $wire.simpanDrafLalu(tujuan); $dispatch('tutup-dialog', 'tinggalkan-formulir')" target="simpanDrafLalu" teks-memuat="Menyimpan...">Simpan Draf dan Lanjutkan</x-tombol>
            </x-slot:aksi>
        </x-dialog>
    @endif

    @if ($dapatDihapus)
        <x-dialog id="hapus-draf" judul="Hapus draf ini?">
            Draf formulir {{ $pendaftaran->nama_lengkap }} beserta dokumennya akan dihapus dan tidak dapat dikembalikan.
            <x-slot:aksi>
                <x-tombol jenis="kedua" x-on:click="$dispatch('tutup-dialog', 'hapus-draf')">Batal</x-tombol>
                <x-tombol jenis="bahaya" wire:click="hapus" target="hapus" teks-memuat="Menghapus...">Hapus Draf</x-tombol>
            </x-slot:aksi>
        </x-dialog>
    @endif
</div>
