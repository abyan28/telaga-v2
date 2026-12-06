{{-- Tagihan bertunggakan satu murid (spec 5.1), dari jatuh tempo yang paling lama. --}}
@php
    $rupiah = fn (int $n): string => \App\Support\Rupiah::format($n);
@endphp
<div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="border-b border-gray-200 text-left text-gray-500 dark:border-white/10 dark:text-gray-400">
                <th class="py-2 pe-3 font-medium">Tagihan</th>
                <th class="py-2 pe-3 font-medium">Jatuh Tempo</th>
                <th class="py-2 pe-3 text-end font-medium">Nominal</th>
                <th class="py-2 pe-3 text-end font-medium">Terbayar</th>
                <th class="py-2 text-end font-medium">Sisa</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($tagihan as $satu)
                <tr class="border-b border-gray-100 align-top dark:border-white/5">
                    <td class="py-2 pe-3">{{ $satu->nama }}</td>
                    <td class="py-2 pe-3 whitespace-nowrap">{{ $satu->jatuh_tempo->format('d/m/Y') }}</td>
                    <td class="py-2 pe-3 text-end tabular-nums">{{ $rupiah($satu->nominal) }}</td>
                    <td class="py-2 pe-3 text-end tabular-nums">{{ $rupiah($satu->terbayar) }}</td>
                    <td class="py-2 text-end font-medium tabular-nums">{{ $rupiah($satu->sisa()) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="font-semibold">
                <td class="py-2 pe-3" colspan="4">Total</td>
                <td class="py-2 text-end tabular-nums">{{ $rupiah($tagihan->sum(fn ($t) => $t->sisa())) }}</td>
            </tr>
        </tfoot>
    </table>
</div>
