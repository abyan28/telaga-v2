@php
    use App\Enums\Ppdb\StatusDokumen;

    $warna = fn (string $w): string => match ($w) { 'danger' => 'bahaya', 'warning' => 'peringatan', 'success' => 'sukses', default => 'netral' };
@endphp
<div class="space-y-5">
    <a href="{{ route('portal.pendaftaran') }}" class="transisi-warna inline-flex min-h-11 items-center gap-1 rounded-kontrol pr-3 text-sm font-semibold text-utama-teks hover:bg-utama-muda">
        <x-heroicon-o-chevron-left class="size-4" aria-hidden="true" />
        Kembali ke PPDB
    </a>

    <section class="rounded-kartu border border-garis bg-permukaan p-5" aria-labelledby="judul-anak">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h2 id="judul-anak" class="text-lg font-bold text-tinta">{{ $pendaftaran->nama_lengkap }}</h2>
                <p class="text-sm text-redup">
                    {{ $pendaftaran->nomor ? 'Nomor '.$pendaftaran->nomor : 'Belum bernomor' }} · {{ $pendaftaran->periode->nama() }}
                </p>
            </div>
            <x-label-status :warna="$warna($pendaftaran->status->warna())" class="shrink-0">{{ $pendaftaran->status->label() }}</x-label-status>
        </div>

        <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
            <div>
                <dt class="text-redup">Jenis</dt>
                <dd class="font-medium text-tinta">{{ $pendaftaran->jenis->label() }}</dd>
            </div>
            <div>
                <dt class="text-redup">Tingkat</dt>
                <dd class="font-medium text-tinta">{{ $pendaftaran->tingkat->nama }}</dd>
            </div>
        </dl>

        <x-tombol :jenis="$dapatDiubah ? 'utama' : 'kedua'" :href="route('ppdb.formulir.ubah', $pendaftaran)" class="mt-4 w-full sm:w-auto">
            <x-heroicon-o-pencil-square class="size-5" aria-hidden="true" />
            {{ $dapatDiubah ? 'Lanjutkan Mengisi' : 'Lihat Formulir' }}
        </x-tombol>
    </section>

    @if ($catatanPerbaikan)
        <div class="rounded-kartu border border-peringatan-teks bg-peringatan-muda p-4" role="status">
            <p class="font-semibold text-peringatan-teks">Catatan perbaikan dari sekolah</p>
            <p class="mt-1 text-sm text-tinta">{{ $catatanPerbaikan }}</p>
        </div>
    @endif

    <section aria-labelledby="judul-berkas" class="space-y-2">
        <h2 id="judul-berkas" class="font-semibold text-tinta">Berkas</h2>
        <ul class="divide-y divide-garis overflow-hidden rounded-kartu border border-garis bg-permukaan">
            @foreach ($pendaftaran->periode->dokumenWajib as $jenis)
                @php($ada = $dokumen->get($jenis->id))
                <li wire:key="berkas-{{ $jenis->id }}" class="space-y-1 px-4 py-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="font-medium text-tinta">{{ $jenis->nama }}</p>
                        @if ($ada === null)
                            <x-label-status warna="netral">Belum diunggah</x-label-status>
                        @else
                            <x-label-status :warna="match ($ada->status) { StatusDokumen::Diterima => 'sukses', StatusDokumen::Ditolak => 'bahaya', default => 'netral' }">
                                {{ $ada->status === StatusDokumen::Menunggu ? 'Menunggu pemeriksaan' : $ada->status->label() }}
                            </x-label-status>
                        @endif
                    </div>
                    @if ($ada?->status === StatusDokumen::Ditolak)
                        <p class="text-sm text-bahaya">{{ filled($ada->catatan) ? 'Alasan ditolak: '.$ada->catatan : 'Sekolah meminta berkas ini diunggah ulang.' }}</p>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>

    <section aria-labelledby="judul-tagihan" class="space-y-2">
        <h2 id="judul-tagihan" class="font-semibold text-tinta">Tagihan</h2>
        <x-portal.daftar-tagihan :tagihan="$tagihan" :kosong="match ($pendaftaran->status) {
            \App\Enums\Ppdb\StatusPendaftaran::Draf, \App\Enums\Ppdb\StatusPendaftaran::PerluPerbaikan => 'Biaya pendaftaran ditagih setelah formulir dikirim.',
            \App\Enums\Ppdb\StatusPendaftaran::DaftarTunggu => 'Biaya pendaftaran ditagih jika pendaftaran dipilih dari daftar tunggu.',
            default => 'Belum ada tagihan.',
        }" />
    </section>

    <section aria-labelledby="judul-riwayat-bayar" class="space-y-2">
        <h2 id="judul-riwayat-bayar" class="font-semibold text-tinta">Riwayat Pembayaran</h2>
        <x-portal.riwayat-bayar :riwayat="$riwayatBayar" />
    </section>

    <section aria-labelledby="judul-riwayat-status" class="space-y-2">
        <h2 id="judul-riwayat-status" class="font-semibold text-tinta">Riwayat Status</h2>
        @if ($pendaftaran->riwayat->isEmpty())
            <x-keadaan.kosong judul="Belum ada perubahan status" keterangan="Formulir masih berupa draf." />
        @else
            <ol class="divide-y divide-garis overflow-hidden rounded-kartu border border-garis bg-permukaan">
                @foreach ($pendaftaran->riwayat as $baris)
                    <li wire:key="riwayat-{{ $baris->id }}" class="space-y-1 px-4 py-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <x-label-status :warna="$warna($baris->status_baru->warna())">{{ $baris->status_baru->label() }}</x-label-status>
                            <span class="text-sm text-redup">{{ $baris->created_at?->format('d/m/Y H.i') }}</span>
                        </div>
                        @if (filled($baris->catatan))
                            <p class="text-sm text-tinta">{{ $baris->catatan }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>
        @endif
    </section>
</div>
