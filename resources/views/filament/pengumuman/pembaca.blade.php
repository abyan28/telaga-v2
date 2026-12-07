{{-- Pembaca pengumuman (spec 6.5): jumlah yang sudah membaca dan daftar yang belum, untuk ditindaklanjuti di luar sistem. --}}
@php
    $sudah = $pengumuman->penerima->filter(fn ($a): bool => $a->pivot->dibaca_pada !== null);
    $belum = $pengumuman->penerima->filter(fn ($a): bool => $a->pivot->dibaca_pada === null);
@endphp
<div class="space-y-4 text-sm" data-pembaca="pengumuman">
    <p><span class="font-semibold">{{ $sudah->count() }}</span> dari <span class="font-semibold">{{ $pengumuman->penerima->count() }}</span> penerima sudah membaca.</p>
    <div>
        <p class="mb-1 text-xs font-medium uppercase text-gray-500 dark:text-gray-400">Belum membaca ({{ $belum->count() }})</p>
        @if ($belum->isEmpty())
            <p class="text-gray-600 dark:text-gray-400" data-kosong>Semua penerima sudah membaca.</p>
        @else
            <ul class="divide-y divide-gray-100 dark:divide-white/5">
                @foreach ($belum as $akun)
                    <li class="py-1" data-baris="belum">{{ $akun->nama }}</li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
