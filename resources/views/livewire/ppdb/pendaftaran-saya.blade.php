<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-redup">Pendaftaran PPDB anak dari akun ini.</p>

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
                <li wire:key="pendaftaran-{{ $item->id }}" class="overflow-hidden rounded-kartu border border-garis bg-permukaan">
                    <a href="{{ route('portal.pendaftaran.rincian', $item) }}" class="transisi-warna flex min-h-16 items-center justify-between gap-3 p-4 hover:bg-permukaan-2">
                        <span class="min-w-0">
                            <span class="block font-semibold text-tinta">{{ $item->nama_lengkap }}</span>
                            <span class="block text-sm text-redup">
                                {{ $item->nomor ?? 'Belum bernomor' }} · {{ $item->periode->nama() }} · {{ $item->tingkat->nama }}
                            </span>
                        </span>
                        <span class="flex shrink-0 items-center gap-2">
                            <x-label-status :warna="match ($item->status->warna()) { 'success' => 'sukses', 'warning' => 'peringatan', 'danger' => 'bahaya', default => 'netral' }">
                                {{ $item->status->label() }}
                            </x-label-status>
                            <x-heroicon-o-chevron-right class="size-5 text-redup" aria-hidden="true" />
                        </span>
                    </a>
                    @if ($dapatDiubah)
                        <div class="border-t border-garis px-4 py-2">
                            <a href="{{ route('ppdb.formulir.ubah', $item) }}" class="transisi-warna inline-flex min-h-11 items-center gap-1 rounded-kontrol px-2 text-sm font-semibold text-utama-teks hover:bg-utama-muda">
                                <x-heroicon-o-pencil-square class="size-4" aria-hidden="true" />
                                Lanjutkan Mengisi
                            </a>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</div>
