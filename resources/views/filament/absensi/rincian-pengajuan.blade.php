{{-- Rincian pengajuan izin atau sakit dan status absensi lama pada setiap hari efektif dalam rentangnya (spec 6.3). --}}
<div class="space-y-4 text-sm" data-rincian="pengajuan-izin">
    <dl class="grid grid-cols-3 gap-x-3 gap-y-2">
        <dt class="text-gray-500 dark:text-gray-400">Murid</dt>
        <dd class="col-span-2 font-medium">{{ $pengajuan->murid->nama_lengkap }} · {{ $pengajuan->kelas->nama }}</dd>
        <dt class="text-gray-500 dark:text-gray-400">Jenis</dt>
        <dd class="col-span-2">{{ $pengajuan->jenis->label() }}</dd>
        <dt class="text-gray-500 dark:text-gray-400">Tanggal</dt>
        <dd class="col-span-2">{{ \App\Actions\Absensi\KabariPengajuanIzin::rentang($pengajuan) }}</dd>
        <dt class="text-gray-500 dark:text-gray-400">Keterangan</dt>
        <dd class="col-span-2">{{ $pengajuan->keterangan }}</dd>
        <dt class="text-gray-500 dark:text-gray-400">Status</dt>
        <dd class="col-span-2">{{ $pengajuan->status->label() }}@if ($pengajuan->alasan_tolak) · {{ $pengajuan->alasan_tolak }}@endif</dd>
        @if ($pengajuan->lampiran)
            <dt class="text-gray-500 dark:text-gray-400">Lampiran</dt>
            <dd class="col-span-2"><a href="{{ route('berkas', ['jenis' => 'lampiran-izin', 'id' => $pengajuan->slug]) }}" target="_blank" rel="noopener" class="font-medium text-primary-600 hover:underline dark:text-primary-400">Buka lampiran</a></dd>
        @endif
    </dl>

    <div>
        <p class="mb-1 text-xs font-medium uppercase text-gray-500 dark:text-gray-400">Hari efektif dalam rentang</p>
        @if ($tanggal === [])
            <p class="text-gray-600 dark:text-gray-400" data-kosong>Tidak ada hari efektif dalam rentang ini, jadi tidak ada absensi yang diisi.</p>
        @else
            <table class="w-full">
                <thead>
                    <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10 dark:text-gray-400">
                        <th class="py-1 pe-3 text-start">Tanggal</th>
                        <th class="py-1 text-start">Status lama</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tanggal as $baris)
                        <tr class="border-b border-gray-100 dark:border-white/5" data-baris="tanggal">
                            <td class="py-1 pe-3">{{ $baris['tanggal']->locale('id')->translatedFormat('l, d/m/Y') }}</td>
                            <td class="py-1">{{ $baris['status'] ?? 'Belum ada' }}@if ($baris['keterangan']) · {{ $baris['keterangan'] }}@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
