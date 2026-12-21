{{-- Kartu keterangan satu tanggal di kalender absensi pegawai (Task 14.19): Absen Saya dan rincian Rekap Bulanan. --}}
@php
    $warna = ['hadir' => 'kalbln-hadir', 'info' => 'kalbln-info', 'bahaya' => 'kalbln-bahaya', 'libur' => 'kalbln-libur', 'belum' => 'kalbln-belum'][$data['warna']] ?? '';
@endphp
<div class="kalbln-kartu" data-ket-pegawai="{{ $tanggal->toDateString() }}">
    <h3>{{ $tanggal->locale('id')->translatedFormat('l, d/m/Y') }}</h3>
    <span class="kalbln-lencana {{ $warna }}">{{ $data['judul'] }}</span>
    @if (isset($data['libur']))
        <p class="kalbln-redup">{{ $data['libur'] }}</p>
    @else
        <dl class="kalbln-rincian">
            @if ($data['tampilJam'])
                <dt>Masuk</dt><dd>{{ $data['masuk'] }}</dd>
                <dt>Pulang</dt><dd>{{ $data['pulang'] }}</dd>
            @endif
            @if ($data['tanda'] !== [])
                <dt>Tanda</dt><dd>{{ implode(', ', $data['tanda']) }}</dd>
            @endif
            @if (filled($data['keterangan']))
                <dt>Keterangan</dt><dd>{{ $data['keterangan'] }}</dd>
            @endif
        </dl>
    @endif
</div>
