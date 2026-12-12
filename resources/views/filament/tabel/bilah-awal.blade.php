{{-- Awal bilah alat kartu datatable (App\Filament\Support\Datatable): penanda mode, tab saringan berbentuk pil, dan tombol tambah. --}}
<span class="telaga-dt-mode" data-mode="{{ $mode }}"></span>

@if (count($tab) > 0)
    <div class="telaga-dt-pil" role="tablist">
        @foreach ($tab as $kunci => $butir)
            <button
                type="button"
                role="tab"
                wire:click="$set('activeTab', @js((string) $kunci))"
                aria-selected="{{ $tabAktif === (string) $kunci ? 'true' : 'false' }}"
                data-kunci="{{ $kunci }}"
                @class(['telaga-dt-pil-butir', 'telaga-dt-pil-aktif' => $tabAktif === (string) $kunci])
            >
                <span class="telaga-dt-pil-nama">{{ $butir['label'] }}</span>
                @if ($butir['jumlah'] !== null)
                    <span class="telaga-dt-pil-jumlah">{{ $butir['jumlah'] }}</span>
                @endif
            </button>
        @endforeach

        {{-- Tab yang tidak muat di bilah alat (resources/js/datatable.js). --}}
        <div class="telaga-dt-lainnya">
            <x-filament::dropdown placement="bottom-start" width="xs">
                <x-slot name="trigger">
                    <button type="button" class="telaga-dt-pil-butir telaga-dt-lainnya-pemicu">
                        <span class="telaga-dt-lainnya-teks">Lainnya</span>
                        <span class="telaga-dt-pil-jumlah"></span>
                        <x-filament::icon icon="lucide-chevron-down" class="telaga-dt-lainnya-panah" />
                    </button>
                </x-slot>

                <x-filament::dropdown.list>
                    @foreach ($tab as $kunci => $butir)
                        <x-filament::dropdown.list.item
                            data-kunci="{{ $kunci }}"
                            wire:click="$set('activeTab', {{ \Illuminate\Support\Js::from((string) $kunci) }})"
                            x-on:click="close()"
                        >
                            {{ $butir['label'] }}{{ $butir['jumlah'] !== null ? ' ('.$butir['jumlah'].')' : '' }}
                        </x-filament::dropdown.list.item>
                    @endforeach
                </x-filament::dropdown.list>
            </x-filament::dropdown>
        </div>
    </div>
@endif

@if ($mode !== 'tambah')
    @include('filament.tabel.menu-lebih')
@endif

@if (count($aksi) > 0)
    @if ($mode === 'tambah')
        <div class="telaga-dt-bilah-tambah">
            @include('filament.tabel.menu-lebih')

            <div class="telaga-dt-tambah">
                <x-filament::actions :actions="$aksi" />
            </div>
        </div>
    @else
        <div class="telaga-dt-tambah">
            <x-filament::actions :actions="$aksi" />
        </div>
    @endif
@endif
