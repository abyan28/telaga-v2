<div class="space-y-5">
    @if ($terpilih === null)
        <x-keadaan.kosong judul="Belum ada anak yang tertaut" keterangan="Akun Anda belum ditautkan ke data anak. Hubungi sekolah agar anak Anda ditautkan." />
    @else
        <x-pemilih-anak :anak="$daftarAnak" :terpilih="$terpilih['id']" />

        <section class="space-y-3" aria-labelledby="judul-rapor">
            <h2 id="judul-rapor" class="font-semibold text-tinta">Rapor</h2>

            @if ($rapor->isEmpty())
                <x-keadaan.kosong judul="Belum ada rapor" keterangan="Rapor {{ $terpilih['nama'] }} tampil di sini mulai tanggal pembagian rapor." />
            @else
                <ul class="divide-y divide-garis overflow-hidden rounded-kartu border border-garis bg-permukaan" data-daftar="rapor">
                    @foreach ($rapor as $item)
                        <li wire:key="rapor-{{ $item->id }}" class="space-y-3 px-4 py-4">
                            <div>
                                <p class="font-semibold text-tinta">{{ $item->jenis->label() }} Semester {{ $item->semester->jenis->label() }} {{ $item->semester->tahunAjaran->nama }}</p>
                                <p class="text-sm text-redup">Kelas {{ $item->kelas->nama }}, dibagikan {{ $item->semester->tanggal_pembagian_rapor->format('d/m/Y') }}{{ $item->versi > 1 ? ' (diperbarui)' : '' }}</p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <x-tombol :href="route('portal.rapor.pdf', ['rapor' => $item->id, 'unduh' => 1])">
                                    <x-heroicon-o-arrow-down-tray class="size-5" aria-hidden="true" />
                                    Unduh PDF
                                </x-tombol>
                                {{-- Tautan biasa: prop `target` milik x-tombol dipakai untuk aksi Livewire, bukan tab baru. --}}
                                <a href="{{ route('portal.rapor.pdf', ['rapor' => $item->id]) }}" target="_blank" rel="noopener"
                                    class="transisi-warna inline-flex min-h-11 items-center justify-center rounded-kontrol border border-garis bg-permukaan px-5 text-sm font-semibold text-tinta hover:bg-permukaan-2">Lihat</a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="space-y-3" aria-labelledby="judul-pengukuran">
            <h2 id="judul-pengukuran" class="font-semibold text-tinta">Tumbuh Kembang</h2>

            @if ($pengukuran->isEmpty())
                <x-keadaan.kosong judul="Belum ada pengukuran" keterangan="Pengukuran tinggi badan, berat badan, dan lingkar kepala {{ $terpilih['nama'] }} akan tampil di sini." />
            @else
                <x-kartu wire:key="grafik-tumbuh-{{ $terpilih['id'] }}">
                    <x-grafik-tumbuh-kembang :grafik="$grafikTumbuh" />
                </x-kartu>

                <ul class="divide-y divide-garis overflow-hidden rounded-kartu border border-garis bg-permukaan" data-daftar="pengukuran">
                    @foreach ($pengukuran as $item)
                        <li wire:key="pengukuran-{{ $item->id }}" class="px-4 py-3">
                            <p class="font-medium text-tinta">{{ $item->tanggal_ukur->format('d/m/Y') }}</p>
                            <dl class="mt-2 grid grid-cols-3 gap-2 text-sm">
                                @foreach (\App\Enums\Rapor\IndeksAntropometri::cases() as $indeks)
                                    <div>
                                        <dt class="text-xs text-redup">{{ $indeks->label() }}</dt>
                                        <dd class="angka font-semibold text-tinta">{{ \App\Models\Rapor\Pengukuran::angka($item->ukuran($indeks)) }} {{ $indeks->satuan() }}</dd>
                                        <dd class="text-xs text-redup">{{ $item->keteranganUntuk($indeks) }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif
</div>
