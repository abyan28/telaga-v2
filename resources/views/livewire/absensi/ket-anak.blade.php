{{-- Kartu keterangan satu tanggal di kalender Absensi portal wali (Task 14.25). --}}
@php
    $kelas = ['hadir' => 'kalbln-hadir', 'info' => 'kalbln-info', 'peringatan' => 'kalbln-peringatan', 'bahaya' => 'kalbln-bahaya', 'libur' => 'kalbln-libur', 'belum' => 'kalbln-belum'][$data['warna']] ?? '';
@endphp
<div class="kalbln-kartu" data-ket-anak="{{ $tanggal->toDateString() }}">
    <h3>{{ $tanggal->locale('id')->translatedFormat('l, d/m/Y') }}</h3>
    <span class="kalbln-lencana {{ $kelas }}">{{ $data['judul'] }}</span>
    @if (filled($data['keterangan']))
        <p class="kalbln-redup">{{ $data['keterangan'] }}</p>
    @elseif ($data['warna'] === 'belum')
        <p class="kalbln-redup">Guru belum mengisi absensi hari ini. Hari yang belum diisi tidak dihitung hadir.</p>
    @endif
</div>
