{{-- Strip kartu Mutasi Akun (Task 14.11). Kosong bila belum ada akun kas. --}}
@if ($akun === null)
    <x-filament::section icon="lucide-landmark">
        <p class="text-sm text-gray-600 dark:text-gray-400">Belum ada akun kas. Tambahkan akun di halaman Akun Kas lebih dulu.</p>
    </x-filament::section>
@else
    <x-strip-kartu :kartu="$kartu" nama="mutasi-akun" />
@endif
