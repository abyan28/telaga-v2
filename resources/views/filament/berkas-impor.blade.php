{{--
    Pemilih berkas Excel untuk halaman impor (Impor Murid, Impor Tunggakan, Impor Saldo Tabungan).
    Tombol bawaan input file mengikuti bahasa peramban ("Choose File"), jadi input disembunyikan dan
    diganti tombol berbahasa Indonesia beserta nama berkas yang dipilih.
--}}
<div x-data="{ nama: null }" x-on:livewire-upload-error="nama = null">
    <label for="berkas-impor" class="mb-1 block text-sm font-medium">Berkas Excel</label>
    <div class="flex flex-wrap items-center gap-3 rounded-lg has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-primary-600">
        <x-filament::button tag="label" for="berkas-impor" color="gray" icon="lucide-upload" class="cursor-pointer">
            Pilih Berkas
            <input id="berkas-impor" type="file" wire:model="berkas" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                class="sr-only" x-on:change="nama = $event.target.files[0]?.name ?? null">
        </x-filament::button>
        <span class="min-w-0 truncate text-sm text-gray-500 dark:text-gray-400" x-text="nama ?? 'Belum ada berkas dipilih'">Belum ada berkas dipilih</span>
    </div>
    {{-- Keterangan berkas di bawah tombol unggah, bukan di samping judul isian (Task 14.6, catatan 132). --}}
    <p class="mt-1.5 text-xs text-gray-500 dark:text-gray-400">Format .xlsx, maksimal 5 MB, 500 baris.</p>
    <p wire:loading wire:target="berkas" class="mt-1 text-xs text-gray-500 dark:text-gray-400">Membaca dan memeriksa berkas...</p>
</div>
