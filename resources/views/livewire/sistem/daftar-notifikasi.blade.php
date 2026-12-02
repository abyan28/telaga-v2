<div class="space-y-4">
    <div class="flex items-center justify-between gap-3">
        <p class="text-sm text-redup">
            @if ($jumlahBelumDibaca > 0)
                {{ $jumlahBelumDibaca }} notifikasi belum dibaca.
            @else
                Semua notifikasi sudah dibaca.
            @endif
        </p>
        @if ($jumlahBelumDibaca > 0)
            <button type="button" wire:click="tandaiSemua" class="transisi-warna min-h-11 rounded-label px-3 text-sm font-semibold text-utama-teks hover:bg-utama-muda">
                Tandai Semua Dibaca
            </button>
        @endif
    </div>

    @if ($notifikasi->isEmpty())
        <x-keadaan.kosong judul="Belum ada notifikasi" keterangan="Kabar dari sekolah akan tampil di sini." />
    @else
        <ul class="divide-y divide-garis overflow-hidden rounded-kartu border border-garis bg-permukaan">
            @foreach ($notifikasi as $item)
                @php($dibaca = $item->read_at !== null)
                <li wire:key="notifikasi-{{ $item->id }}">
                    <button type="button" wire:click="buka('{{ $item->id }}')" class="transisi-warna flex w-full gap-3 px-4 py-3 text-left hover:bg-permukaan-2">
                        <span @class(['mt-1.5 size-2.5 shrink-0 rounded-full', 'bg-aksen' => ! $dibaca, 'bg-transparent' => $dibaca]) aria-hidden="true"></span>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-tinta">
                                {{ $item->data['title'] ?? 'Notifikasi' }}
                                @unless ($dibaca)
                                    <span class="sr-only">(belum dibaca)</span>
                                @endunless
                            </span>
                            <span class="block text-sm text-redup">{{ $item->data['body'] ?? '' }}</span>
                            <span class="mt-0.5 block text-xs text-redup">{{ $item->created_at?->translatedFormat('d F Y H:i') }}</span>
                        </span>
                    </button>
                </li>
            @endforeach
        </ul>

        {{ $notifikasi->links() }}
    @endif
</div>
