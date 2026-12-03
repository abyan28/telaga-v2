{{-- Riwayat mutasi tabungan satu murid (spec 3.7), terbaru di atas, dengan saldo berjalan. --}}
@php
    $rupiah = fn (?int $n): string => $n === null ? '' : \App\Support\Rupiah::format($n);
@endphp
<div class="overflow-x-auto">
    @if ($baris === [])
        <p class="text-sm text-gray-500 dark:text-gray-400">Belum ada mutasi. Saldo Rp0.</p>
    @else
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-gray-200 text-left text-gray-500 dark:border-white/10 dark:text-gray-400">
                    <th class="py-2 pe-3 font-medium">Tanggal</th>
                    <th class="py-2 pe-3 font-medium">Jenis</th>
                    <th class="py-2 pe-3 font-medium">Keterangan</th>
                    <th class="py-2 pe-3 text-end font-medium">Masuk</th>
                    <th class="py-2 pe-3 text-end font-medium">Keluar</th>
                    <th class="py-2 text-end font-medium">Saldo</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($baris as $satu)
                    <tr class="border-b border-gray-100 align-top dark:border-white/5">
                        <td class="py-2 pe-3 whitespace-nowrap">{{ $satu['tanggal'] }}</td>
                        <td class="py-2 pe-3 whitespace-nowrap">
                            {{ $satu['jenis'] }}
                            @if ($satu['keadaan'] !== null)
                                <span class="ms-1 rounded-md bg-gray-100 px-1.5 py-0.5 text-xs text-gray-600 dark:bg-white/10 dark:text-gray-300">{{ $satu['keadaan'] }}</span>
                            @endif
                        </td>
                        <td class="py-2 pe-3">{{ $satu['keterangan'] }}</td>
                        <td class="py-2 pe-3 text-end tabular-nums">{{ $rupiah($satu['masuk']) }}</td>
                        <td class="py-2 pe-3 text-end tabular-nums">{{ $rupiah($satu['keluar']) }}</td>
                        <td class="py-2 text-end font-medium tabular-nums">{{ $rupiah($satu['saldo']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
