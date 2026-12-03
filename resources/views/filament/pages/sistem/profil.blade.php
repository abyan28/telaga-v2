<x-filament-panels::page>
    @php($akun = $this->akun())

    <x-filament::section icon="lucide-user-round">
        <x-slot name="heading">Data Akun</x-slot>
        <x-slot name="description">Nama, email, dan nomor HP diubah oleh Admin. Email dapat Anda ganti sendiri lewat tombol Ganti email.</x-slot>

        <dl class="grid gap-4 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-gray-500 dark:text-gray-400">Nama</dt>
                <dd class="font-medium">{{ $akun->nama }}</dd>
            </div>
            <div>
                <dt class="text-gray-500 dark:text-gray-400">Email</dt>
                <dd class="font-medium break-all">{{ $akun->email }}</dd>
            </div>
            <div>
                <dt class="text-gray-500 dark:text-gray-400">Username</dt>
                <dd class="font-medium">{{ $akun->username ?? 'Belum dibuat' }}</dd>
            </div>
            <div>
                <dt class="text-gray-500 dark:text-gray-400">Nomor HP</dt>
                <dd class="font-medium">{{ $akun->no_hp ?? '-' }}</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-gray-500 dark:text-gray-400">Peran</dt>
                <dd class="font-medium">{{ $akun->peran->pluck('nama')->join(', ') ?: '-' }}</dd>
            </div>
        </dl>
    </x-filament::section>
</x-filament-panels::page>
