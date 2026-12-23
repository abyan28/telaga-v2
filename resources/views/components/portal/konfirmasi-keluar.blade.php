{{--
    Konfirmasi "Keluar dari TELAGA?" (Task 14.24, keputusan 168): lembar dari bawah di ponsel, jendela di tengah mulai
    1024 px. Dibuka oleh peristiwa `buka-keluar`. Keluar tetap lewat formulir POST ke rute logout.
--}}
<div
    x-data="{ buka: false }"
    x-on:buka-keluar.window="buka = true"
    x-on:keydown.escape.window="buka = false"
    x-show="buka"
    x-cloak
    class="fixed inset-0 z-[60] flex items-end justify-center lg:items-center lg:p-6"
    role="presentation"
>
    <div
        x-show="buka"
        x-transition:enter="transition-opacity duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:leave="transition-opacity duration-150"
        x-transition:leave-end="opacity-0"
        x-on:click="buka = false"
        class="absolute inset-0 bg-black/45"
        aria-hidden="true"
    ></div>
    <div
        x-show="buka"
        x-trap.noscroll="buka"
        x-transition:enter="telaga-lembar-masuk"
        x-transition:leave="telaga-lembar-keluar"
        role="alertdialog"
        aria-modal="true"
        aria-labelledby="judul-keluar"
        aria-describedby="isi-keluar"
        class="relative w-full rounded-t-[1.375rem] bg-permukaan px-5 pb-[calc(1.5rem+env(safe-area-inset-bottom))] pt-3.5 lg:max-w-sm lg:rounded-kartu lg:p-6"
    >
        <div class="mx-auto mb-4 h-1 w-10 rounded-full bg-garis lg:hidden" aria-hidden="true"></div>
        <h2 id="judul-keluar" class="text-lg font-extrabold text-tinta">Keluar dari {{ $pengaturan->namaAplikasi() }}?</h2>
        <p id="isi-keluar" class="mt-1.5 text-sm text-redup">Anda perlu Login lagi untuk membuka portal.</p>
        <form method="POST" action="{{ route('logout') }}" class="mt-5 flex flex-col-reverse gap-2 lg:flex-row lg:justify-end">
            @csrf
            <button type="button" x-on:click="buka = false" class="telaga-tekan inline-flex min-h-11 items-center justify-center rounded-kontrol border border-garis px-4 font-semibold text-tinta hover:bg-permukaan-2">Batal</button>
            <button type="submit" data-kirim-keluar class="telaga-tekan inline-flex min-h-11 items-center justify-center gap-2 rounded-kontrol bg-bahaya px-4 font-semibold text-di-atas-bahaya hover:bg-bahaya/90">
                <x-heroicon-o-arrow-right-start-on-rectangle class="size-5" aria-hidden="true" />
                Keluar
            </button>
        </form>
    </div>
</div>
