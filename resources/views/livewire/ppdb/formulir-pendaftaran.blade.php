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

<div class="mx-auto max-w-3xl space-y-5">
    <a href="{{ $halamanKembali }}" class="transisi-warna inline-flex min-h-11 items-center gap-1 rounded-kontrol pr-3 text-sm font-semibold text-utama-teks hover:bg-utama-muda">
        <x-heroicon-o-chevron-left class="size-4" aria-hidden="true" />
        {{ $atasNama ? 'Kembali ke Periksa Pendaftaran' : 'Kembali ke Daftar Pendaftaran' }}
    </a>

    @if ($betulkan)
        <p class="rounded-kontrol bg-utama-muda px-3 py-2 text-sm font-medium text-utama-teks" role="status">
            Anda membetulkan isian formulir ini langsung. Dokumen dan status pendaftaran tidak berubah. Wali dikabari isian mana yang dibetulkan beserta alasannya, tanpa nilainya.
        </p>
    @elseif ($atasNama)
        <p class="rounded-kontrol bg-utama-muda px-3 py-2 text-sm font-medium text-utama-teks" role="status">
            Anda mengisi formulir ini atas nama {{ $atasNama->nama }} ({{ $atasNama->email }}). Wali juga dapat melengkapinya dari akunnya.
        </p>
    @endif

    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-tinta">Formulir Pendaftaran</h1>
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

    @error('formulir')
        <p class="rounded-kontrol bg-bahaya-muda px-3 py-2 text-sm font-medium text-bahaya" role="alert">{{ $message }}</p>
    @enderror

    <datalist id="daftar-tempat-lahir">
        @foreach ($tempatLahir as $tempat)
            <option value="{{ $tempat }}"></option>
        @endforeach
    </datalist>

    <form wire:submit="{{ $betulkan ? 'simpanPembetulan' : 'kirim' }}" class="space-y-5">
        <fieldset @disabled(! $dapatDiubah) class="space-y-5">
            <x-kartu judul="A. Identitas Anak">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-isian nama="isian.nama_lengkap" label="Nama lengkap" wire:model="isian.nama_lengkap" :panjang-max="100" wajib class="sm:col-span-2" />
                    <x-isian nama="isian.nama_panggilan" label="Nama panggilan" wire:model="isian.nama_panggilan" :panjang-max="50" wajib />
                    <x-isian.nik nama="isian.nik" label="NIK anak" wire:model.live.blur="isian.nik" wajib />

                    @if ($peringatanNik)
                        <p class="rounded-kontrol bg-peringatan-muda px-3 py-2 text-sm font-medium text-peringatan-teks sm:col-span-2" role="status">{{ $peringatanNik }}</p>
                    @endif

                    <x-isian.nik nama="isian.no_kk" label="Nomor KK" wire:model="isian.no_kk" petunjuk="Tepat 16 digit angka, sesuai kartu keluarga. Boleh dikosongkan." />

                    <x-isian.pilihan nama="isian.jenis_kelamin" label="Jenis kelamin" wire:model="isian.jenis_kelamin" kosong="Pilih jenis kelamin" wajib>
                        @foreach (JenisKelamin::cases() as $pilihan)
                            <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                        @endforeach
                    </x-isian.pilihan>

                    <x-isian.pilihan nama="isian.agama" label="Agama" wire:model="isian.agama" kosong="Pilih agama" wajib>
                        @foreach (Agama::cases() as $pilihan)
                            <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                        @endforeach
                    </x-isian.pilihan>

                    <x-isian nama="isian.tempat_lahir" label="Tempat lahir" wire:model="isian.tempat_lahir" list="daftar-tempat-lahir" :panjang-max="100" wajib petunjuk="Ketik lalu pilih kabupaten/kota. Jika tidak ada, tulis sendiri." />
                    <x-isian nama="isian.tanggal_lahir" label="Tanggal lahir" jenis="date" wire:model="isian.tanggal_lahir" :max="$hariIni" wajib />

                    <x-isian.pilihan nama="isian.anak_ke" label="Anak ke" wire:model="isian.anak_ke" kosong="Pilih urutan" wajib>
                        @foreach (range(1, 15) as $angka)
                            <option value="{{ $angka }}">{{ $angka }}</option>
                        @endforeach
                    </x-isian.pilihan>

                    <x-isian.pilihan nama="isian.jumlah_saudara" label="Jumlah saudara kandung" wire:model="isian.jumlah_saudara" kosong="Pilih jumlah" wajib>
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
                            Bahasa sehari-hari <span class="text-bahaya" aria-hidden="true">*</span><span class="sr-only">(wajib diisi)</span>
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
                            <x-isian nama="bahasaLainnya" label="Bahasa lainnya" wire:model="bahasaLainnya" :panjang-max="50" class="mt-2" />
                        @endif
                        <x-isian.galat id="isian-bahasa" :pesan="$errors->first('isian.bahasa_sehari_hari')" />
                    </fieldset>

                    <x-isian nama="isian.riwayat_penyakit" label="Kelainan jasmani atau penyakit yang pernah dialami" wire:model="isian.riwayat_penyakit" :panjang-max="255" petunjuk="Kosongkan jika tidak ada." class="sm:col-span-2" />
                </div>
            </x-kartu>

            <x-kartu judul="Alamat Anak">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-isian nama="isian.alamat_jalan" label="Jalan, perumahan, blok, atau nomor rumah" wire:model="isian.alamat_jalan" autocomplete="address-line1" :panjang-max="255" wajib class="sm:col-span-2" />
                    <x-isian nama="isian.alamat_rt" label="RT" wire:model="isian.alamat_rt" angka :panjang-max="3" />
                    <x-isian nama="isian.alamat_rw" label="RW" wire:model="isian.alamat_rw" angka :panjang-max="3" />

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

                    <x-isian nama="isian.kode_pos" label="Kode pos" wire:model="isian.kode_pos" angka :panjang-min="5" :panjang-max="5" petunjuk="Terisi otomatis saat desa dipilih, dan boleh diubah." />
                </div>
            </x-kartu>

            @foreach (['ayah' => ['B', 'Ayah'], 'ibu' => ['C', 'Ibu']] as $orangTua => [$huruf, $sebutan])
                @php
                    $status = $isian["{$orangTua}_status"] ?? '';
                    $hidup = $status === StatusOrangTua::Hidup->value;
                    $alamatSama = $orangTua === 'ayah' ? $ayahAlamatSama : $ibuAlamatSama;
                @endphp
                <x-kartu :judul="$huruf.'. Identitas '.$sebutan" wire:key="kartu-{{ $orangTua }}">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-isian.pilihan nama="isian.{{ $orangTua }}_status" label="Keadaan {{ strtolower($sebutan) }}" wire:model.live="isian.{{ $orangTua }}_status" kosong="Pilih keadaan" wajib>
                            @foreach (StatusOrangTua::cases() as $pilihan)
                                <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                            @endforeach
                        </x-isian.pilihan>

                        @if ($hidup || $status === StatusOrangTua::Meninggal->value)
                            <x-isian nama="isian.{{ $orangTua }}_nama" label="Nama {{ strtolower($sebutan) }}" wire:model="isian.{{ $orangTua }}_nama" :panjang-max="100" wajib />
                        @endif

                        @if ($hidup)
                            <x-isian.nik nama="isian.{{ $orangTua }}_nik" label="NIK {{ strtolower($sebutan) }}" wire:model="isian.{{ $orangTua }}_nik" petunjuk="Tepat 16 digit angka. Boleh dikosongkan." />
                            <x-isian nama="isian.{{ $orangTua }}_tempat_lahir" label="Tempat lahir" wire:model="isian.{{ $orangTua }}_tempat_lahir" list="daftar-tempat-lahir" :panjang-max="100" wajib />
                            <x-isian nama="isian.{{ $orangTua }}_tanggal_lahir" label="Tanggal lahir" jenis="date" wire:model="isian.{{ $orangTua }}_tanggal_lahir" :max="$hariIni" wajib />

                            <x-isian.pilihan nama="isian.{{ $orangTua }}_agama" label="Agama" wire:model="isian.{{ $orangTua }}_agama" kosong="Pilih agama" wajib>
                                @foreach (Agama::cases() as $pilihan)
                                    <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                                @endforeach
                            </x-isian.pilihan>

                            <x-isian.pilihan nama="isian.{{ $orangTua }}_pendidikan" label="Pendidikan terakhir" wire:model="isian.{{ $orangTua }}_pendidikan" kosong="Pilih pendidikan" wajib>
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
                                <x-isian nama="isian.{{ $orangTua }}_pekerjaan_lainnya" label="Pekerjaan lainnya" wire:model="isian.{{ $orangTua }}_pekerjaan_lainnya" :panjang-max="100" wajib />
                            @endif

                            <x-isian.pilihan nama="isian.{{ $orangTua }}_penghasilan" label="Penghasilan per bulan" wire:model="isian.{{ $orangTua }}_penghasilan" kosong="Pilih penghasilan" wajib>
                                @foreach (PenghasilanOrangTua::cases() as $pilihan)
                                    <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                                @endforeach
                            </x-isian.pilihan>

                            <x-isian.no-hp nama="isian.{{ $orangTua }}_no_hp" label="Nomor HP {{ strtolower($sebutan) }}" wire:model="isian.{{ $orangTua }}_no_hp" wajib />

                            <label class="flex min-h-11 cursor-pointer items-center gap-2 text-sm text-tinta sm:col-span-2">
                                <input type="checkbox" wire:model.live="{{ $orangTua }}AlamatSama" class="size-5 rounded border-garis text-utama focus:ring-2 focus:ring-utama-teks/40">
                                Alamat {{ strtolower($sebutan) }} sama dengan alamat anak
                            </label>

                            @if (! $alamatSama)
                                <x-isian nama="isian.{{ $orangTua }}_alamat" label="Alamat {{ strtolower($sebutan) }}" wire:model="isian.{{ $orangTua }}_alamat" :panjang-max="255" wajib class="sm:col-span-2" />
                            @endif
                        @endif
                    </div>
                </x-kartu>
            @endforeach

            <x-kartu judul="D. Keterangan Lain">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-isian.pilihan nama="isian.sudah_mengaji" label="Sudah mengaji" wire:model.live="isian.sudah_mengaji" kosong="Pilih jawaban" wajib>
                        <option value="1">Sudah</option>
                        <option value="0">Belum</option>
                    </x-isian.pilihan>

                    @if (($isian['sudah_mengaji'] ?? '') === '1')
                        <x-isian nama="isian.tempat_mengaji" label="Tempat mengaji" wire:model="isian.tempat_mengaji" :panjang-max="100" />

                        <x-isian.pilihan nama="metode" label="Metode mengaji" wire:model.live="metode" kosong="Pilih metode">
                            @foreach ([...FormulirPendaftaran::METODE, FormulirPendaftaran::LAINNYA] as $pilihan)
                                <option value="{{ $pilihan }}">{{ $pilihan }}</option>
                            @endforeach
                        </x-isian.pilihan>

                        @if ($metode === FormulirPendaftaran::LAINNYA)
                            <x-isian nama="metodeLainnya" label="Metode lainnya" wire:model="metodeLainnya" :panjang-max="100" />
                        @endif

                        <x-isian.pilihan nama="isian.jilid_mengaji" label="Jilid" wire:model="isian.jilid_mengaji" kosong="Pilih jilid">
                            @foreach (FormulirPendaftaran::JILID as $pilihan)
                                <option value="{{ $pilihan }}">{{ $pilihan }}</option>
                            @endforeach
                        </x-isian.pilihan>
                    @endif

                    <x-isian.pilihan nama="isian.riwayat_belajar" label="Sudah pernah belajar di" wire:model.live="isian.riwayat_belajar" kosong="Pilih jawaban" wajib>
                        @foreach (RiwayatBelajar::cases() as $pilihan)
                            <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                        @endforeach
                    </x-isian.pilihan>

                    @if (in_array($isian['riwayat_belajar'] ?? '', [RiwayatBelajar::Paud->value, RiwayatBelajar::Les->value], true))
                        <x-isian nama="isian.tempat_belajar" label="Nama PAUD atau tempat les" wire:model="isian.tempat_belajar" :panjang-max="100" />
                    @endif

                    <x-isian.pilihan nama="isian.ukuran_baju" label="Ukuran baju" wire:model="isian.ukuran_baju" kosong="Pilih ukuran" wajib>
                        @foreach (UkuranBaju::cases() as $pilihan)
                            <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                        @endforeach
                    </x-isian.pilihan>

                    <x-isian.pilihan nama="isian.kebutuhan_khusus" label="Kebutuhan khusus" wire:model="isian.kebutuhan_khusus" petunjuk="Biarkan Tidak Ada jika anak tidak memiliki kebutuhan khusus.">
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
        <x-kartu judul="E. Dokumen">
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
                                <a href="{{ route('berkas', ['jenis' => 'dokumen-pendaftaran', 'id' => $ada->id]) }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center gap-1 text-sm font-semibold text-utama-teks hover:underline">
                                    <x-heroicon-o-document-text class="size-4" aria-hidden="true" />
                                    {{ $ada->nama_berkas_asli }}
                                </a>
                                @if ($ada->status === StatusDokumen::Ditolak && $ada->catatan)
                                    <p class="text-sm text-bahaya">Alasan ditolak: {{ $ada->catatan }}</p>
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
                <x-isian nama="alasan" label="Alasan" wire:model="alasan" :panjang-max="255" wajib petunjuk="Contoh: NIK salah ketik, sudah dicocokkan dengan kartu keluarga. Alasan ikut diberitahukan ke wali." />
            </x-kartu>

            @error('formulir')
                <p class="rounded-kontrol bg-bahaya-muda px-3 py-2 text-sm font-medium text-bahaya" role="alert">{{ $message }}</p>
            @enderror

            <div class="flex flex-wrap items-center justify-end gap-2">
                <x-tombol jenis="kedua" :href="$halamanKembali">Batal</x-tombol>
                <x-tombol type="submit" target="simpanPembetulan" teks-memuat="Menyimpan...">Simpan Pembetulan</x-tombol>
            </div>
        @elseif ($dapatDiubah)
            <div class="flex flex-wrap items-center justify-end gap-2">
                @if ($dapatDihapus)
                    <x-tombol jenis="teks" x-on:click="$dispatch('buka-dialog', 'hapus-draf')" class="mr-auto">Hapus Draf</x-tombol>
                @endif
                <x-tombol jenis="kedua" wire:click="simpanDraf" target="simpanDraf" teks-memuat="Menyimpan...">Simpan Draf</x-tombol>
                <x-tombol type="submit" target="kirim" teks-memuat="Mengirim...">{{ $masukDaftarTunggu ? 'Kirim ke Daftar Tunggu' : 'Kirim Formulir' }}</x-tombol>
            </div>
        @endif
    </form>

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
