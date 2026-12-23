{{-- Daftar penanda ${…} untuk berkas Word surat, dikelompokkan, dengan tombol salin per penanda (alur 11). --}}
@php
    use App\Enums\Surat\SumberDataSurat;
    use App\Support\Surat\PenandaSurat;

    /** @var SumberDataSurat|null $sumber */
    $kelompok = $sumber === null ? [] : array_filter([
        'Diisi saat terbit' => PenandaSurat::TERBIT,
        'Data sekolah' => PenandaSurat::UMUM,
        'Data murid' => $sumber === SumberDataSurat::Murid ? PenandaSurat::MURID : [],
        'Data pegawai' => $sumber === SumberDataSurat::Pegawai ? PenandaSurat::PEGAWAI : [],
    ]);
@endphp

<div class="telaga-penanda">
    @if ($kelompok === [])
        <p class="text-sm text-gray-500 dark:text-gray-400">Pilih jenis surat untuk melihat penanda yang dapat dipakai.</p>
    @else
        <p class="text-sm text-gray-600 dark:text-gray-300">
            Ketik penanda ini di berkas Word. Sistem menggantinya dengan data. <code>${nomor}</code> wajib ada, dan <code>${ttd}</code> diganti gambar tanda tangan serta stempel saat terbit.
        </p>

        @foreach ($kelompok as $judul => $daftar)
            <section class="telaga-penanda-kelompok" aria-label="{{ $judul }}">
                <h3 class="telaga-penanda-judul">{{ $judul }}</h3>
                <ul role="list">
                    @foreach ($daftar as $kunci => $label)
                        <li class="telaga-penanda-baris" wire:key="penanda-{{ $kunci }}">
                            <span class="min-w-0">
                                <code class="telaga-penanda-kode">${{ '{' }}{{ $kunci }}{{ '}' }}</code>
                                <span class="telaga-penanda-label">{{ $label }}</span>
                            </span>
                            <button
                                type="button"
                                class="telaga-penanda-salin"
                                x-data="{ tersalin: false }"
                                x-on:click="
                                    navigator.clipboard?.writeText(@js('${'.$kunci.'}'));
                                    tersalin = true;
                                    setTimeout(() => tersalin = false, 1500);
                                "
                                x-bind:data-tersalin="tersalin"
                                x-bind:aria-label="tersalin ? @js('Tersalin') : @js('Salin ${'.$kunci.'}')"
                                aria-label="Salin ${{ '{' }}{{ $kunci }}{{ '}' }}"
                                data-salin-penanda="{{ $kunci }}"
                            >
                                {{ svg('lucide-copy', 'telaga-penanda-ikon telaga-penanda-ikon-salin') }}
                                {{ svg('lucide-check', 'telaga-penanda-ikon telaga-penanda-ikon-tersalin') }}
                            </button>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach

        @if ($tautanContoh ?? null)
            <a href="{{ $tautanContoh }}" class="telaga-penanda-contoh" data-unduh-contoh>
                {{ svg('lucide-file-down', 'size-4') }}
                <span>Unduh Contoh Template</span>
            </a>
        @endif
    @endif
</div>
