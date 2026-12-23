{{-- Daftar anak di pemilih anak (dipakai menu PC dan lembar ponsel): pilih anak, tanda anak aktif, dan tombol Profil. --}}
<ul class="flex flex-col gap-1.5">
    @foreach ($daftar as $anak)
        @php($aktif = $anak['id'] === $terpilih['id'])
        <li wire:key="anak-{{ $anak['id'] }}" @class([
            'flex items-center gap-1.5 rounded-xl border p-1.5',
            'border-utama bg-utama-muda/50' => $aktif,
            'border-transparent' => ! $aktif,
        ])>
            <button
                type="button"
                @if ($aktif) x-on:click="buka = false" @else wire:click="pilih({{ $anak['id'] }})" @endif
                aria-pressed="{{ $aktif ? 'true' : 'false' }}"
                data-pilih-anak="{{ $anak['id'] }}"
                class="telaga-tekan flex min-h-12 min-w-0 flex-1 items-center gap-3 rounded-lg px-1.5 text-left hover:bg-permukaan-2"
                wire:loading.class="opacity-60" wire:target="pilih({{ $anak['id'] }})"
            >
                <span @class([
                    'flex size-10 shrink-0 items-center justify-center rounded-full text-[0.8125rem] font-extrabold',
                    'bg-utama text-di-atas-utama' => $aktif,
                    'bg-permukaan-2 text-redup' => ! $aktif,
                ]) aria-hidden="true">{{ \App\Livewire\Portal\PemilihAnak::inisial($anak['nama']) }}</span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-[0.9375rem] font-bold text-tinta">{{ $anak['nama'] }}</span>
                    <span class="block truncate text-[0.8125rem] text-redup">{{ $anak['kelas'] }}@if ($aktif) · sedang dilihat @endif</span>
                </span>
                <svg wire:loading wire:target="pilih({{ $anak['id'] }})" class="size-4 shrink-0 animate-spin text-utama-teks" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
            </button>
            @if ($adaProfil)
                <a href="{{ route('portal.profil-anak', $anak['slug']) }}" class="telaga-tekan flex h-10 shrink-0 items-center rounded-lg border border-garis bg-permukaan px-3 text-[0.8125rem] font-bold text-utama-teks hover:bg-permukaan-2">
                    Profil<span class="sr-only"> {{ $anak['nama'] }}</span>
                </a>
            @endif
        </li>
    @endforeach
</ul>
