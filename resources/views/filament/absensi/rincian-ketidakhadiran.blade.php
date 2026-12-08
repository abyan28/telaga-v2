{{-- Rincian pengajuan ketidakhadiran pegawai dan status lama setiap hari kerja dalam rentangnya (spec 8.3). --}}
<div class="space-y-4 text-sm" data-rincian="pengajuan-ketidakhadiran">
    <dl class="grid grid-cols-3 gap-x-3 gap-y-2">
        <dt class="text-gray-500 dark:text-gray-400">Pegawai</dt>
        <dd class="col-span-2 font-medium">{{ $pengajuan->pegawai->nama }}</dd>
        <dt class="text-gray-500 dark:text-gray-400">Jenis</dt>
        <dd class="col-span-2">{{ $pengajuan->jenis->nama }}</dd>
        <dt class="text-gray-500 dark:text-gray-400">Tanggal</dt>
        <dd class="col-span-2">{{ $pengajuan->rentang() }}</dd>
        <dt class="text-gray-500 dark:text-gray-400">Keterangan</dt>
        <dd class="col-span-2">{{ $pengajuan->keterangan }}</dd>
        <dt class="text-gray-500 dark:text-gray-400">Status</dt>
        <dd class="col-span-2">{{ $pengajuan->status->label() }}@if ($pengajuan->alasan_tolak) · {{ $pengajuan->alasan_tolak }}@endif</dd>
        <dt class="text-gray-500 dark:text-gray-400">Bukti</dt>
        <dd class="col-span-2">
            @if ($pengajuan->lampiran)
                <a href="{{ route('berkas', ['jenis' => 'lampiran-ketidakhadiran', 'id' => $pengajuan->id]) }}" target="_blank" rel="noopener" class="font-medium text-primary-600 hover:underline dark:text-primary-400">Buka bukti</a>
            @elseif ($pengajuan->wajibBukti())
                <span class="text-warning-700 dark:text-warning-400" data-bukti-wajib>Belum ada. Wajib sebelum dapat diterima.</span>
            @else
                Tidak ada
            @endif
        </dd>
    </dl>

    <div>
        <p class="mb-1 text-xs font-medium uppercase text-gray-500 dark:text-gray-400">Hari kerja dalam rentang</p>
        <div class="overflow-y-auto" style="max-height: 16rem;">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10 dark:text-gray-400">
                        <th class="py-1 pe-3 text-start">Tanggal</th>
                        <th class="py-1 text-start">Status sekarang</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tanggal as $baris)
                        <tr class="border-b border-gray-100 dark:border-white/5" data-baris="tanggal">
                            <td class="py-1 pe-3">{{ $baris['tanggal']->locale('id')->translatedFormat('l, d/m/Y') }}</td>
                            <td class="py-1">{{ $baris['status'] ?? 'Belum ada' }}</td>
                        </tr>
                    @empty
                        <tr><td class="py-1 text-gray-500 dark:text-gray-400" colspan="2" data-kosong>Tidak ada hari kerja dalam rentang ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
