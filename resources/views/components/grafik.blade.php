{{--
    Grafik garis, batang, atau batang datar tanpa pustaka JavaScript (spec 7A.1), dipakai panel staf dan portal wali.
    Angka lengkap tampil saat kolom disorot atau diketuk, dan selalu tersedia di "Lihat Angka". Gayanya ada di
    resources/css/telaga/grafik.css.
--}}
@props(['grafik', 'judul' => null, 'keterangan' => null])

@php
    /** @var \App\Support\Grafik\Grafik $grafik */
    $jumlah = count($grafik->kategori);
    $banyakSeri = count($grafik->seri) > 1;
@endphp

<figure {{ $attributes->class(['grafik']) }} data-grafik="{{ $grafik->jenis }}">
    @if ($judul)
        <figcaption class="grafik-judul">{{ $judul }}</figcaption>
    @endif
    @if ($keterangan)
        <p class="grafik-keterangan">{{ $keterangan }}</p>
    @endif

    @if ($grafik->kosong())
        <p class="grafik-kosong" data-grafik-kosong>{{ $grafik->pesanKosong }}</p>
    @else
        @if ($banyakSeri)
            <ul class="grafik-legenda">
                @foreach ($grafik->seri as $seri)
                    <li>
                        <span @class(['grafik-kunci', $seri->kelas(), 'grafik-kunci-garis' => $grafik->jenis === 'garis', 'grafik-putus' => $seri->putus]) aria-hidden="true"></span>
                        {{ $seri->nama }}
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($grafik->jenis === 'batang-datar')
            @php
                $terbesar = 0;
                foreach (array_keys($grafik->kategori) as $i) {
                    $terbesar = max($terbesar, array_sum(array_map(fn ($seri) => (float) ($seri->nilai[$i] ?? 0), $grafik->seri)));
                }
                // Persen selalu diukur terhadap 100, bukan terhadap nilai terbesar.
                $terbesar = $grafik->satuan === 'persen' ? 100 : max($terbesar, 1);
            @endphp
            <ul class="grafik-datar" aria-hidden="true">
                @foreach ($grafik->kategori as $i => $label)
                    <li>
                        <span class="grafik-datar-label">{{ $label }}</span>
                        <span class="grafik-datar-jalur">
                            @foreach ($grafik->seri as $seri)
                                @if (($seri->nilai[$i] ?? 0) > 0)
                                    <span @class(['grafik-datar-isi', $seri->kelas()]) style="width: {{ round($seri->nilai[$i] / $terbesar * 100, 3) }}%" title="{{ $seri->nama }}: {{ $grafik->tulis($seri->nilai[$i]) }}"></span>
                                @endif
                            @endforeach
                        </span>
                        <span class="grafik-datar-nilai">
                            {{ $grafik->tulis(array_sum(array_map(fn ($seri) => $seri->nilai[$i] ?? 0, $grafik->seri))) }}
                        </span>
                    </li>
                @endforeach
            </ul>
        @else
            @php $skala = $grafik->skala(); @endphp
            <div class="grafik-bidang">
                <div class="grafik-sumbu-y" aria-hidden="true">
                    {{-- Penyangga tak terlihat agar lebar kolom mengikuti label terpanjang. --}}
                    <span class="grafik-penyangga">{{ collect($skala)->map(fn ($n) => $grafik->tulisSumbu($n))->sortByDesc(fn ($t) => mb_strlen($t))->first() }}</span>
                    @foreach ($skala as $tanda)
                        <span class="grafik-tanda" style="bottom: {{ $grafik->posisi($tanda) }}%">{{ $grafik->tulisSumbu($tanda) }}</span>
                    @endforeach
                </div>

                <div class="grafik-plot">
                    @foreach ($skala as $tanda)
                        <span @class(['grafik-garis-bantu', 'grafik-garis-nol' => $tanda == 0]) style="bottom: {{ $grafik->posisi($tanda) }}%" aria-hidden="true"></span>
                    @endforeach

                    @if ($grafik->jenis === 'garis')
                        <svg class="grafik-svg" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                            @foreach ($grafik->seri as $seri)
                                <path d="{{ $grafik->jalur($seri) }}" @class(['grafik-jalur', $seri->kelas(), 'grafik-putus' => $seri->putus]) vector-effect="non-scaling-stroke" />
                            @endforeach
                        </svg>
                        @foreach ($grafik->seri as $seri)
                            @continue($seri->acuan)
                            @foreach (array_keys($grafik->kategori) as $i)
                                @if (($seri->nilai[$i] ?? null) !== null)
                                    <span @class(['grafik-titik', $seri->kelas()]) style="left: {{ $grafik->letak($i) }}%; bottom: {{ $grafik->posisi((float) $seri->nilai[$i]) }}%" aria-hidden="true"></span>
                                @endif
                            @endforeach
                        @endforeach
                    @endif

                    <div class="grafik-kolom-deret" x-data>
                        @foreach ($grafik->kategori as $i => $label)
                            <div class="grafik-kolom" tabindex="0" role="img"
                                x-on:mouseenter="document.activeElement !== $el && document.activeElement.classList.contains('grafik-kolom') && document.activeElement.blur()"
                                aria-label="{{ $label }}: {{ collect($grafik->seri)->map(fn ($s) => $s->nama.' '.$grafik->tulis($s->nilai[$i] ?? null))->implode(', ') }}">
                                @if ($grafik->jenis === 'batang')
                                    @if ($grafik->susun)
                                        @php
                                            $naik = 0.0;
                                            $turun = 0.0;
                                        @endphp
                                        <span class="grafik-tumpukan">
                                            @foreach ($grafik->seri as $seri)
                                                @php
                                                    $nilai = (float) ($seri->nilai[$i] ?? 0);
                                                    $dasar = $nilai >= 0 ? $naik : $turun + $nilai;
                                                    $nilai >= 0 ? $naik += $nilai : $turun += $nilai;
                                                @endphp
                                                @if ($nilai != 0)
                                                    <span @class(['grafik-batang', $seri->kelas()]) style="bottom: {{ $grafik->posisi($dasar) }}%; height: {{ abs($grafik->posisi($nilai) - $grafik->posisi(0)) }}%"></span>
                                                @endif
                                            @endforeach
                                        </span>
                                    @else
                                        @foreach ($grafik->seri as $seri)
                                            @php $nilai = (float) ($seri->nilai[$i] ?? 0); @endphp
                                            <span class="grafik-tumpukan">
                                                @if ($nilai != 0)
                                                    <span @class(['grafik-batang', $seri->kelas()]) style="bottom: {{ $grafik->posisi(min(0, $nilai)) }}%; height: {{ abs($grafik->posisi($nilai) - $grafik->posisi(0)) }}%"></span>
                                                @endif
                                            </span>
                                        @endforeach
                                    @endif
                                @endif

                                <span @class(['grafik-tip', 'grafik-tip-kiri' => $i < $jumlah / 3, 'grafik-tip-kanan' => $i >= $jumlah * 2 / 3]) aria-hidden="true">
                                    <strong>{{ $label }}</strong>
                                    @foreach ($grafik->seri as $seri)
                                        <span class="grafik-tip-baris">
                                            <span @class(['grafik-kunci', $seri->kelas()])></span>
                                            <span>{{ $seri->nama }}</span>
                                            <span class="grafik-tip-nilai">{{ $grafik->tulis($seri->nilai[$i] ?? null) }}</span>
                                        </span>
                                    @endforeach
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="grafik-sumbu-x" aria-hidden="true">
                    @foreach ($grafik->kategori as $label)
                        <span><span>{{ $label }}</span></span>
                    @endforeach
                </div>
            </div>
        @endif

        <details class="grafik-angka">
            <summary>Lihat Angka</summary>
            <div class="grafik-tabel">
                <table>
                    <thead>
                        <tr>
                            <th scope="col"><span class="grafik-sr">Kategori</span></th>
                            @foreach ($grafik->seri as $seri)
                                <th scope="col">{{ $seri->nama }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($grafik->kategori as $i => $label)
                            <tr>
                                <th scope="row">{{ $label }}</th>
                                @foreach ($grafik->seri as $seri)
                                    <td>{{ $grafik->tulis($seri->nilai[$i] ?? null) }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>

        @if ($grafik->catatan)
            <p class="grafik-catatan">{{ $grafik->catatan }}</p>
        @endif
    @endif
</figure>
