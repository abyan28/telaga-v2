{{-- Kartu kemajuan Kelengkapan Data (Task 14.23): murid Aktif yang sudah lengkap, lalu kotak Menunggu Sekolah dan Menunggu Wali. --}}
@php
    $angka = fn (int $n): string => number_format($n, 0, ',', '.');
    $belum = $ringkasan['murid'] - $ringkasan['lengkap'];
    $persen = $ringkasan['murid'] === 0 ? 100 : (int) floor($ringkasan['lengkap'] * 100 / $ringkasan['murid']);
@endphp
<x-filament::section>
    <div class="grid items-center gap-6 lg:grid-cols-5" data-kelengkapan-kemajuan>
        <div class="min-w-0 lg:col-span-3">
            <h2 class="text-sm font-medium text-gray-600 dark:text-gray-400">Isian Wajib EMIS Sudah Lengkap</h2>
            <p class="mt-1 flex flex-wrap items-baseline gap-x-2 gap-y-1">
                <span class="text-3xl font-bold tabular-nums text-gray-950 dark:text-white" data-kelengkapan="lengkap">{{ $angka($ringkasan['lengkap']) }}</span>
                <span class="text-sm font-medium text-gray-600 dark:text-gray-400">dari <span data-kelengkapan="murid">{{ $angka($ringkasan['murid']) }}</span> murid {{ $waliKelas ? $namaKelas : 'Aktif' }}</span>
                <span class="rounded-md bg-primary-50 px-1.5 py-0.5 text-xs font-semibold tabular-nums text-primary-700 dark:bg-primary-500/15 dark:text-primary-300">{{ $persen }}%</span>
            </p>
            <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10" role="img" aria-label="{{ $persen }} persen lengkap">
                <div class="telaga-kelengkapan-bilah h-full rounded-full bg-primary-600 dark:bg-primary-400" style="width: {{ $persen }}%"></div>
            </div>
            <p class="mt-2 text-xs text-gray-600 dark:text-gray-400">
                @if ($ringkasan['murid'] === 0)
                    {{ $waliKelas ? 'Belum ada murid Aktif di kelas ini.' : 'Belum ada murid Aktif.' }}
                @elseif ($belum === 0)
                    Semua murid sudah lengkap.
                @else
                    {{ $angka($belum) }} murid belum lengkap.
                @endif
                @if ($ringkasan['semuaLengkap'] > 0)
                    {{ $angka($ringkasan['semuaLengkap']) }} murid sudah lengkap sampai isian opsionalnya.
                @endif
            </p>
        </div>

        <div class="lg:col-span-2">
            <div class="grid grid-cols-2 gap-3">
                <div class="rounded-xl border border-primary-200 bg-primary-50 p-3.5 dark:border-primary-500/30 dark:bg-primary-500/10" data-kelengkapan-kotak="sekolah">
                    <p class="text-sm font-semibold text-primary-800 dark:text-primary-300">Menunggu Sekolah</p>
                    <p class="mt-1 text-2xl font-bold tabular-nums text-gray-950 dark:text-white">{{ $angka($ringkasan['menungguSekolah']) }} <span class="text-xs font-medium text-gray-600 dark:text-gray-400">murid</span></p>
                    <p class="mt-0.5 text-xs text-gray-700 dark:text-gray-300">{{ $waliKelas ? 'Dapat Anda lengkapi sendiri' : 'Dilengkapi petugas lewat Ubah Murid' }}</p>
                </div>
                <div class="rounded-xl border border-warning-200 bg-warning-50 p-3.5 dark:border-warning-500/30 dark:bg-warning-500/10" data-kelengkapan-kotak="wali">
                    <p class="text-sm font-semibold text-warning-800 dark:text-warning-300">Menunggu Wali</p>
                    <p class="mt-1 text-2xl font-bold tabular-nums text-gray-950 dark:text-white">{{ $angka($ringkasan['menungguWali']) }} <span class="text-xs font-medium text-gray-600 dark:text-gray-400">murid</span></p>
                    <p class="mt-0.5 text-xs text-gray-700 dark:text-gray-300">{{ $waliKelas ? 'Ingatkan orang tua membuka portal' : 'Dilengkapi wali lewat portal' }}</p>
                </div>
            </div>
            @if ($ringkasan['keduanya'] > 0)
                <p class="mt-2 text-xs text-gray-600 dark:text-gray-400" data-kelengkapan="keduanya">Satu murid dapat masuk kedua kelompok ({{ $angka($ringkasan['keduanya']) }} murid perlu dilengkapi sekolah dan wali).</p>
            @endif
        </div>
    </div>
</x-filament::section>
