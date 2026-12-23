<x-layouts.portal judul="Akun" lebar="penuh">
    <livewire:sistem.akun-portal />

    {{-- Di PC, Panel Staf dan Keluar ada di dasar sidebar (Task 14.24). --}}
    <div class="mt-8 space-y-1 border-t border-garis pt-4 lg:hidden">
        @if (auth()->user()?->punyaPeranStaf())
            <a href="{{ url('/staf') }}" class="telaga-tekan flex min-h-11 items-center gap-3 rounded-xl px-3 font-semibold text-tinta hover:bg-permukaan-2">
                <x-heroicon-o-building-office-2 class="size-5 shrink-0 text-redup" aria-hidden="true" />
                Panel Staf
            </a>
        @endif
        <x-portal.tombol-keluar />
    </div>
</x-layouts.portal>
