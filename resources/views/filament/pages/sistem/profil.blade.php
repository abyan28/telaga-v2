<x-filament-panels::page>
    @php($akun = $this->akun())

    <x-filament::section icon="lucide-user-round">
        <x-slot name="heading">Data Akun</x-slot>
        <x-slot name="description">Nama dan nomor HP diubah oleh Admin. Email dapat Anda ganti sendiri lewat tombol Ganti Email.</x-slot>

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

    @php($profil = $akun->pegawai)
    @if ($profil !== null)
        <x-filament::section icon="lucide-briefcase">
            <x-slot name="heading">Data Kepegawaian</x-slot>
            <x-slot name="description">Diubah oleh Operator atau Admin. Anda hanya dapat mengganti foto lewat tombol Unggah Foto.</x-slot>

            @if ($profil->urlFoto() !== null)
                <img src="{{ $profil->urlFoto() }}" alt="Foto {{ $profil->nama }}" class="mb-4 size-24 rounded-full object-cover">
            @endif

            <dl class="grid gap-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Jabatan</dt>
                    <dd class="font-medium">{{ $profil->jabatan ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Gelar</dt>
                    <dd class="font-medium">{{ $profil->gelar ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Status Kepegawaian</dt>
                    <dd class="font-medium">{{ $profil->status_kepegawaian?->label() ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Pendidikan Terakhir</dt>
                    <dd class="font-medium">{{ $profil->pendidikan_terakhir?->label() ?? '-' }}{{ filled($profil->jurusan) ? ', '.$profil->jurusan : '' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Mulai Mengajar</dt>
                    <dd class="font-medium">{{ $profil->mulai_mengajar?->format('d/m/Y') ?? '-' }}</dd>
                </div>
            </dl>
        </x-filament::section>
    @endif
</x-filament-panels::page>
