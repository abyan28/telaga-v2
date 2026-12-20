{{-- Daftar murid yang akan ditagih di jendela Buat SPP (Task 14.10, catatan 175). Data dari BuatSppBulanan::ringkasan(). --}}
@php($murid = $ringkasan['murid'])
@if ($ringkasan['nama'] !== '')
    <div class="rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-white/10 dark:bg-white/5" data-daftar-spp>
        @if ($murid->isEmpty())
            <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">Tidak ada yang perlu ditagih</p>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Semua murid wajib SPP sudah punya {{ $ringkasan['nama'] }}.</p>
        @else
            <p class="mb-2 text-[13px] font-semibold text-gray-700 dark:text-gray-200">Akan ditagih: {{ $murid->count() }} murid</p>
            <ul class="list-disc space-y-0.5 ps-5 text-sm text-gray-950 dark:text-white">
                @foreach ($murid as $satu)
                    <li>{{ $satu['nama'] }} @if ($satu['kelas'])<span class="text-gray-500 dark:text-gray-400">· {{ $satu['kelas'] }}</span>@endif</li>
                @endforeach
            </ul>
            <p class="mt-2 text-[13px] text-gray-500 dark:text-gray-400">
                {{ \App\Support\Rupiah::format($ringkasan['nominal'] ?? 0) }} per murid, jatuh tempo {{ $ringkasan['jatuh_tempo']?->format('d/m/Y') }}. Wali dikabari lewat notifikasi portal dan email.
            </p>
        @endif
    </div>
@endif
