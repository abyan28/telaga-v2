<div class="mx-auto max-w-3xl space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-tinta">Pendaftaran PPDB</h1>
            <p class="mt-1 text-sm text-redup">Formulir pendaftaran anak yang Anda isi dari akun ini.</p>
        </div>

        @if ($periode !== null)
            <x-tombol :href="route('ppdb.formulir.baru')">
                <x-heroicon-o-plus class="size-5" aria-hidden="true" />
                Daftarkan Anak
            </x-tombol>
        @endif
    </div>

    @if ($periode !== null)
        <x-kartu>
            <p class="font-semibold text-tinta">{{ $periode->nama() }} sedang dibuka{{ $periode->tanggal_tutup ? ' sampai '.$periode->tanggal_tutup->translatedFormat('j F Y') : '' }}.</p>
            <p class="mt-1 text-sm text-redup">{{ $syaratUsia }}</p>

            @if ($kuotaPenuh)
                <p class="mt-3 rounded-kontrol bg-peringatan-muda px-3 py-2 text-sm font-medium text-peringatan-teks" role="status">
                    Kuota sudah penuh. Formulir yang dikirim sekarang masuk daftar tunggu dan diproses jika ada kursi yang kosong.
                </p>
            @endif
        </x-kartu>
    @endif

    @if ($pendaftaran->isEmpty())
        <x-keadaan.kosong judul="Belum ada pendaftaran" :keterangan="$periode !== null ? 'Tekan Daftarkan Anak untuk mulai mengisi formulir.' : 'Pendaftaran PPDB belum dibuka.'" />
    @else
        <ul class="space-y-3">
            @foreach ($pendaftaran as $item)
                @php($dapatDiubah = Gate::allows('update', $item))
                <li wire:key="pendaftaran-{{ $item->id }}">
                    <x-kartu class="flex flex-wrap items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold text-tinta">{{ $item->nama_lengkap }}</p>
                            <p class="text-sm text-redup">
                                {{ $item->nomor ?? 'Belum bernomor' }} · {{ $item->periode->nama() }} · {{ $item->tingkat->nama }}
                            </p>
                        </div>

                        <div class="flex items-center gap-3">
                            <x-label-status :warna="match ($item->status->warna()) { 'success' => 'sukses', 'warning' => 'peringatan', 'danger' => 'bahaya', default => 'netral' }">
                                {{ $item->status->label() }}
                            </x-label-status>

                            <x-tombol :jenis="$dapatDiubah ? 'utama' : 'kedua'" :href="route('ppdb.formulir.ubah', $item)">
                                {{ $dapatDiubah ? 'Lanjutkan Mengisi' : 'Lihat' }}
                            </x-tombol>
                        </div>
                    </x-kartu>
                </li>
            @endforeach
        </ul>
    @endif
</div>
