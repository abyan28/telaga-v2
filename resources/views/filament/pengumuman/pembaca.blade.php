{{-- Pembaca pengumuman (spec 6.5): jumlah yang sudah membaca dan daftar yang belum, untuk ditindaklanjuti di luar sistem. --}}
@php
    $sudah = $pengumuman->penerima->filter(fn ($a): bool => $a->pivot->dibaca_pada !== null);
    $belum = $pengumuman->penerima->filter(fn ($a): bool => $a->pivot->dibaca_pada === null);
@endphp
@php
    $keterangan = fn ($akun): string => isset($anak[$akun->id]) ? ' · wali '.implode(', ', $anak[$akun->id]) : '';
@endphp
<div class="space-y-4 text-sm" data-pembaca="pengumuman">
    <p><span class="font-semibold">{{ $sudah->count() }}</span> dari <span class="font-semibold">{{ $pengumuman->penerima->count() }}</span> penerima sudah membaca.</p>
    @if ($sudah->isNotEmpty())
        <div>
            <p class="mb-1 text-xs font-medium uppercase text-gray-500 dark:text-gray-400">Sudah membaca ({{ $sudah->count() }})</p>
            <ul class="divide-y divide-gray-100 dark:divide-white/5">
                @foreach ($sudah->sortBy(fn ($a) => $a->pivot->dibaca_pada) as $akun)
                    <li class="flex justify-between gap-3 py-1" data-baris="sudah">
                        <span>{{ $akun->nama }}<span class="text-gray-500 dark:text-gray-400" data-anak>{{ $keterangan($akun) }}</span></span>
                        <span class="text-gray-500 dark:text-gray-400">{{ \Illuminate\Support\Carbon::parse($akun->pivot->dibaca_pada)->format('d/m/Y H:i') }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
    <div>
        <p class="mb-1 text-xs font-medium uppercase text-gray-500 dark:text-gray-400">Belum membaca ({{ $belum->count() }})</p>
        @if ($belum->isEmpty())
            <p class="text-gray-600 dark:text-gray-400" data-kosong>Semua penerima sudah membaca.</p>
        @else
            <ul class="divide-y divide-gray-100 dark:divide-white/5">
                @foreach ($belum as $akun)
                    <li class="py-1" data-baris="belum">{{ $akun->nama }}<span class="text-gray-500 dark:text-gray-400" data-anak>{{ $keterangan($akun) }}</span></li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
