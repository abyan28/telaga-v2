@php
    use App\Enums\Kesiswaan\CitaCita;
    use App\Enums\Kesiswaan\DomisiliOrangTua;
    use App\Enums\Kesiswaan\Hobi;
    use App\Enums\Kesiswaan\JarakKeSekolah;
    use App\Enums\Kesiswaan\JenisImunisasi;
    use App\Enums\Kesiswaan\Kewarganegaraan;
    use App\Enums\Kesiswaan\PekerjaanOrangTua;
    use App\Enums\Kesiswaan\PendidikanOrangTua;
    use App\Enums\Kesiswaan\PenghasilanOrangTua;
    use App\Enums\Kesiswaan\StatusTempatTinggal;
    use App\Enums\Kesiswaan\Transportasi;
    use App\Enums\Kesiswaan\WaktuTempuh;
    use App\Enums\Kesiswaan\YangMembiayai;
@endphp
{{--
    Halaman Data Tambahan wali (spec 4A.2 dan 4A.3). Boleh disimpan sebagian. Isian bertanda * menentukan kelengkapan,
    sehingga tidak diberi atribut required agar simpan sebagian tetap mungkin. Server memeriksa ulang semua aturannya.
--}}
<div class="space-y-5">
    <a href="{{ route('portal.beranda') }}" class="transisi-warna inline-flex min-h-11 items-center gap-1 rounded-kontrol pr-3 text-sm font-semibold text-utama-teks hover:bg-utama-muda">
        <x-heroicon-o-chevron-left class="size-4" aria-hidden="true" />
        Kembali ke Beranda
    </a>

    <div>
        <p class="text-lg font-bold text-tinta">{{ $murid->nama_lengkap }}</p>
        @if ($kosong === [])
            <x-label-status warna="sukses">Data tambahan lengkap</x-label-status>
        @else
            <x-label-status warna="peringatan">Belum lengkap</x-label-status>
            <p class="mt-2 text-sm text-redup">Masih perlu diisi: {{ implode(', ', $kosong) }}.</p>
        @endif
        <p class="mt-2 text-sm text-redup">Data ini dipakai untuk pelaporan ke EMIS dan bukan syarat menjadi murid aktif. Isian bertanda * perlu diisi agar data dianggap lengkap. Anda boleh menyimpannya sebagian dan melanjutkannya nanti.</p>
    </div>

    {{-- Dokumen (Task 12.14): opsional, hanya dapat diunggah selama masih kosong. --}}
    <x-kartu judul="Dokumen">
        <p class="text-sm text-redup">Tidak wajib. Setelah diunggah, penggantian dilakukan oleh sekolah.</p>
        <ul class="mt-3 space-y-4">
            @foreach ($dokumen as ['jenis' => $jenis, 'berkas' => $berkas])
                <li class="space-y-2" wire:key="dokumen-{{ $jenis->value }}">
                    <p class="font-semibold text-tinta">{{ $jenis->nama() }}</p>
                    @if ($berkas === null)
                        <x-unggah-berkas
                            nama="unggahan.{{ $jenis->value }}"
                            label="Pilih berkas"
                            wire:model="unggahan.{{ $jenis->value }}"
                            accept="image/jpeg,image/png,image/webp,application/pdf"
                            format-teks="JPG, PNG, WebP, atau PDF"
                            :batas-mb="5"
                        />
                        <p wire:loading wire:target="unggahan.{{ $jenis->value }}" class="text-sm text-redup" role="status">Mengunggah...</p>
                    @else
                        <a href="{{ $berkas['url'] }}" target="_blank" rel="noopener" class="transisi-warna inline-flex min-h-11 items-center gap-1 text-sm font-semibold text-utama-teks underline">
                            <x-heroicon-o-document-text class="size-4" aria-hidden="true" />
                            Sudah diunggah, lihat berkas
                        </a>
                    @endif
                </li>
            @endforeach
        </ul>
    </x-kartu>

    <form wire:submit="simpan" class="space-y-5">
        <x-kartu judul="Pembiayaan dan Tempat Tinggal">
            <div class="grid gap-4 sm:grid-cols-2">
                    <x-isian.pilihan nama="isian.yang_membiayai" label="Yang Membiayai Sekolah *" wire:model="isian.yang_membiayai" kosong="Pilih salah satu">
                        @foreach (YangMembiayai::cases() as $pilihan)
                            <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                        @endforeach
                    </x-isian.pilihan>
                    <x-isian.pilihan nama="isian.status_tempat_tinggal" label="Status Tempat Tinggal *" wire:model="isian.status_tempat_tinggal" kosong="Pilih salah satu">
                        @foreach (StatusTempatTinggal::cases() as $pilihan)
                            <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                        @endforeach
                    </x-isian.pilihan>
                    <x-isian.pilihan nama="isian.transportasi" label="Transportasi ke Sekolah *" wire:model="isian.transportasi" kosong="Pilih salah satu">
                        @foreach (Transportasi::cases() as $pilihan)
                            <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                        @endforeach
                    </x-isian.pilihan>
                    <x-isian.pilihan nama="isian.jarak_ke_sekolah" label="Jarak ke Sekolah *" wire:model="isian.jarak_ke_sekolah" kosong="Pilih salah satu">
                        @foreach (JarakKeSekolah::cases() as $pilihan)
                            <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                        @endforeach
                    </x-isian.pilihan>
                    <x-isian.pilihan nama="isian.waktu_tempuh" label="Waktu Tempuh *" wire:model="isian.waktu_tempuh" kosong="Pilih salah satu">
                        @foreach (WaktuTempuh::cases() as $pilihan)
                            <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                        @endforeach
                    </x-isian.pilihan>

                    <x-isian nama="isian.nama_kepala_keluarga" label="Nama Kepala Keluarga *" wire:model="isian.nama_kepala_keluarga" :panjang-max="100" />
            </div>
        </x-kartu>

        <x-kartu judul="Lokasi Rumah *">
            <p class="mb-3 text-sm text-redup">Tekan Gunakan Lokasi Saya saat Anda berada di rumah, atau ketuk peta di letak rumah. Pin dapat digeser. Lokasi hanya dapat dilihat petugas sekolah yang berwenang.</p>

            <div
                wire:ignore
                x-data="petaLokasi({ lintang: @js($isian['lintang'] ?? ''), bujur: @js($isian['bujur'] ?? ''), pusat: @js([(float) $titikSekolah['lintang'], (float) $titikSekolah['bujur']]) })"
                class="space-y-3"
            >
                <div x-ref="peta" class="relative z-0 h-72 w-full overflow-hidden rounded-kontrol border border-garis" role="application" aria-label="Peta untuk memilih lokasi rumah"></div>
                <div class="flex flex-wrap items-center gap-3">
                    <button type="button" x-on:click="lokasiSaya()" x-bind:disabled="memuat" class="transisi-warna inline-flex min-h-11 items-center justify-center gap-2 rounded-kontrol border border-garis bg-permukaan px-5 text-sm font-semibold text-tinta hover:bg-permukaan-2 disabled:cursor-not-allowed disabled:opacity-60">
                        <x-heroicon-o-map-pin class="size-5" aria-hidden="true" />
                        Gunakan Lokasi Saya
                    </button>
                    <p x-show="pesan !== ''" x-cloak x-text="pesan" role="status" class="text-sm text-redup"></p>
                </div>
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <x-isian nama="isian.lintang" label="Lintang" wire:model="isian.lintang" inputmode="decimal" petunjuk="Antara -11 dan 6. Terisi otomatis dari peta." />
                <x-isian nama="isian.bujur" label="Bujur" wire:model="isian.bujur" inputmode="decimal" petunjuk="Antara 95 dan 141. Terisi otomatis dari peta." />
            </div>

            @if ($jarakOtomatisTersedia)
                <div class="mt-4 space-y-2">
                    <x-tombol jenis="kedua" wire:click="hitungJarak" target="hitungJarak" teks-memuat="Menghitung...">
                        <x-heroicon-o-map class="size-5" aria-hidden="true" />
                        Hitung Jarak dan Waktu
                    </x-tombol>
                    @if ($pesanJarak)
                        <p class="text-sm {{ $jarakOtomatis ? 'text-sukses-teks' : 'text-peringatan-teks' }}" role="status">{{ $pesanJarak }}</p>
                    @endif
                    <p class="text-sm text-redup">
                        Tombol ini mengirim lokasi rumah ke layanan peta OpenRouteService untuk menghitung jarak dan waktu tempuh ke sekolah. Hasilnya perkiraan dan boleh diubah.
                        @if ($jarakOtomatis)
                            © openrouteservice.org by HeiGIT | Map data © OpenStreetMap contributors
                        @endif
                    </p>
                </div>
            @endif
        </x-kartu>

        <x-kartu judul="Bantuan Pemerintah">
            <div class="grid gap-4 sm:grid-cols-3">
                <x-isian nama="isian.nomor_kip" label="Nomor KIP" wire:model="isian.nomor_kip" :panjang-max="30" petunjuk="Boleh dikosongkan." />
                <x-isian nama="isian.nomor_kks" label="Nomor KKS" wire:model="isian.nomor_kks" :panjang-max="30" petunjuk="Boleh dikosongkan." />
                <x-isian nama="isian.nomor_pkh" label="Nomor PKH" wire:model="isian.nomor_pkh" :panjang-max="30" petunjuk="Boleh dikosongkan." />
            </div>
        </x-kartu>

        <x-kartu judul="Cita-cita, Hobi, dan Imunisasi">
            <div class="grid gap-4 sm:grid-cols-2">
                    <x-isian.pilihan nama="isian.cita_cita" label="Cita-cita *" wire:model="isian.cita_cita" kosong="Pilih salah satu">
                        @foreach (CitaCita::cases() as $pilihan)
                            <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                        @endforeach
                    </x-isian.pilihan>
                    <x-isian.pilihan nama="isian.hobi" label="Hobi *" wire:model="isian.hobi" kosong="Pilih salah satu">
                        @foreach (Hobi::cases() as $pilihan)
                            <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                        @endforeach
                    </x-isian.pilihan>

                <fieldset class="sm:col-span-2">
                    <legend class="mb-1.5 text-sm font-semibold text-tinta">Imunisasi yang Sudah Didapat</legend>
                    <div class="grid gap-2 sm:grid-cols-3">
                        @foreach (JenisImunisasi::cases() as $jenis)
                            <label class="flex min-h-11 items-center gap-2 text-sm text-tinta">
                                <input type="checkbox" value="{{ $jenis->value }}" wire:model="isian.imunisasi" class="size-5 rounded border-garis">
                                {{ $jenis->label() }}
                            </label>
                        @endforeach
                    </div>
                    <x-isian.galat id="isian-imunisasi" :pesan="$errors->first('isian.imunisasi')" />
                </fieldset>
            </div>
        </x-kartu>

        <x-kartu judul="Buku Induk">
            <p class="mb-3 text-sm text-redup">Dicetak di lembar buku induk sekolah. Boleh dikosongkan.</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-isian.pilihan nama="isian.golongan_darah" label="Golongan Darah" wire:model="isian.golongan_darah" kosong="Belum tahu">
                    @foreach (\App\Enums\Kesiswaan\GolonganDarah::cases() as $pilihan)
                        <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                    @endforeach
                </x-isian.pilihan>
                <x-isian nama="isian.saudara_tiri" label="Jumlah Saudara Tiri" wire:model="isian.saudara_tiri" angka :panjang-max="2" />
                <x-isian nama="isian.saudara_angkat" label="Jumlah Saudara Angkat" wire:model="isian.saudara_angkat" angka :panjang-max="2" />
                <x-isian nama="isian.ciri_khusus" label="Ciri-ciri Khusus" wire:model="isian.ciri_khusus" :panjang-max="255" petunjuk="Misalnya tanda lahir di lengan kiri." />
            </div>
        </x-kartu>

        <x-kartu judul="Kewarganegaraan dan Domisili Orang Tua">
            <div class="grid gap-4 sm:grid-cols-2">
                    <x-isian.pilihan nama="isian.ayah_kewarganegaraan" :label="'Kewarganegaraan Ayah'.($orangTuaAda['ayah'] ? ' *' : '')" wire:model="isian.ayah_kewarganegaraan" kosong="Pilih salah satu">
                        @foreach (Kewarganegaraan::cases() as $pilihan)
                            <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                        @endforeach
                    </x-isian.pilihan>
                    <x-isian.pilihan nama="isian.ayah_domisili" :label="'Domisili Ayah'.($orangTuaAda['ayah'] ? ' *' : '')" wire:model="isian.ayah_domisili" kosong="Pilih salah satu">
                        @foreach (DomisiliOrangTua::cases() as $pilihan)
                            <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                        @endforeach
                    </x-isian.pilihan>
                    <x-isian.pilihan nama="isian.ibu_kewarganegaraan" :label="'Kewarganegaraan Ibu'.($orangTuaAda['ibu'] ? ' *' : '')" wire:model="isian.ibu_kewarganegaraan" kosong="Pilih salah satu">
                        @foreach (Kewarganegaraan::cases() as $pilihan)
                            <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                        @endforeach
                    </x-isian.pilihan>
                    <x-isian.pilihan nama="isian.ibu_domisili" :label="'Domisili Ibu'.($orangTuaAda['ibu'] ? ' *' : '')" wire:model="isian.ibu_domisili" kosong="Pilih salah satu">
                        @foreach (DomisiliOrangTua::cases() as $pilihan)
                            <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                        @endforeach
                    </x-isian.pilihan>
            </div>
        </x-kartu>

        @if ($perluWali)
            <x-kartu judul="Data Wali">
                <p class="mb-3 text-sm text-redup">Ayah dan ibu tercatat sudah meninggal atau tidak diketahui, sehingga data wali diperlukan.</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-isian nama="isian.wali_nama" label="Nama Wali *" wire:model="isian.wali_nama" :panjang-max="100" />
                    <x-isian.nik nama="isian.wali_nik" label="NIK Wali *" wire:model="isian.wali_nik" petunjuk="Tepat 16 digit angka." />
                    <x-isian nama="isian.wali_tempat_lahir" label="Tempat Lahir *" wire:model="isian.wali_tempat_lahir" data-saran-kota :panjang-max="100" />
                    <x-isian nama="isian.wali_tanggal_lahir" label="Tanggal Lahir *" jenis="date" wire:model="isian.wali_tanggal_lahir" :max="today()->toDateString()" />
                    <x-isian.pilihan nama="isian.wali_pendidikan" label="Pendidikan Akhir *" wire:model="isian.wali_pendidikan" kosong="Pilih salah satu">
                        @foreach (PendidikanOrangTua::cases() as $pilihan)
                            <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                        @endforeach
                    </x-isian.pilihan>
                    <x-isian.pilihan nama="isian.wali_pekerjaan" label="Pekerjaan *" wire:model="isian.wali_pekerjaan" kosong="Pilih salah satu">
                        @foreach (PekerjaanOrangTua::cases() as $pilihan)
                            <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                        @endforeach
                    </x-isian.pilihan>
                    <x-isian.pilihan nama="isian.wali_penghasilan" label="Penghasilan per Bulan *" wire:model="isian.wali_penghasilan" kosong="Pilih salah satu">
                        @foreach (PenghasilanOrangTua::cases() as $pilihan)
                            <option value="{{ $pilihan->value }}">{{ $pilihan->label() }}</option>
                        @endforeach
                    </x-isian.pilihan>
                    <x-isian nama="isian.wali_no_hp" label="Nomor HP Wali *" wire:model="isian.wali_no_hp" angka :panjang-min="9" :panjang-max="14" petunjuk="Hanya angka, 9 sampai 14 digit." />
                </div>
            </x-kartu>
        @endif

        <div class="flex justify-end">
            <x-tombol type="submit" target="simpan" teks-memuat="Menyimpan..." class="w-full sm:w-auto">Simpan Data Tambahan</x-tombol>
        </div>
    </form>

    @vite('resources/js/peta-lokasi.js')
</div>
