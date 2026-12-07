<div class="space-y-5">
    <a href="{{ route('portal.absensi') }}" class="transisi-warna inline-flex min-h-11 items-center gap-1 rounded-kontrol pr-3 text-sm font-semibold text-utama-teks hover:bg-utama-muda">
        <x-heroicon-o-chevron-left class="size-4" aria-hidden="true" />
        Kembali ke Absensi
    </a>

    <h1 class="text-xl font-bold text-tinta">Ajukan Izin atau Sakit</h1>

    @if ($anak->isEmpty())
        <x-keadaan.kosong judul="Belum dapat mengajukan" keterangan="Pengajuan hanya untuk anak yang berstatus Aktif. Hubungi sekolah jika ini keliru." />
    @else
        <form wire:submit="kirim" class="space-y-5" novalidate>
            <x-kartu>
                <div class="space-y-4">
                    @if ($anak->count() > 1)
                        <x-isian.pilihan nama="murid_id" label="Anak" wajib kosong="Pilih anak" wire:model="murid_id">
                            @foreach ($anak as $satu)
                                <option value="{{ $satu->id }}">{{ $satu->nama_lengkap }}</option>
                            @endforeach
                        </x-isian.pilihan>
                    @else
                        <div>
                            <p class="text-sm font-semibold text-tinta">Anak</p>
                            <p class="text-tinta">{{ $anak->first()->nama_lengkap }}</p>
                            <x-isian.galat id="isian-murid_id" :pesan="$errors->first('murid_id')" />
                        </div>
                    @endif

                    <fieldset>
                        <legend class="mb-1.5 text-sm font-semibold text-tinta">Jenis <span class="text-bahaya" aria-hidden="true">*</span><span class="sr-only">(wajib diisi)</span></legend>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach ($jenisPilihan as $pilihan)
                                <label wire:key="jenis-{{ $pilihan->value }}" class="transisi-warna flex min-h-14 cursor-pointer items-center gap-3 rounded-kontrol border border-garis px-3 py-2 hover:bg-permukaan-2 has-[:checked]:border-utama-teks has-[:checked]:bg-utama-muda">
                                    <input type="radio" name="jenis" value="{{ $pilihan->value }}" wire:model="jenis" required class="size-5 shrink-0 border-garis text-utama focus:ring-2 focus:ring-utama-teks/40">
                                    <span class="font-semibold text-tinta">{{ $pilihan->label() }}</span>
                                </label>
                            @endforeach
                        </div>
                        <x-isian.galat id="isian-jenis" :pesan="$errors->first('jenis')" />
                    </fieldset>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-isian nama="tanggal_mulai" label="Tanggal Mulai" jenis="date" wajib wire:model.live="tanggal_mulai" :min="$paling_awal"
                            petunjuk="Paling lama 7 hari sebelum hari ini." />
                        <x-isian nama="tanggal_selesai" label="Tanggal Selesai" jenis="date" wajib wire:model="tanggal_selesai" :min="$tanggal_mulai !== '' ? $tanggal_mulai : $paling_awal"
                            petunjuk="Hari libur dan hari di luar sekolah dilewati otomatis." />
                    </div>

                    <x-isian nama="keterangan" label="Keterangan" wajib :panjang-max="255" wire:model="keterangan" petunjuk='Misalnya "demam" atau "acara keluarga".' />

                    <x-unggah-berkas nama="lampiran" label="Foto Lampiran (boleh dikosongkan)" wire:model="lampiran"
                        accept="image/jpeg,image/png,image/webp,application/pdf" format-teks="JPG, PNG, WebP, atau PDF" :batas-mb="5"
                        petunjuk="Misalnya surat dokter." />
                    <p wire:loading wire:target="lampiran" class="text-sm text-redup">Mengunggah foto...</p>
                </div>
            </x-kartu>

            <x-tombol type="submit" target="kirim" teks-memuat="Mengirim..." class="w-full">Kirim Pengajuan</x-tombol>
        </form>
    @endif
</div>
