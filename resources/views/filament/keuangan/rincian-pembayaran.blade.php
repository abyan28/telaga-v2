@php($rupiah = fn (?int $n) => \App\Support\Rupiah::format($n))
<div class="flex flex-col gap-4 text-sm">
    <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2">
        <dt class="text-gray-500 dark:text-gray-400">Status</dt>
        <dd><x-filament::badge :color="$pembayaran->status->warna()" class="w-fit">{{ $pembayaran->status->label() }}</x-filament::badge></dd>
        <dt class="text-gray-500 dark:text-gray-400">Kuitansi</dt>
        <dd>{{ $pembayaran->nomor_kuitansi ?? '-' }}</dd>
        <dt class="text-gray-500 dark:text-gray-400">Jumlah</dt>
        <dd class="font-semibold tabular-nums">{{ $rupiah($pembayaran->jumlah) }}</dd>
        <dt class="text-gray-500 dark:text-gray-400">Tanggal Bayar</dt>
        <dd>{{ $pembayaran->tanggal_bayar->format('d/m/Y') }}</dd>
        <dt class="text-gray-500 dark:text-gray-400">Kanal dan Metode</dt>
        <dd>{{ \App\Enums\Keuangan\KanalPembayaran::dari($pembayaran)->label() }}, {{ $pembayaran->metode->label() }}</dd>
        <dt class="text-gray-500 dark:text-gray-400">Akun Kas</dt>
        <dd>{{ $pembayaran->akunKas?->labelPilihan() ?? '-' }}</dd>
        @if ($pembayaran->bank_asal)
            <dt class="text-gray-500 dark:text-gray-400">Bank Asal</dt>
            <dd>{{ $pembayaran->bank_asal }}</dd>
        @endif
        @if ($pembayaran->bukti)
            <dt class="text-gray-500 dark:text-gray-400">Bukti</dt>
            <dd><a href="{{ route('berkas', ['jenis' => 'bukti-transfer', 'id' => $pembayaran->slug]) }}" target="_blank" rel="noopener" class="font-medium text-primary-600 hover:underline dark:text-primary-400">Buka bukti transfer</a></dd>
        @endif
        <dt class="text-gray-500 dark:text-gray-400">Dicatat</dt>
        <dd>{{ $pembayaran->dicatatOleh?->nama }}, {{ $pembayaran->created_at->format('d/m/Y H.i') }}</dd>
        @if ($pembayaran->diverifikasiOleh)
            <dt class="text-gray-500 dark:text-gray-400">{{ $pembayaran->status === \App\Enums\Keuangan\StatusPembayaran::Ditolak ? 'Ditolak' : 'Disahkan' }}</dt>
            <dd>{{ $pembayaran->diverifikasiOleh->nama }}{{ $pembayaran->sah_pada ? ', '.$pembayaran->sah_pada->format('d/m/Y H.i') : '' }}</dd>
        @endif
        @if ($pembayaran->alasan_tolak)
            <dt class="text-gray-500 dark:text-gray-400">Alasan Tolak</dt>
            <dd>{{ $pembayaran->alasan_tolak }}</dd>
        @endif
        @if ($pembayaran->dibatalkanOleh)
            <dt class="text-gray-500 dark:text-gray-400">Dibatalkan</dt>
            <dd>{{ $pembayaran->dibatalkanOleh->nama }}, {{ $pembayaran->dibatalkan_pada?->format('d/m/Y H.i') }}. Alasan: {{ $pembayaran->alasan_batal }}</dd>
        @endif
        @if ($pembayaran->keterangan)
            <dt class="text-gray-500 dark:text-gray-400">Keterangan</dt>
            <dd>{{ $pembayaran->keterangan }}</dd>
        @endif
    </dl>

    <table class="w-full text-left">
        <thead class="border-b border-gray-200 text-xs text-gray-500 dark:border-white/10 dark:text-gray-400">
            <tr>
                <th class="py-2 pe-3 font-medium">Tagihan</th>
                <th class="py-2 text-end font-medium">Bagian</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 dark:divide-white/5">
            @foreach ($pembayaran->tagihan as $tagihan)
                <tr>
                    <td class="py-2 pe-3">{{ $tagihan->nama }} <span class="text-gray-500 dark:text-gray-400">· {{ $tagihan->namaAnak() }}</span></td>
                    <td class="py-2 text-end tabular-nums">{{ $rupiah((int) $tagihan->pivot->jumlah) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
