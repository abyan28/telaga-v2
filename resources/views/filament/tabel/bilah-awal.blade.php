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
                @class(['telaga-dt-pil-butir', 'telaga-dt-pil-aktif' => $tabAktif === (string) $kunci])
            >
                <span>{{ $butir['label'] }}</span>
                @if ($butir['jumlah'] !== null)
                    <span class="telaga-dt-pil-jumlah">{{ $butir['jumlah'] }}</span>
                @endif
            </button>
        @endforeach
    </div>
@endif

@if (count($aksi) > 0)
    @if ($mode === 'tambah')
        <div class="telaga-dt-bilah-tambah">
            <x-filament::actions :actions="$aksi" />
        </div>
    @else
        <div class="telaga-dt-tambah">
            <x-filament::actions :actions="$aksi" />
        </div>
    @endif
@endif
