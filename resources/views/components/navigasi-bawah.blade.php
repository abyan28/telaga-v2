@props(['menu', 'penanda' => []])
{{--
    Navigasi bawah portal wali. Setiap menu: ['nama' => ..., 'rute' => ..., 'pola' => ..., 'ikon' => ...].
    `pola` dipakai untuk menandai menu yang sedang dibuka. Jumlah menu enam (wali) atau tiga (calon wali), muat di 320 px.
    `penanda` berisi ['rute' => ['jumlah' => ..., 'lewat' => ...]]: angka kuning, merah jika ada yang lewat jatuh tempo.
--}}
<nav aria-label="Menu utama" {{ $attributes->class('fixed inset-x-0 bottom-0 z-40 border-t border-garis bg-permukaan pb-[env(safe-area-inset-bottom)]') }}>
    <ul @class(['mx-auto grid max-w-2xl', 'grid-cols-6' => count($menu) === 6, 'grid-cols-3' => count($menu) === 3])>
        @foreach ($menu as $item)
            @php($aktif = request()->routeIs(...(array) $item['pola']))
            @php($tanda = $penanda[$item['rute']] ?? null)
            <li class="min-w-0">
                <a
                    href="{{ route($item['rute']) }}"
                    @if ($aktif) aria-current="page" @endif
                    @class([
                        'transisi-warna flex min-h-14 flex-col items-center justify-center gap-0.5 py-2 text-xs font-medium',
                        'text-utama-teks' => $aktif,
                        'text-redup hover:text-tinta' => ! $aktif,
                    ])
                >
                    <span @class(['relative flex h-7 w-12 items-center justify-center rounded-full', 'bg-utama-muda' => $aktif])>
                        <x-dynamic-component :component="'heroicon-o-'.$item['ikon']" class="size-6" />
                        @if ($tanda)
                            <span @class([
                                'absolute -top-1 right-0 flex h-4 min-w-4 items-center justify-center rounded-full px-1 text-[10px] font-bold leading-none',
                                'bg-bahaya text-di-atas-bahaya' => $tanda['lewat'],
                                'bg-peringatan-muda text-peringatan-teks ring-1 ring-peringatan-teks/40' => ! $tanda['lewat'],
                            ]) aria-hidden="true">{{ $tanda['jumlah'] > 9 ? '9+' : $tanda['jumlah'] }}</span>
                        @endif
                    </span>
                    {{ $item['nama'] }}
                    @if ($tanda)
                        <span class="sr-only">, {{ $tanda['jumlah'] }} perlu ditindak{{ $tanda['lewat'] ? ', ada yang lewat jatuh tempo' : '' }}</span>
                    @endif
                </a>
            </li>
        @endforeach
    </ul>
</nav>
