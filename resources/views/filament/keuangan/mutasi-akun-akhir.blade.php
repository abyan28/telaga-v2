{{-- Baris Saldo akhir, total masuk, dan total keluar tepat di bawah tabel Mutasi Akun (Task 14.11). --}}
@if ($ringkasan !== null)
    <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-1 rounded-xl bg-white px-4 py-3 text-sm font-semibold shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" data-baris="saldo-akhir">
        <span class="text-gray-950 dark:text-white">Saldo akhir · sampai {{ $sampai->format('d/m/Y') }}</span>
        <span class="flex flex-wrap items-center gap-x-6 gap-y-1 tabular-nums">
            <span class="text-success-800 dark:text-success-300">Masuk +{{ \App\Support\Rupiah::format($ringkasan['masuk']) }}</span>
            <span class="text-danger-800 dark:text-danger-300">Keluar −{{ \App\Support\Rupiah::format($ringkasan['keluar']) }}</span>
            <span class="text-gray-950 dark:text-white">{{ \App\Support\Rupiah::format($ringkasan['saldoAkhir']) }}</span>
        </span>
    </div>
@endif
