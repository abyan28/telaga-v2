{{--
    Profil Anak (Task 14.26): kepala profil, lima tab baca saja, dan keterangan hubungi sekolah. Tab berupa keadaan Alpine:
    seluruh isi dikirim sekali dan `?tab=` ditulis ulang tanpa memuat halaman.
--}}
@php
    $inisial = \App\Livewire\Portal\PemilihAnak::inisial($murid->nama_lengkap);
    $usia = $murid->usiaPada();
    $baris = array_values(array_filter([
        filled($murid->nis) ? 'NIS '.$murid->nis : null,
        filled($murid->nisn) ? 'NISN '.$murid->nisn : null,
        $kelas !== null ? 'Kelas '.$kelas : null,
        $usia === null ? null : $usia.' tahun',
        $murid->jenis_kelamin->label(),
    ]));
    $tabTampil = \App\Support\Portal\ProfilAnakWali::TAB;
@endphp
<div
    class="space-y-4"
    x-data="{
        tab: @js($tabAwal),
        daftar: @js(array_keys($tabTampil)),
        pilih(kunci) {
            this.tab = kunci
            const url = new URL(window.location.href)
            url.searchParams.set('tab', kunci)
            window.history.replaceState(window.history.state, '', url)
        },
        papan(e) {
            const i = this.daftar.indexOf(this.tab)
            const ke = e.key === 'ArrowRight' ? i + 1 : e.key === 'ArrowLeft' ? i - 1 : e.key === 'Home' ? 0 : e.key === 'End' ? this.daftar.length - 1 : null
            if (ke === null) return
            e.preventDefault()
            const baru = this.daftar[(ke + this.daftar.length) % this.daftar.length]
            this.pilih(baru)
            this.$nextTick(() => this.$refs['tab-' + baru]?.focus())
        },
    }"
