{{--
    Kepala profil bersama (Task 11.7): foto bulat, nama, lencana, dan baris keterangan. Tampil di atas semua tab.
    Task 14.5: tombol aksi halaman ada di kanan kartu ini (utama, satu tombol kedua, dan menu ⋯), dan foto diganti
    dengan mengeklik foto bila halaman punya aksi gantiFoto yang boleh dipakai.
--}}
@php
    $inisial = collect(preg_split('/\s+/', trim((string) $nama)))->filter()->take(2)->map(fn (string $kata): string => mb_strtoupper(mb_substr($kata, 0, 1)))->implode('');
    $halaman = isset($getLivewire) ? $getLivewire() : $this;
    $bisaGantiFoto = method_exists($halaman, 'aksiTerdaftar') && $halaman->aksiTerdaftar('gantiFoto')?->isVisible();
@endphp

<x-filament::section class="telaga-profil-kepala">
    <div class="flex flex-wrap items-center gap-4">
        @capture($gambar)
            @if (filled($foto))
                <img src="{{ $foto }}" alt="Foto {{ $nama }}" class="telaga-profil-foto size-20 shrink-0 rounded-full object-cover ring-2 ring-gray-950/5 dark:ring-white/10" />
            @else
                <span class="telaga-profil-foto telaga-profil-inisial flex size-20 shrink-0 items-center justify-center rounded-full bg-primary-50 text-2xl font-semibold text-primary-700 ring-2 ring-gray-950/5 dark:bg-primary-500/15 dark:text-primary-300 dark:ring-white/10" aria-hidden="true">{{ $inisial }}</span>
            @endif
        @endcapture

        @if ($bisaGantiFoto)
            <button
                type="button"
                class="telaga-profil-foto-tombol"
                wire:click="mountAction('gantiFoto')"
                aria-label="{{ filled($foto) ? 'Ganti foto' : 'Unggah foto' }} {{ $nama }}"
            >
                {{ $gambar() }}
                <span class="telaga-profil-foto-kamera" aria-hidden="true"><x-filament::icon icon="lucide-camera" class="size-6" /></span>
            </button>
        @else
            {{ $gambar() }}
        @endif

        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                <h2 class="telaga-profil-nama text-xl font-semibold leading-tight text-gray-950 dark:text-white">{{ $nama }}</h2>
                @if ($lencana)
                    <x-filament::badge :color="$lencana['warna']" class="w-fit">{{ $lencana['label'] }}</x-filament::badge>
                @endif
            </div>
            @if ($baris !== [])
                <p class="telaga-profil-baris mt-1 text-sm text-gray-500 dark:text-gray-400">{{ implode(' · ', $baris) }}</p>
            @endif
        </div>

        @if (($denganAksi ?? true) && method_exists($halaman, 'aksiKartu'))
            <x-aksi-kartu class="ms-auto" />
        @endif
    </div>
</x-filament::section>
