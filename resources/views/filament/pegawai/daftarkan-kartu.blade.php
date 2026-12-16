{{-- Isi jendela aksi Kartu Absen di halaman Pegawai: komponen Livewire yang memeriksa hasil secara berkala (spec 13.2). --}}
@livewire(\App\Livewire\Absensi\DaftarkanKartu::class, ['pegawaiId' => $pegawaiId], key('daftarkan-kartu-'.$pegawaiId.'-'.uniqid()))
