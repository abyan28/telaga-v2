<x-filament-panels::page>
    <x-filament::section icon="lucide-file-spreadsheet">
        <x-slot name="heading">Berkas Impor</x-slot>
        <x-slot name="description">Unduh template, isi data murid lama, lalu unggah di sini. Impor hanya menambah murid baru dan tidak mengubah murid yang sudah ada.</x-slot>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="tahun-impor" class="mb-1 block text-sm font-medium">Tahun ajaran penempatan</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select id="tahun-impor" wire:model.live="tahunId">
                        @foreach ($this->pilihanTahun() as $tahun)
                            <option value="{{ $tahun->id }}">{{ $tahun->nama }} ({{ $tahun->status->label() }})</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Murid ditempatkan di kelasnya mulai tanggal mulai tahun ajaran ini. Daftar kelas di template mengikuti tahun ini.</p>
            </div>

            <div>
                <label for="berkas-impor" class="mb-1 block text-sm font-medium">Berkas Excel (.xlsx, maksimal 5 MB, 500 baris)</label>
                <input id="berkas-impor" type="file" wire:model="berkas" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                    class="block w-full cursor-pointer rounded-lg border border-gray-300 text-sm file:mr-3 file:cursor-pointer file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm dark:border-white/20 dark:file:bg-white/10">
                <p wire:loading wire:target="berkas" class="mt-1 text-xs text-gray-500 dark:text-gray-400">Membaca dan memeriksa berkas...</p>
            </div>
        </div>
    </x-filament::section>

    @if ($galat)
        <x-filament::section icon="lucide-circle-alert" icon-color="danger">
            <x-slot name="heading">Berkas tidak dapat dipakai</x-slot>
            <p class="text-sm text-danger-600 dark:text-danger-400" role="alert">{{ $galat }}</p>
        </x-filament::section>
    @endif

    @if ($selesai)
        <x-filament::section icon="lucide-circle-check" icon-color="success">
            <x-slot name="heading">Impor selesai</x-slot>
            <p class="text-sm">{{ $selesai }}</p>
        </x-filament::section>
    @endif

    @if ($baris !== [])
        @php($kesalahan = $this->jumlahKesalahan())
        @php($peringatan = $this->jumlahPeringatan())

        <x-filament::section icon="lucide-list-checks">
            <x-slot name="heading">Pratinjau</x-slot>
            <x-slot name="description">
                {{ count($baris) }} baris, {{ $kesalahan }} kesalahan, {{ $peringatan }} peringatan.
                @if ($kesalahan > 0)
                    Perbaiki berkasnya lalu unggah ulang. Tombol Simpan Impor aktif jika tidak ada kesalahan.
                @else
                    Tidak ada kesalahan. Peringatan tidak menghalangi penyimpanan.
                @endif
            </x-slot>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10 dark:text-gray-400">
                        <tr>
                            <th class="px-3 py-2">Baris</th>
                            <th class="px-3 py-2">Nama</th>
                            <th class="px-3 py-2">Kelas</th>
                            <th class="px-3 py-2">Hasil</th>
                            <th class="px-3 py-2">Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($pratinjau as $satu)
                            <tr wire:key="baris-{{ $satu['nomor'] }}" @class(['bg-danger-50 dark:bg-danger-500/10' => $satu['kesalahan'] !== []])>
                                <td class="px-3 py-2 align-top">{{ $satu['nomor'] }}</td>
                                <td class="px-3 py-2 align-top">{{ $satu['nama'] }}</td>
                                <td class="px-3 py-2 align-top">{{ $satu['kelas'] ?? '-' }}</td>
                                <td class="whitespace-nowrap px-3 py-2 align-top">
                                    @if ($satu['kesalahan'] !== [])
                                        <x-filament::badge color="danger">Kesalahan</x-filament::badge>
                                    @elseif ($satu['peringatan'] !== [])
                                        <x-filament::badge color="warning">Peringatan</x-filament::badge>
                                    @else
                                        <x-filament::badge color="success">Siap</x-filament::badge>
                                    @endif
                                </td>
                                <td class="px-3 py-2 align-top">
                                    @foreach ($satu['kesalahan'] as $pesan)
                                        <p class="text-danger-600 dark:text-danger-400">{{ $pesan }}</p>
                                    @endforeach
                                    @foreach ($satu['peringatan'] as $pesan)
                                        <p class="text-warning-600 dark:text-warning-400">{{ $pesan }}</p>
                                    @endforeach
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-2">
                {{ $this->simpanAction }}
                <x-filament::button color="gray" size="sm" icon="lucide-x" wire:click="batalkan">Buang Berkas Ini</x-filament::button>
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
