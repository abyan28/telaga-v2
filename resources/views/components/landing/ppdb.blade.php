@props(['ppdb'])
{{-- Penerimaan murid baru: status dan data periode di kiri, tanya jawab di kanan. --}}
<section id="ppdb" data-bagian="ppdb" aria-labelledby="judul-ppdb">
    <div @class(['mx-auto grid max-w-6xl items-start gap-10 px-6 py-20', 'lg:grid-cols-[1fr_1.35fr]' => $ppdb['tanyaJawab']])>
        <div class="muncul space-y-4">
            <h2 id="judul-ppdb" class="text-3xl font-extrabold text-utama-teks sm:text-4xl">Penerimaan Murid Baru</h2>
            @if ($periode = $ppdb['periode'])
                <p class="text-lg">Pendaftaran tahun ajaran {{ $periode['tahun'] }} sedang dibuka{{ $periode['tutup'] ? ' sampai '.$periode['tutup'] : '' }}.</p>
                <p class="text-redup">{{ $periode['syaratUsia'] }}</p>
                @if ($periode['dokumen'])
                    <p class="text-redup">Dokumen wajib: {{ implode(', ', $periode['dokumen']) }}.</p>
                @endif
                @if ($periode['biaya'] !== null)
                    <p class="text-redup">Biaya pendaftaran: <span class="angka">{{ \App\Support\Rupiah::format($periode['biaya']) }}</span></p>
                @endif
                @if ($periode['penuh'])
                    <p class="font-semibold" data-ppdb="penuh">Kuota sudah penuh. Formulir yang dikirim masuk daftar tunggu.</p>
                @endif
                <x-tombol :href="route('ppdb.daftar')" class="min-h-12">Isi Formulir Pendaftaran</x-tombol>
            @else
                <p class="text-lg" data-ppdb="tutup">Pendaftaran belum dibuka.</p>
                @if ($ppdb['berikutnya'])
                    <p class="text-redup">Perkiraan dibuka: {{ $ppdb['berikutnya'] }}</p>
                @endif
            @endif
        </div>

        @if ($ppdb['tanyaJawab'])
            <div class="muncul divide-y divide-garis border-y border-garis">
                @foreach ($ppdb['tanyaJawab'] as $butir)
                    <x-tanya-jawab :pertanyaan="$butir['pertanyaan']"><span class="whitespace-pre-line">{{ $butir['jawaban'] }}</span></x-tanya-jawab>
                @endforeach
            </div>
        @endif
    </div>
</section>
