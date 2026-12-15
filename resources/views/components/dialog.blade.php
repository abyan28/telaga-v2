@props(['id', 'judul'])
{{--
    Dialog memakai elemen <dialog> bawaan peramban: fokus terkunci di dalam dialog,
    bagian lain tidak dapat disentuh, dan Esc menutupnya.
    Buka dengan: x-on:click="$dispatch('buka-dialog', 'id-dialog')" atau dari Livewire:
    $this->dispatch('buka-dialog', id: 'id-dialog') (wajib bernama: parameter tanpa nama sampai
    di peramban sebagai larik). Tutup dengan tombol di dalamnya:
    x-on:click="$dispatch('tutup-dialog', 'id-dialog')".
    wire:ignore.self menjaga atribut open dari penimpaan saat Livewire menggambar ulang isi dialog
    (misalnya galat validasi), sehingga dialog tetap terbuka dan galatnya terlihat.
--}}
<dialog
    id="dialog-{{ $id }}"
    wire:ignore.self
    x-data
    x-on:buka-dialog.window="if (($event.detail?.id ?? $event.detail) === '{{ $id }}') $el.showModal()"
    x-on:tutup-dialog.window="if (($event.detail?.id ?? $event.detail) === '{{ $id }}') $el.close()"
    x-on:click="if ($event.target === $el) $el.close()"
    aria-labelledby="dialog-{{ $id }}-judul"
    {{ $attributes->class('m-auto w-[calc(100%-2rem)] max-w-md rounded-kartu border border-garis bg-permukaan p-0 text-tinta shadow-xl backdrop:bg-black/50 open:animate-masuk') }}
>
    <div class="p-6">
        <h2 id="dialog-{{ $id }}-judul" class="text-lg font-bold">{{ $judul }}</h2>
        <div class="mt-2 text-sm text-redup">{{ $slot }}</div>

        @isset($aksi)
            <div class="mt-6 flex flex-wrap justify-end gap-2">{{ $aksi }}</div>
        @endisset
    </div>
</dialog>