>
    {{-- Kepala profil. --}}
    <section class="flex items-center gap-4 rounded-kartu border border-garis bg-permukaan p-5" aria-label="Ringkasan anak" data-kepala-profil>
        @if ($fotoUrl)
            <img src="{{ $fotoUrl }}" alt="Foto {{ $murid->nama_lengkap }}" class="size-16 shrink-0 rounded-full border border-garis object-cover lg:size-20">
        @else
            <span class="flex size-16 shrink-0 items-center justify-center rounded-full bg-utama text-xl font-extrabold text-di-atas-utama lg:size-20 lg:text-2xl" aria-hidden="true">{{ $inisial }}</span>
        @endif
        <div class="min-w-0">
            <p class="text-lg font-bold text-tinta lg:text-xl">{{ $murid->nama_lengkap }}</p>
            <x-label-status :warna="match ($murid->status->warna()) { 'success' => 'sukses', 'warning' => 'peringatan', 'danger' => 'bahaya', default => 'netral' }" class="mt-1">{{ $murid->status->label() }}</x-label-status>
            <p class="mt-1.5 text-sm text-redup">{{ implode(' · ', $baris) }}</p>
        </div>
    </section>

    <p class="flex items-start gap-2 rounded-kontrol bg-permukaan-2 px-4 py-3 text-sm text-redup" data-info-sekolah>
        <x-heroicon-o-information-circle class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
        Hubungi sekolah untuk memperbaiki data. Data Tambahan dapat dilengkapi sendiri di tabnya.
    </p>

    {{-- Tab. --}}
    <div role="tablist" aria-label="Bagian profil" class="-mx-4 flex gap-1.5 overflow-x-auto px-4 pb-1 lg:mx-0 lg:px-0" x-on:keydown="papan($event)">
        @foreach ($tabTampil as $kunci => $nama)
            <button
                type="button"
                role="tab"
                id="tab-{{ $kunci }}"
                x-ref="tab-{{ $kunci }}"
                x-on:click="pilih('{{ $kunci }}')"
                x-bind:aria-selected="tab === '{{ $kunci }}'"
                x-bind:tabindex="tab === '{{ $kunci }}' ? 0 : -1"
                aria-controls="panel-{{ $kunci }}"
                data-tab="{{ $kunci }}"
                x-bind:class="tab === '{{ $kunci }}' ? 'border-utama bg-utama-muda text-utama-teks' : 'border-garis bg-permukaan text-redup hover:bg-permukaan-2 hover:text-tinta'"
                class="telaga-tekan inline-flex min-h-11 shrink-0 items-center rounded-full border px-4 text-sm font-semibold"
            >{{ $nama }}</button>
        @endforeach
    </div>

    @foreach ($bagian as $b)
        <div role="tabpanel" id="panel-{{ $b['kunci'] }}" aria-labelledby="tab-{{ $b['kunci'] }}" x-show="tab === '{{ $b['kunci'] }}'" @if ($b['kunci'] !== $tabAwal) x-cloak @endif data-panel="{{ $b['kunci'] }}" class="space-y-4">
            @if ($b['kunci'] === 'data-tambahan')
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-kartu border border-garis bg-permukaan p-5">
                    <div>
                        @if ($kosongDataTambahan === [])
                            <x-label-status warna="sukses">Data tambahan lengkap</x-label-status>
                        @else
                            <x-label-status warna="peringatan">Belum lengkap</x-label-status>
                            <p class="mt-2 text-sm text-redup">Masih perlu diisi: {{ implode(', ', $kosongDataTambahan) }}.</p>
                        @endif
                    </div>
                    @if ($bolehIsiDataTambahan)
                        <x-tombol :href="route('portal.data-tambahan', $murid->slug)" jenis="kedua">
                            <x-heroicon-o-pencil-square class="size-5" aria-hidden="true" />
                            Ubah Data Tambahan
                        </x-tombol>
                    @endif
                </div>
            @endif

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                @foreach ($b['kartu'] as $kartu)
                    <section @class(['rounded-kartu border border-garis bg-permukaan p-5', 'lg:col-span-2' => $kartu['lebar']]) data-kartu="{{ \Illuminate\Support\Str::slug($kartu['judul']) }}">
                        <h2 class="mb-3 flex items-center gap-2 text-base font-semibold text-tinta">
                            <x-dynamic-component :component="'heroicon-o-'.$kartu['ikon']" class="size-5 shrink-0 text-utama-teks" aria-hidden="true" />
                            {{ $kartu['judul'] }}
                        </h2>
                        <dl class="grid gap-x-4 gap-y-3 text-sm sm:grid-cols-2">
                            @foreach ($kartu['baris'] as $r)
                                <div @class(['sm:col-span-2' => $r['lebar']])>
                                    <dt class="text-redup">{{ $r['label'] }}</dt>
                                    <dd class="break-words font-medium text-tinta">{{ $r['nilai'] }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>
                @endforeach
            </div>
        </div>
    @endforeach

    {{-- Dokumen: Kartu Keluarga dan akta kelahiran lewat rute berkas privat. --}}
    <div role="tabpanel" id="panel-dokumen" aria-labelledby="tab-dokumen" x-show="tab === 'dokumen'" @if ($tabAwal !== 'dokumen') x-cloak @endif data-panel="dokumen" class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        @foreach ($dokumen as ['jenis' => $jenis, 'berkas' => $berkas])
            <section class="rounded-kartu border border-garis bg-permukaan p-5" data-kartu="dokumen-{{ $jenis->value }}" wire:key="dokumen-{{ $jenis->value }}">
                <h2 class="mb-3 flex items-center gap-2 text-base font-semibold text-tinta">
                    <x-heroicon-o-document-text class="size-5 shrink-0 text-utama-teks" aria-hidden="true" />
                    {{ $jenis->nama() }}
                </h2>
                <x-portal.pratinjau-dokumen :berkas="$berkas" :jenis="$jenis->nama()" />
            </section>
        @endforeach
    </div>
</div>
