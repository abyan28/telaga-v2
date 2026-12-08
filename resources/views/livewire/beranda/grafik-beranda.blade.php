{{-- Satu kartu grafik beranda (spec 7A.2). Kartu dengan beberapa kelompok grafik menampilkannya lewat pil pilihan. --}}
<div data-kartu-grafik="{{ $kartu->value }}">
    <x-filament::section :heading="$kartu->judul()" :icon="$kartu->ikon()">
        @if ($daftarSaringan !== [])
            <div style="display: flex; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1rem;">
                @foreach ($daftarSaringan as $saring)
                    <label wire:key="saringan-{{ $kartu->value }}-{{ $saring->kunci }}" style="flex: 1 1 10rem; min-width: 0;">
                        <span class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">{{ $saring->label }}</span>
                        <x-filament::input.wrapper>
                            <x-filament::input.select wire:model.live="saringan.{{ $saring->kunci }}">
                                @foreach ($saring->pilihan as $nilai => $label)
                                    <option value="{{ $nilai }}">{{ $label }}</option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </label>
                @endforeach
            </div>
        @endif

        @php $kelompok = collect($panel)->pluck('kelompok')->filter()->unique()->values(); @endphp

        <div wire:loading.class="opacity-50" class="transition-opacity" x-data="{ kelompok: @js($kelompok->first()) }">
            @if ($kelompok->isNotEmpty())
                <div class="grafik-pil-deret" role="group" aria-label="Kelompok grafik" style="margin-bottom: 1rem;">
                    @foreach ($kelompok as $nama)
                        <button type="button" class="grafik-pil" x-on:click="kelompok = @js($nama)" x-bind:aria-pressed="kelompok === @js($nama)">{{ $nama }}</button>
                    @endforeach
                </div>

                @foreach ($kelompok as $nama)
                    <div x-show="kelompok === @js($nama)" @if (! $loop->first) style="display: none" @endif>
                        <div class="grid gap-6 md:grid-cols-2">
                            @foreach (collect($panel)->where('kelompok', $nama) as $satu)
                                <x-grafik :grafik="$satu->grafik" :judul="$satu->judul" :keterangan="$satu->keterangan" />
                            @endforeach
                        </div>
                    </div>
                @endforeach
            @else
                @foreach ($panel as $satu)
                    <x-grafik :grafik="$satu->grafik" :judul="$satu->judul" :keterangan="$satu->keterangan" />
                @endforeach
            @endif
        </div>
    </x-filament::section>
</div>
