@props(['program', 'judul'])
{{-- Program Kelas (ui 9): kartu per kelompok, masing-masing dengan maskot yang bergantian. Di ponsel digeser ke samping. --}}
@php($pose = [['peci', 'hore'], ['kerudung', 'tunjuk']])
<section id="program" data-bagian="program" aria-labelledby="judul-program" class="band layar">
    <div class="isi">
        <x-landing.kepala :isi="$judul" id="judul-program" />
        <div class="kelas-grid geser" data-urut="naik">
            @foreach ($program as $kelas)
                <article class="kelas">
                    <div>
                        @if ($kelas['usia'])
                            <span class="usia">{{ $kelas['usia'] }}</span>
                        @endif
                        <h3>{{ $kelas['nama'] }}</h3>
                        @if ($kelas['keterangan'])
                            <p>{{ $kelas['keterangan'] }}</p>
                        @endif
                        @if ($kelas['poin'])
                            <ul>
                                @foreach ($kelas['poin'] as $poin)
                                    <li>{{ $poin }}</li>
                                @endforeach
                            </ul>
                        @else
                            <div style="height: 26px"></div>
                        @endif
                    </div>
                    <x-landing.maskot :jenis="$pose[$loop->index % 2][0]" :pose="$pose[$loop->index % 2][1]" />
                </article>
            @endforeach
        </div>
        @if (count($program) > 1)
            <p class="petunjuk-geser" aria-hidden="true">Geser untuk melihat kelompok lain →</p>
        @endif
    </div>
</section>
