{{-- Baris Saldo awal di atas tabel Mutasi Akun (Task 14.11). --}}
<div class="flex items-center justify-between gap-3 border-b border-gray-200 bg-gray-50 px-4 py-2 text-sm font-semibold dark:border-white/10 dark:bg-white/5" data-baris="saldo-awal">
    <span class="text-gray-950 dark:text-white">Saldo awal · sebelum {{ $dari->format('d/m/Y') }}</span>
    <span class="tabular-nums text-gray-950 dark:text-white">{{ \App\Support\Rupiah::format($saldoAwal) }}</span>
</div>
