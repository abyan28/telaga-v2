@props(['menu'])
{{--
    Navigasi bawah portal wali. Setiap menu: ['nama' => ..., 'rute' => ..., 'pola' => ..., 'ikon' => ...].
    `pola` dipakai untuk menandai menu yang sedang dibuka. Jumlah menu lima (wali) atau tiga (calon wali).
--}}
<nav aria-label="Menu utama" {{ $attributes->class('fixed inset-x-0 bottom-0 z-40 border-t border-garis bg-permukaan pb-[env(safe-area-inset-bottom)]') }}>
    <ul @class(['mx-auto grid max-w-2xl', 'grid-cols-5' => count($menu) === 5, 'grid-cols-3' => count($menu) === 3])>
        @foreach ($menu as $item)
            @php($aktif = request()->routeIs($item['pola']))
            <li>
                <a
                    href="{{ route($item['rute']) }}"
                    @if ($aktif) aria-current="page" @endif
                    @class([
                        'transisi-warna flex min-h-14 flex-col items-center justify-center gap-0.5 px-1 py-2 text-xs font-medium',
                        'text-utama-teks' => $aktif,
                        'text-redup hover:text-tinta' => ! $aktif,
                    ])
                >
                    <span @class(['flex h-7 w-14 items-center justify-center rounded-full', 'bg-utama-muda' => $aktif])>
                        <x-dynamic-component :component="'heroicon-o-'.$item['ikon']" class="size-6" />
                    </span>
                    {{ $item['nama'] }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
