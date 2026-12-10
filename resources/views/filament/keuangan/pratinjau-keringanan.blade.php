{{-- Pratinjau persetujuan keringanan per murid (spec 11.14): pengajuan, lalu tagihan berjalan yang disesuaikan dan yang dilewati. --}}
<div class="space-y-4 text-sm" data-rincian="pratinjau-keringanan">
    <dl class="grid grid-cols-3 gap-x-3 gap-y-2">
        <dt class="text-gray-500 dark:text-gray-400">Murid</dt>
        <dd class="col-span-2 font-medium">{{ $keringanan->murid->nama_lengkap }}</dd>
        <dt class="text-gray-500 dark:text-gray-400">Keringanan</dt>
        <dd class="col-span-2">{{ $keringanan->label() }} · {{ $keringanan->kategori->label() }}</dd>
        @if ($keringanan->sasaran === \App\Enums\Keuangan\SasaranKeringanan::Spp)
            <dt class="text-gray-500 dark:text-gray-400">Masa berlaku</dt>
            <dd class="col-span-2">{{ $keringanan->masaBerlaku() }}</dd>
        @endif
        <dt class="text-gray-500 dark:text-gray-400">Alasan</dt>
        <dd class="col-span-2">{{ $keringanan->keterangan }}</dd>
        <dt class="text-gray-500 dark:text-gray-400">Diajukan oleh</dt>
        <dd class="col-span-2">{{ $keringanan->diajukanOleh?->nama ?? '-' }}</dd>
    </dl>

    <div>
        <p class="mb-1 text-xs font-medium uppercase text-gray-500 dark:text-gray-400">Tagihan berjalan yang disesuaikan</p>
        @if ($rencana['ubah'] === [])
            <p class="text-gray-500 dark:text-gray-400" data-kosong="ubah">Tidak ada. Keringanan berlaku untuk tagihan berikutnya.</p>
        @else
            <table class="w-full">
                <thead>
                    <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10 dark:text-gray-400">
                        <th class="py-1 pe-3 text-start">Tagihan</th>
                        <th class="py-1 pe-3 text-end">Sekarang</th>
                        <th class="py-1 text-end">Menjadi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rencana['ubah'] as $baris)
                        <tr class="border-b border-gray-100 dark:border-white/5" data-baris="ubah">
                            <td class="py-1 pe-3">{{ $baris['tagihan']->nama }}</td>
                            <td class="py-1 pe-3 text-end tabular-nums">{{ \App\Support\Rupiah::format($baris['tagihan']->nominal) }}</td>
                            <td class="py-1 text-end font-medium tabular-nums">{{ \App\Support\Rupiah::format($baris['baru']) }}@if ($baris['baru'] === $baris['tagihan']->terbayar) (Lunas)@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @if ($rencana['lewati'] !== [])
        <div>
            <p class="mb-1 text-xs font-medium uppercase text-gray-500 dark:text-gray-400">Tidak disesuaikan</p>
            <ul class="space-y-1">
                @foreach ($rencana['lewati'] as $baris)
                    <li data-baris="lewati">{{ $baris['tagihan']->nama }} · {{ $baris['alasan'] }}</li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
