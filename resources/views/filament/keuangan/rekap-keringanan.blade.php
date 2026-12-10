{{-- Rekap keringanan satu tahun (spec 11.14): potongan per bulan, per kategori keringanan murid, dan keringanan tagihan. --}}
@php
    $rupiah = fn (int $n): string => $n === 0 ? '-' : \App\Support\Rupiah::format($n);
@endphp
<div class="space-y-4" data-laporan="keringanan">
    <x-filament::section icon="lucide-badge-percent">
        <x-slot name="heading">Rekap Keringanan {{ $rekap['tahun'] }}</x-slot>
        <x-slot name="description">
            Keringanan bukan pemasukan dan tidak masuk kas. SPP dihitung menurut bulannya, tagihan sekali bayar menurut bulan jatuh tempo,
            dan keringanan tagihan (satu tagihan atau tunggakan) menurut tanggal dicatat. Tagihan yang dibatalkan tidak dihitung.
        </x-slot>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10 dark:text-gray-400">
                        <th class="py-2 pe-3 text-start">Bulan</th>
                        @foreach ($rekap['kolom'] as $judul)
                            <th class="py-2 pe-3 text-end">{{ $judul }}</th>
                        @endforeach
                        <th class="py-2 text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rekap['baris'] as $bulan => $isi)
                        <tr class="border-b border-gray-100 dark:border-white/5" data-bulan="{{ $bulan }}">
                            <td class="py-2 pe-3">{{ \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $bulan.'-01')->locale('id')->translatedFormat('F') }}</td>
                            @foreach ($rekap['kolom'] as $kunci => $judul)
                                <td class="py-2 pe-3 text-end tabular-nums">{{ $rupiah($isi['nilai'][$kunci]) }}</td>
                            @endforeach
                            <td class="py-2 text-end font-medium tabular-nums">{{ $rupiah($isi['total']) }}</td>
                        </tr>
                    @endforeach
                    <tr class="font-semibold" data-baris="total">
                        <td class="py-2 pe-3">Total</td>
                        @foreach ($rekap['kolom'] as $kunci => $judul)
                            <td class="py-2 pe-3 text-end tabular-nums">{{ $rupiah($rekap['total'][$kunci]) }}</td>
                        @endforeach
                        <td class="py-2 text-end tabular-nums">{{ $rupiah($rekap['jumlah']) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </x-filament::section>
</div>
