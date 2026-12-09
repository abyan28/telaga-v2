@props([
    'nama',
    'label',
    'accept' => 'image/jpeg,image/png,image/webp',
    'batasMb' => 5,
    'formatTeks' => 'JPG, PNG, atau WebP',
    'petunjuk' => null,
    'galat' => null,
    'wajib' => false,
])
{{--
    Unggah berkas dengan pratinjau foto dan batas ukuran (arsi 5). Batas ukuran dan format
    di sini hanya membantu pengguna lebih cepat. Pemeriksaan yang sebenarnya dilakukan server.
    Atribut wire:model diteruskan ke <input type="file">.
    Validasi di peramban: wajib dipilih, format sesuai $accept, dan ukuran tidak melebihi batas. Berkas yang
    ditolak langsung dikosongkan dan alasannya ditulis di bawah kotak.
--}}
@php
    $id = $attributes->get('id', 'unggah-'.str_replace(['.', '[', ']'], '-', $nama));
    $pesan = $galat ?? ($errors ?? new \Illuminate\Support\ViewErrorBag)->first($nama);
    $deskripsi = collect([$id.'-batas', $pesan ? $id.'-galat' : null])->filter()->implode(' ');
@endphp
<div
    {{ $attributes->only('class') }}
    x-data="{
        batas: {{ (int) $batasMb }} * 1024 * 1024,
        diterima: @js(array_values(array_filter(array_map('trim', explode(',', mb_strtolower($accept)))))),
        formatTeks: @js($formatTeks),
        formatBoleh(berkas) {
            const jenis = berkas.type.toLowerCase();
            const nama = berkas.name.toLowerCase();

            return this.diterima.some((aturan) => aturan.startsWith('.')
                ? nama.endsWith(aturan)
                : (aturan.endsWith('/*') ? jenis.startsWith(aturan.slice(0, -1)) : jenis === aturan));
        },
        nama: null,
        pratinjau: null,
        galatLokal: null,
        pilih(event) {
            const berkas = event.target.files[0];
            event.target.setCustomValidity('');
            this.galatLokal = null;
            this.nama = null;
            if (this.pratinjau) { URL.revokeObjectURL(this.pratinjau); this.pratinjau = null; }
            if (! berkas) return;
            if (! this.formatBoleh(berkas)) {
                this.galatLokal = 'Format berkas tidak didukung. Gunakan ' + this.formatTeks + '.';
                event.target.value = '';
                return;
            }
            if (berkas.size > this.batas) {
                this.galatLokal = 'Ukuran berkas melebihi {{ (int) $batasMb }} MB. Pilih berkas yang lebih kecil.';
                event.target.value = '';
                return;
            }
            this.nama = berkas.name;
            if (berkas.type.startsWith('image/')) this.pratinjau = URL.createObjectURL(berkas);
        },
    }"
>
    <label for="{{ $id }}" class="mb-1.5 block text-sm font-semibold text-tinta">
        {{ $label }}
        @if ($wajib)
            <span class="text-bahaya" aria-hidden="true">*</span>
            <span class="sr-only">(wajib diisi)</span>
        @endif
    </label>

    <label
        for="{{ $id }}"
        @class([
            'transisi-warna flex min-h-28 cursor-pointer flex-col items-center justify-center gap-2 rounded-kartu border-2 border-dashed bg-permukaan px-4 py-5 text-center hover:bg-permukaan-2 focus-within:outline focus-within:outline-3 focus-within:outline-offset-2 focus-within:outline-utama-teks',
            'border-bahaya animate-getar' => $pesan,
            'border-garis' => ! $pesan,
        ])
    >
        <template x-if="pratinjau">
            {{-- Berkas berekstensi gambar yang isinya bukan gambar tidak dapat ditampilkan: pratinjaunya dibuang, bukan dibiarkan rusak (T3). --}}
            <img x-bind:src="pratinjau" x-on:error="URL.revokeObjectURL(pratinjau); pratinjau = null; nama = null" alt="Pratinjau berkas yang dipilih" class="max-h-40 rounded-kontrol object-contain">
        </template>
        <template x-if="! pratinjau">
            <x-heroicon-o-arrow-up-tray class="size-7 text-utama-teks" aria-hidden="true" />
        </template>
        <span class="text-sm font-semibold text-tinta" x-text="nama ?? 'Pilih berkas'">Pilih berkas</span>
        <span id="{{ $id }}-batas" class="text-xs text-redup">{{ $formatTeks }}, paling besar {{ (int) $batasMb }} MB</span>

        <input
            id="{{ $id }}"
            type="file"
            name="{{ $nama }}"
            accept="{{ $accept }}"
            class="sr-only"
            x-on:change="pilih($event)"
            @required($wajib)
            x-on:invalid="$el.setCustomValidity(''); $el.setCustomValidity(window.pesanBawaanPeramban?.($el) ?? '')"
            @if ($pesan) aria-invalid="true" @endif
            aria-describedby="{{ $deskripsi }}"
            {{ $attributes->except(['class', 'id']) }}
        >
    </label>

    @if ($petunjuk)
        <p class="mt-1.5 text-sm text-redup">{{ $petunjuk }}</p>
    @endif

    <p x-show="galatLokal" x-cloak x-text="galatLokal" role="alert" class="mt-1.5 text-sm font-medium text-bahaya"></p>
    {{-- Saat peramban sudah menolak berkas, pesan server yang sama maknanya disembunyikan agar tidak dobel (T4). --}}
    <div x-show="! galatLokal" x-cloak>
        <x-isian.galat :id="$id" :pesan="$pesan" />
    </div>
</div>
