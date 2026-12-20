{{--
    Pesan sementara (toast). Pasang satu kali di layout. Munculkan dengan (pesan galat juga menggulir ke isian pertama yang aria-invalid):
    - Livewire: $this->dispatch('toast', pesan: 'Tersimpan.', jenis: 'sukses');
    - JavaScript: $dispatch('toast', { pesan: 'Gagal menyimpan.', jenis: 'galat' })
    - Setelah pindah halaman: session()->flash('toast', ['pesan' => '...', 'jenis' => 'sukses']).
    jenis: sukses | galat | info. Hilang sendiri setelah 5 detik (galat 10 detik), dan dapat ditutup.
--}}
<div
    x-data="{
        daftar: [],
        tambah(detail) {
            const item = { id: Date.now() + Math.random(), pesan: detail.pesan ?? '', jenis: detail.jenis ?? 'info' };
            this.daftar.push(item);
            setTimeout(() => this.hapus(item.id), item.jenis === 'galat' ? 10000 : 5000);
            if (item.jenis === 'galat') this.keIsianBermasalah();
        },
        // Pesan galat dari formulir: gulirkan ke isian pertama yang ditandai bermasalah dan fokuskan (T5).
        keIsianBermasalah() {
            setTimeout(() => {
                const isian = document.querySelector('[aria-invalid=true]');
                if (! isian) return;
                isian.scrollIntoView({ block: 'center' });
                isian.focus({ preventScroll: true });
            }, 200);
        },
        hapus(id) { this.daftar = this.daftar.filter((item) => item.id !== id); },
    }"
    x-on:toast.window="tambah($event.detail)"
    @if (session()->has('toast')) x-init="tambah(@js(session('toast')))" @endif
    class="pointer-events-none fixed inset-x-0 top-16 z-50 flex flex-col items-center gap-2 px-4 sm:items-end"
>
    <template x-for="item in daftar" :key="item.id">
        <div
            x-transition.opacity.duration.200ms
            x-bind:role="item.jenis === 'galat' ? 'alert' : 'status'"
            class="pointer-events-auto flex w-full max-w-sm animate-masuk items-start gap-3 rounded-kartu border border-garis bg-permukaan p-4 shadow-lg"
        >
            <span
                class="mt-0.5 size-2.5 shrink-0 rounded-full"
                x-bind:class="{ 'bg-sukses-teks': item.jenis === 'sukses', 'bg-bahaya': item.jenis === 'galat', 'bg-utama': item.jenis === 'info' }"
                aria-hidden="true"
            ></span>
            <p class="flex-1 text-sm font-medium text-tinta" x-text="item.pesan"></p>
            <button type="button" x-on:click="hapus(item.id)" aria-label="Tutup pesan" class="-m-2 flex size-11 items-center justify-center rounded-kontrol text-redup hover:text-tinta">
                <x-heroicon-o-x-mark class="size-5" />
            </button>
        </div>
    </template>
</div>
