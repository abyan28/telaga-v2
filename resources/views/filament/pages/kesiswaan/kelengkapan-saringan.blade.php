{{-- Saringan isian dari Rincian per Isian (Task 14.23), tampil di atas tabel bila aktif. --}}
@if ($nama !== null)
    <div class="flex flex-wrap items-center gap-2 text-sm" data-kelengkapan-saringan>
        <span class="text-gray-600 dark:text-gray-400">Hanya murid yang isian ini kosong:</span>
        <span class="inline-flex items-center gap-1 rounded-lg bg-primary-50 py-1 pe-1 ps-2.5 font-medium text-primary-800 dark:bg-primary-500/15 dark:text-primary-300">
            {{ $nama }}
            <button type="button" wire:click="saringIsian(null)" class="inline-flex transition duration-150 active:scale-90 size-6 items-center justify-center rounded-md hover:bg-primary-100 focus-visible:outline-2 focus-visible:outline-primary-600 dark:hover:bg-primary-500/20" aria-label="Hapus saringan {{ $nama }}">
                <x-filament::icon icon="lucide-x" class="size-3.5" />
            </button>
        </span>
    </div>
@endif
