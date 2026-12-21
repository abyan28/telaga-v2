{{-- Kartu keterangan satu tanggal di kalender Belum Diisi: daftar kelas beserta tombol Isi (Task 14.19). --}}
<div class="kalbln-kartu" data-ket-belum="{{ $tanggal->toDateString() }}">
    <h3>{{ $tanggal->locale('id')->translatedFormat('l, d/m/Y') }}</h3>
    <ul class="kalbln-daftar">
        @foreach ($data['kelas'] as $kelas)
            <li data-baris="belum-diisi">
                <span>{{ $kelas->nama }}</span>
                @if ($ketData['bisaMengisi'])
                    <x-filament::button size="sm" tag="a" :href="\App\Filament\Pages\Absensi\AbsensiKelasHarian::getUrl(['kelas' => $kelas->id, 'tanggal' => $tanggal->toDateString()])">Isi</x-filament::button>
                @endif
            </li>
        @endforeach
    </ul>
</div>
