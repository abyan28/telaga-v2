{{-- Kartu keterangan satu tanggal di kalender Hari Libur (Task 14.19). --}}
@php($libur = $data['libur'])
<div class="kalbln-kartu" data-ket-libur="{{ $tanggal->toDateString() }}">
    @if ($libur === null)
        <h3>{{ $tanggal->locale('id')->translatedFormat('l, d/m/Y') }}</h3>
        <p class="kalbln-redup">Hari sekolah biasa.</p>
        @if ($ketData['bisaTambah'])
            <div class="kalbln-aksi">
                <x-filament::button size="sm" icon="lucide-plus" wire:click="mountAction('create', { tanggal: '{{ $tanggal->toDateString() }}' })">Tambah libur di tanggal ini</x-filament::button>
            </div>
        @endif
    @else
        <h3>{{ $libur->keterangan }}</h3>
        <dl class="kalbln-rincian">
            <dt>Tanggal</dt>
            <dd>{{ $libur->tanggal_mulai->format('d/m/Y') }}@if ($libur->jumlahHari() > 1) sampai {{ $libur->tanggal_selesai->format('d/m/Y') }}@endif</dd>
            <dt>Lama</dt>
            <dd>{{ $libur->jumlahHari() }} hari</dd>
            <dt>Pegawai</dt>
            <dd>{{ $libur->pegawai_tetap_masuk ? 'Tetap masuk' : 'Ikut libur' }}</dd>
        </dl>
        @php($boleh = $ketData['bisaUbah']($libur))
        @php($bolehHapus = $ketData['bisaHapus']($libur))
        @if ($boleh || $bolehHapus)
            <div class="kalbln-aksi">
                @if ($boleh)
                    <x-filament::button size="sm" icon="lucide-pencil" wire:click="mountTableAction('edit', '{{ $libur->getKey() }}')">Ubah</x-filament::button>
                @endif
                @if ($bolehHapus)
                    <x-filament::button size="sm" color="danger" outlined icon="lucide-trash-2" wire:click="mountTableAction('delete', '{{ $libur->getKey() }}')">Hapus</x-filament::button>
                @endif
            </div>
        @endif
    @endif
</div>
