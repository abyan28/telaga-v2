{{-- Halaman Pengumuman portal (Task 14.27): PC daftar kiri dan isi kanan; ponsel daftar atau isi, tidak keduanya. --}}
<div class="space-y-4">
    @if ($jumlahTab['semua'] === 0)
        <x-keadaan.kosong judul="Belum ada pengumuman" keterangan="Pengumuman dari sekolah akan tampil di sini." />
    @else
        <div class="grid gap-5 lg:grid-cols-[minmax(0,24rem)_minmax(0,1fr)] lg:items-start">
            {{-- Daftar: di ponsel disembunyikan saat isi dibuka. --}}
            <section @class(['space-y-3', 'hidden lg:block' => $terbuka !== null]) aria-label="Daftar pengumuman" data-bagian="daftar">
                <div role="tablist" aria-label="Saring pengumuman" class="-mx-4 flex gap-1.5 overflow-x-auto px-4 pb-1 lg:mx-0 lg:flex-wrap lg:overflow-visible lg:px-0" data-tab-pengumuman>
                    @foreach (\App\Livewire\Pengumuman\DaftarPengumumanWali::TAB as $kunci => $nama)
                        <button
                            type="button"
                            role="tab"
                            wire:click="bukaTab('{{ $kunci }}')"
                            aria-selected="{{ $tab === $kunci ? 'true' : 'false' }}"
                            data-tab="{{ $kunci }}"
                            @class([
                                'telaga-tekan inline-flex min-h-11 shrink-0 items-center gap-2 rounded-full border px-4 text-sm font-semibold',
                                'border-utama bg-utama-muda text-utama-teks' => $tab === $kunci,
                                'border-garis bg-permukaan text-redup hover:bg-permukaan-2 hover:text-tinta' => $tab !== $kunci,
                            ])
                        >
                            {{ $nama }}
                            <span class="angka rounded-full bg-permukaan-2 px-2 py-0.5 text-xs text-tinta" data-jumlah="{{ $kunci }}">{{ $jumlahTab[$kunci] }}</span>
                        </button>
                    @endforeach
                </div>

                @if ($daftar->isEmpty())
                    <p class="rounded-kartu border border-garis bg-permukaan p-5 text-sm text-redup" data-kosong>
                        {{ $tab === 'belum' ? 'Semua pengumuman sudah dibaca.' : 'Belum ada pengumuman yang sudah dibaca.' }}
                    </p>
                @else
                    <ul class="divide-y divide-garis overflow-hidden rounded-kartu border border-garis bg-permukaan" data-daftar="pengumuman">
                        @foreach ($daftar as $item)
                            <li wire:key="pengumuman-{{ $item->id }}">
                                <a
                                    href="{{ route('portal.pengumuman', ['baca' => $item->slug, 'tab' => $tab === 'semua' ? null : $tab]) }}"
                                    wire:click.prevent="pilih('{{ $item->slug }}')"
                                    @if ($terbuka?->id === $item->id) aria-current="true" @endif
                                    data-pengumuman-id="{{ $item->slug }}"
                                    @class([
                                        'transisi-warna block px-4 py-3 hover:bg-permukaan-2',
                                        'bg-utama-muda' => $terbuka?->id === $item->id,
                                    ])
                                >
                                    <span class="flex items-start justify-between gap-3">
                                        <span @class(['min-w-0 text-tinta', 'font-bold' => $item->dibaca_pada === null, 'font-semibold' => $item->dibaca_pada !== null])>{{ $item->judul }}</span>
                                        <span class="flex shrink-0 items-center gap-1.5">
                                            @if ($item->dibaca_pada === null)
                                                <x-label-status warna="sukses">Baru</x-label-status>
                                            @endif
                                            @if ($item->diperbarui_pada)
                                                <x-label-status warna="peringatan">Diperbarui</x-label-status>
                                            @endif
                                        </span>
                                    </span>
                                    <span class="mt-0.5 block text-xs text-redup">{{ $item->terbit_pada->format('d/m/Y') }}</span>
                                    <span class="mt-1 line-clamp-2 block whitespace-normal break-words text-sm text-redup">{{ $item->cuplikan }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    @if ($adaLagi)
                        <x-tombol jenis="kedua" wire:click="muatLagi" target="muatLagi" teks-memuat="Memuat..." class="w-full">Muat Lebih Banyak</x-tombol>
                    @endif
                @endif
            </section>

            {{-- Isi: di ponsel hanya tampil saat ada pengumuman dibuka; di PC selalu ada ruangnya. --}}
            <section @class(['space-y-3', 'hidden lg:block' => $terbuka === null]) aria-label="Isi pengumuman" data-bagian="isi">
                @if ($terbuka === null)
                    <div class="rounded-kartu border border-dashed border-garis p-8 text-center text-sm text-redup" data-isi-kosong>
                        <x-heroicon-o-megaphone class="mx-auto mb-2 size-8" aria-hidden="true" />
                        Pilih pengumuman di sebelah kiri untuk membacanya.
                    </div>
                @else
                    <button type="button" wire:click="tutup" class="transisi-warna -mx-2 inline-flex min-h-11 items-center gap-1 rounded-kontrol px-2 text-sm font-semibold text-utama-teks hover:bg-utama-muda lg:hidden">
                        <x-heroicon-o-chevron-left class="size-4" aria-hidden="true" />
                        Semua Pengumuman
                    </button>
                    <x-kartu data-pengumuman="isi" wire:key="isi-{{ $terbuka->id }}">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-xl font-bold text-tinta">{{ $terbuka->judul }}</h2>
                            @if ($terbuka->diperbarui_pada)
                                <x-label-status warna="peringatan">Diperbarui</x-label-status>
                            @endif
                        </div>
                        <p class="mt-1 text-sm text-redup">
                            {{ $terbuka->terbit_pada->format('d/m/Y') }} · {{ $terbuka->pembuat->nama }}
                            @if ($terbuka->diperbarui_pada)
                                · diperbarui {{ $terbuka->diperbarui_pada->format('d/m/Y') }}
                            @endif
                        </p>
                        <div class="mt-4 whitespace-pre-line break-words text-tinta">{{ $terbuka->isi }}</div>

                        @if ($terbuka->lampiran->isNotEmpty())
                            <div class="mt-5 border-t border-garis pt-4" data-lampiran>
                                <h3 class="mb-2 text-sm font-semibold text-redup">Lampiran</h3>
                                <ul class="space-y-2">
                                    @foreach ($terbuka->lampiran as $lampiran)
                                        <li>
                                            <a href="{{ route('berkas', ['jenis' => 'lampiran-pengumuman', 'id' => $lampiran->slug]) }}" target="_blank" rel="noopener" class="transisi-warna flex min-h-11 items-center gap-2 rounded-kontrol border border-garis px-3 py-2 text-sm font-medium text-utama-teks hover:bg-utama-muda">
                                                <x-heroicon-o-paper-clip class="size-4 shrink-0" aria-hidden="true" />
                                                <span class="min-w-0 truncate">{{ $lampiran->nama_berkas_asli }}</span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </x-kartu>
                @endif
            </section>
        </div>
    @endif
</div>
