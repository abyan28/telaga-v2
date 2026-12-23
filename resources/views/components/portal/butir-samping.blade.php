@props(['item', 'tanda' => null])
{{--
    Satu butir sidebar portal di PC (Task 14.24): ikon, nama, dan penanda angka (kuning, merah jika ada yang lewat jatuh
    tempo). `item` berbentuk sama dengan butir menu bawah: nama, rute, pola, ikon.
--}}
@php($aktif = request()->routeIs(...(array) $item['pola']))
<a
    href="{{ route($item['rute']) }}"
    @if ($aktif) aria-current="page" @endif
    @class([
        'telaga-tekan flex min-h-11 items-center gap-3 rounded-xl px-3 text-[0.9375rem] font-semibold',
        'bg-utama-muda text-utama-teks' => $aktif,
        'text-redup hover:bg-permukaan-2 hover:text-tinta' => ! $aktif,
    ])
>
    <x-dynamic-component :component="'heroicon-o-'.$item['ikon']" class="telaga-ikon-butir size-5 shrink-0" aria-hidden="true" />
    <span class="min-w-0 flex-1 truncate">{{ $item['nama'] }}</span>
    @if ($tanda)
        <span @class([
            'flex h-5 min-w-5 items-center justify-center rounded-full px-1.5 text-[0.6875rem] font-bold leading-none',
            'bg-bahaya text-di-atas-bahaya' => $tanda['lewat'],
            'bg-peringatan-muda text-peringatan-teks ring-1 ring-peringatan-teks/40' => ! $tanda['lewat'],
        ]) aria-hidden="true">{{ $tanda['jumlah'] > 99 ? '99+' : $tanda['jumlah'] }}</span>
        <span class="sr-only">, {{ $tanda['jumlah'] }} perlu ditindak{{ $tanda['lewat'] ? ', ada yang lewat jatuh tempo' : '' }}</span>
    @endif
</a>
