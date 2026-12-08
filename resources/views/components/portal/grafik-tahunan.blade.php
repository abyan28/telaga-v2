@props(['judul', 'grafik', 'saringan', 'keterangan' => null])
{{-- Bagian grafik satu anak di portal wali (spec 7A.4). Pilihan tahun ajaran tampil jika ada lebih dari satu. --}}
<section {{ $attributes->class('space-y-2') }} data-grafik-wali>
    <h2 class="font-semibold text-tinta">{{ $judul }}</h2>

    <x-kartu class="space-y-4">
        @if (count($saringan->pilihan) > 1)
            <x-isian.pilihan nama="tahunGrafik" label="Tahun Ajaran" wire:model.live="tahunGrafik">
                @foreach ($saringan->pilihan as $nilai => $label)
                    <option value="{{ $nilai }}" @selected((string) $nilai === $saringan->nilai)>{{ $label }}</option>
                @endforeach
            </x-isian.pilihan>
        @endif

        <div class="transisi-warna" wire:loading.class="opacity-60" wire:target="tahunGrafik">
            <x-grafik :grafik="$grafik" :keterangan="$keterangan" />
        </div>
    </x-kartu>
</section>
