{{--
    Tombol Keluar portal wali (Task 14.24): merah, membuka konfirmasi `x-portal.konfirmasi-keluar` yang dipasang sekali
    di kerangka portal. Dipakai di dasar sidebar PC dan di dasar halaman Akun (ponsel).
--}}
<button
    type="button"
    x-data
    x-on:click="$dispatch('buka-keluar')"
    aria-haspopup="dialog"
    data-tombol-keluar
    {{ $attributes->class('telaga-tekan flex min-h-11 w-full items-center gap-3 rounded-xl px-3 text-[0.9375rem] font-semibold text-bahaya hover:bg-bahaya-muda') }}
>
    <x-heroicon-o-arrow-right-start-on-rectangle class="size-5 shrink-0" aria-hidden="true" />
    Keluar
</button>
