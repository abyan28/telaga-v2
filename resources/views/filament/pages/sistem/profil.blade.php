<x-filament-panels::page>
    @php($akun = $this->akun())

    <x-filament::section icon="lucide-user-round">
        <x-slot name="heading">Data Akun</x-slot>
        <x-slot name="afterHeader"><x-aksi-kartu /></x-slot>
        <x-slot name="description">Nama diubah oleh Admin dan nomor HP diubah di data pegawai. Email dapat Anda ganti sendiri lewat tombol Ganti Email.</x-slot>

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
                <dd class="font-medium">{{ $akun->nomorHp() ?? '-' }}</dd>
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

            {{-- Foto diganti dengan mengeklik foto (Task 14.5); tanpa foto, lingkaran berinisial yang diklik. --}}
            @php($inisial = collect(preg_split('/\s+/', trim((string) $profil->nama)))->filter()->take(2)->map(fn (string $kata): string => mb_strtoupper(mb_substr($kata, 0, 1)))->implode(''))
            @php($bisaGantiFoto = $this->aksiTerdaftar('gantiFoto')?->isVisible())
            @capture($gambar)
                @if ($profil->urlFoto() !== null)
                    <img src="{{ $profil->urlFoto() }}" alt="Foto {{ $profil->nama }}" class="telaga-profil-foto size-24 rounded-full object-cover">
                @else
                    <span class="telaga-profil-foto telaga-profil-inisial flex size-24 items-center justify-center rounded-full bg-primary-50 text-3xl font-semibold text-primary-700 dark:bg-primary-500/15 dark:text-primary-300" aria-hidden="true">{{ $inisial }}</span>
                @endif
            @endcapture
            <div class="mb-4">
                @if ($bisaGantiFoto)
                    <button type="button" class="telaga-profil-foto-tombol" wire:click="mountAction('gantiFoto')" aria-label="{{ $profil->urlFoto() !== null ? 'Ganti foto' : 'Unggah foto' }}">
                        {{ $gambar() }}
                        <span class="telaga-profil-foto-kamera" aria-hidden="true"><x-filament::icon icon="lucide-camera" class="size-6" /></span>
                    </button>
                @else
                    {{ $gambar() }}
                @endif
            </div>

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
