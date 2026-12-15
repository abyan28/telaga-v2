<div class="space-y-5">
    <a href="{{ $kembali }}" class="transisi-warna inline-flex min-h-11 items-center gap-1 rounded-kontrol pr-3 text-sm font-semibold text-utama-teks hover:bg-utama-muda">
        <x-heroicon-o-chevron-left class="size-4" aria-hidden="true" />
        {{ $labelKembali }}
    </a>

    @if ($kelompok->isEmpty())
        <x-keadaan.kosong judul="Semua tagihan lunas" keterangan="Tidak ada tagihan yang perlu dibayar." />
    @elseif ($rekening->isEmpty())
        <x-keadaan.kosong judul="Rekening sekolah belum tersedia" keterangan="Sekolah belum mengatur rekening tujuan transfer. Hubungi Bendahara sekolah." />
    @else
        <form wire:submit="kirim" class="space-y-5" novalidate>
            <fieldset class="space-y-3">
                <legend class="mb-1 font-semibold text-tinta">Tagihan yang Dibayar</legend>
                @foreach ($kelompok as $nama => $daftar)
                    <div class="overflow-hidden rounded-kartu border border-garis bg-permukaan">
                        @if ($kelompok->count() > 1)
                            <p class="border-b border-garis bg-permukaan-2 px-4 py-2 text-sm font-semibold text-tinta">{{ $nama }}</p>
                        @endif
                        <ul class="divide-y divide-garis">
                            @foreach ($daftar as $satu)
                                @php($menunggu = (bool) $satu->getAttribute('bukti_menunggu'))
                                <li wire:key="pilih-{{ $satu->id }}">
                                    <label @class(['flex min-h-14 items-center gap-3 px-4 py-3', 'cursor-pointer transisi-warna hover:bg-permukaan-2' => ! $menunggu, 'opacity-70' => $menunggu])>
                                        <input type="checkbox" value="{{ $satu->id }}" wire:model.live="pilihan" @disabled($menunggu)
                                            class="size-5 shrink-0 rounded border-garis text-utama focus:ring-2 focus:ring-utama-teks/40">
                                        <span class="min-w-0 flex-1">
                                            <span class="block font-medium text-tinta">{{ $satu->nama }}</span>
                                            <span class="block text-sm text-redup">
                                                @if ($menunggu)
                                                    Bukti sebelumnya masih menunggu verifikasi
                                                @else
                                                    Jatuh tempo {{ $satu->jatuh_tempo->format('d/m/Y') }}{{ $satu->bolehDicicil() ? ' · boleh dicicil' : '' }}
                                                @endif
                                            </span>
                                        </span>
                                        <span class="angka shrink-0 font-semibold text-tinta">{{ \App\Support\Rupiah::format($satu->sisa()) }}</span>
                                    </label>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
                <x-isian.galat id="isian-pilihan" :pesan="$errors->first('pilihan')" />
            </fieldset>

            <x-kartu>
                <div class="space-y-4">
                    <x-isian.nominal nama="jumlah" label="Jumlah Transfer" wajib :minimal="1" :maksimal="$totalDipilih > 0 ? $totalDipilih : null"
                        wire:model="jumlah" petunjuk="Terisi sesuai sisa tagihan yang dicentang. Ubah jika Anda mencicil." />

                    <x-isian nama="tanggal_bayar" label="Tanggal Transfer" jenis="date" wajib wire:model="tanggal_bayar" :max="today()->toDateString()" />

                    <x-isian.pilihan-bank nama="bank_asal" label="Bank Asal" wajib :daftar="$daftarBank" wire:model="bank_asal" petunjuk="Bank atau dompet digital yang Anda pakai untuk mengirim. Tidak ada di daftar? Pilih Lainnya." />

                    <fieldset>
                        <legend class="mb-1.5 text-sm font-semibold text-tinta">Rekening Tujuan <span class="text-bahaya" aria-hidden="true">*</span><span class="sr-only">(wajib diisi)</span></legend>
                        <div class="space-y-2">
                            @foreach ($rekening as $satu)
                                <label wire:key="rekening-{{ $satu->id }}" class="transisi-warna flex min-h-14 cursor-pointer items-center gap-3 rounded-kontrol border border-garis px-3 py-2 hover:bg-permukaan-2 has-[:checked]:border-utama-teks has-[:checked]:bg-utama-muda">
                                    <input type="radio" name="akun_kas_id" value="{{ $satu->id }}" wire:model="akun_kas_id" required class="size-5 shrink-0 border-garis text-utama focus:ring-2 focus:ring-utama-teks/40">
                                    <span class="min-w-0">
                                        <span class="block font-semibold text-tinta">{{ $satu->nama_bank ?? $satu->nama }} <span class="angka">{{ $satu->nomor_rekening }}</span></span>
                                        <span class="block text-sm text-redup">a.n. {{ $satu->atas_nama ?? '-' }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <x-isian.galat id="isian-akun_kas_id" :pesan="$errors->first('akun_kas_id')" />
                    </fieldset>

                    <x-unggah-berkas nama="bukti" label="Foto Bukti Transfer" wajib wire:model="bukti"
                        accept="image/jpeg,image/png,image/webp,application/pdf" format-teks="JPG, PNG, WebP, atau PDF" :batas-mb="5" />
                    <p wire:loading wire:target="bukti" class="text-sm text-redup">Mengunggah foto...</p>
                </div>
            </x-kartu>

            <x-tombol type="submit" target="kirim" teks-memuat="Mengirim..." class="w-full">
                Kirim Bukti Transfer
            </x-tombol>
        </form>
    @endif
</div>
