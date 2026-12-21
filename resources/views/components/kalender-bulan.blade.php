@props([
    'bulan',                          {{-- Carbon awal bulan yang ditampilkan --}}
    'sel',                            {{-- tanggal (Y-m-d) => App\Support\Kalender\SelKalender --}}
    'ket' => [],                      {{-- tanggal => data untuk kartu keterangan; tanggal tanpa data tidak punya kartu --}}
    'ketView' => null,                {{-- tampilan Blade kartu keterangan, menerima $tanggal, $data, dan $ketData --}}
    'ketData' => [],                  {{-- data tambahan yang diteruskan ke $ketView --}}
    'properti' => 'bulanKalender',    {{-- properti Livewire "Y-m" yang digeser tombol panah (lihat DenganKalenderBulan) --}}
    'min' => null,                    {{-- bulan paling awal "Y-m" --}}
    'maks' => null,                   {{-- bulan paling akhir "Y-m" --}}
    'legenda' => [],                  {{-- daftar ['huruf' => ..., 'warna' => ..., 'teks' => ...]; warna 'titik' untuk penanda sudut --}}
    'satuan' => null,                 {{-- kata di belakang angka sel berwarna 'jumlah', misalnya "kelas" --}}
    'judul' => 'Kalender',
])
{{--
    Kalender bulanan Telaga (Task 14.19): satu tampilan bulan untuk Hari Libur, Belum Diisi, Absen Saya, rincian Rekap
    Pegawai, dan Absensi portal wali. Seluruh isi satu bulan dikirim sekali; memilih tanggal hanya mengubah keadaan
    Alpine (resources/js/kalender-bulan.js), sedangkan pindah bulan memanggil `geserBulan()` di halaman (satu kueri
    per sumber data). Gaya di resources/css/telaga/kalender-bulan.css.
--}}
@php
    $awal = $bulan->copy()->startOfMonth();
    $kunciBulan = $awal->format('Y-m');
    $jumlahHari = $awal->daysInMonth;
    $kosongDepan = $awal->dayOfWeekIso - 1;
    $total = (int) (ceil(($kosongDepan + $jumlahHari) / 7) * 7);
    $hariIni = today()->toDateString();
    $nama = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
    $dapatMundur = $min === null || $kunciBulan > $min;
    $dapatMaju = $maks === null || $kunciBulan < $maks;
@endphp
<div
    class="kalbln"
    wire:key="kalbln-{{ $properti }}-{{ $kunciBulan }}"
    x-data="kalenderBulan()"
    data-kalender-bulan="{{ $kunciBulan }}"
>
    <div class="kalbln-badan">
        <div class="kalbln-kiri">
            <div class="kalbln-bar">
                <button type="button" class="kalbln-nav" aria-label="Bulan sebelumnya" @disabled(! $dapatMundur) wire:click="geserBulan(-1, '{{ $properti }}')" wire:loading.attr="disabled" wire:target="geserBulan">
                    <x-filament::icon icon="lucide-chevron-left" class="kalbln-ikon" />
                </button>
                <div class="kalbln-judul" aria-live="polite">{{ $awal->locale('id')->translatedFormat('F Y') }}</div>
                <button type="button" class="kalbln-nav kalbln-hariini" @disabled($kunciBulan === today()->format('Y-m')) wire:click="geserBulan(0, '{{ $properti }}')" wire:loading.attr="disabled" wire:target="geserBulan">Hari ini</button>
                <button type="button" class="kalbln-nav" aria-label="Bulan berikutnya" @disabled(! $dapatMaju) wire:click="geserBulan(1, '{{ $properti }}')" wire:loading.attr="disabled" wire:target="geserBulan">
                    <x-filament::icon icon="lucide-chevron-right" class="kalbln-ikon" />
                </button>
            </div>

            <div class="kalbln-grid" role="group" aria-label="{{ $judul }} {{ $awal->locale('id')->translatedFormat('F Y') }}" x-on:keydown="papan($event)" wire:loading.class="kalbln-memuat" wire:target="geserBulan">
                @foreach ($nama as $n)
                    <div class="kalbln-nama" aria-hidden="true">{{ $n }}</div>
                @endforeach
                @for ($i = 0; $i < $total; $i++)
                    @php
                        $no = $i - $kosongDepan + 1;
                        $luar = $no < 1 || $no > $jumlahHari;
                    @endphp
                    @if ($luar)
                        <div class="kalbln-sel kalbln-luar" aria-hidden="true"></div>
                    @else
                        @php
                            $tgl = $awal->copy()->day($no)->toDateString();
                            $s = $sel[$tgl] ?? \App\Support\Kalender\SelKalender::kosong();
                            $akhirPekan = $i % 7 > 4;
                            $bacaan = $awal->locale('id')->translatedFormat('F').($s->label !== '' ? ', '.$s->label : '');
                        @endphp
                        @if ($s->klik)
                            <button type="button" data-tanggal="{{ $tgl }}" x-on:click="pilih('{{ $tgl }}')" x-bind:aria-pressed="dipilih === '{{ $tgl }}'" x-bind:class="{ 'kalbln-dipilih': dipilih === '{{ $tgl }}' }" @class(['kalbln-sel', 'kalbln-akhir-pekan' => $akhirPekan, 'kalbln-hari-ini' => $tgl === $hariIni])>
                        @else
                            <div @class(['kalbln-sel', 'kalbln-mati', 'kalbln-akhir-pekan' => $akhirPekan, 'kalbln-hari-ini' => $tgl === $hariIni])>
                        @endif
                            <span class="kalbln-no">{{ $no }}</span>
                            @if ($s->pita !== null)
                                <span @class(['kalbln-pita', 'kalbln-pita-mulai' => $s->pita['mulai'], 'kalbln-pita-selesai' => $s->pita['selesai'], 'kalbln-pita-pegawai' => $s->pita['pegawai']])>{{ $s->pita['tampil'] ? $s->pita['nama'] : '' }}</span>
                            @elseif ($s->huruf !== null && $s->warna === 'jumlah')
                                <span class="kalbln-jml">{{ $s->huruf }}@if ($satuan !== null)<span class="kalbln-kata"> {{ $satuan }}</span>@endif</span>
                            @elseif ($s->huruf !== null)
                                <span class="kalbln-chip kalbln-{{ $s->warna }}">{{ $s->huruf }}</span>
                            @endif
                            @if ($s->tanda)<i class="kalbln-titik" aria-hidden="true"></i>@endif
                            {{-- Nama aksesibel tombol memuat teks yang terlihat (nomor dan huruf), lalu bulan dan keterangan untuk pembaca layar. --}}
                            <span class="kalbln-sr">{{ $bacaan }}</span>
                        @if ($s->klik)
                            </button>
                        @else
                            </div>
                        @endif
                    @endif
                @endfor
            </div>

            @if ($legenda !== [])
                <div class="kalbln-legenda">
                    @foreach ($legenda as $l)
                        <span>
                            @if (($l['warna'] ?? '') === 'titik')<i class="kalbln-titik kalbln-titik-lepas" aria-hidden="true"></i>@elseif (($l['warna'] ?? '') === 'garis')<i class="kalbln-pita kalbln-pita-pegawai kalbln-contoh" aria-hidden="true"></i>@else<i class="kalbln-chip kalbln-{{ $l['warna'] }}">{{ $l['huruf'] }}</i>@endif
                            {{ $l['teks'] }}
                        </span>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="kalbln-ket" aria-live="polite">
            <div x-show="dipilih === null">{{ $slot }}</div>
            @foreach ($ket as $tgl => $data)
                <div x-show="dipilih === '{{ $tgl }}'" x-cloak>
                    @include($ketView, ['tanggal' => \Illuminate\Support\Carbon::parse($tgl), 'data' => $data, 'ketData' => $ketData])
                </div>
            @endforeach
            @if ($ket !== [])
                {{-- Tanggal terpilih yang tidak punya kartu (misalnya hari sekolah biasa di halaman yang hanya menampilkan libur). --}}
                <div x-show="dipilih !== null && ! {{ \Illuminate\Support\Js::from(array_keys($ket)) }}.includes(dipilih)" x-cloak class="kalbln-kartu"><p class="kalbln-redup">Tidak ada keterangan untuk tanggal ini.</p></div>
            @endif
        </div>
    </div>
</div>
