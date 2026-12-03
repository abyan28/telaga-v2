<div class="space-y-4">
    @if ($terpilih === null)
        <x-keadaan.kosong judul="Belum ada anak yang tertaut" keterangan="Akun Anda belum ditautkan ke data anak. Hubungi sekolah agar anak Anda ditautkan." />
    @else
        <x-pemilih-anak :anak="$daftarAnak" :terpilih="$terpilih['id']" />

        @if ($murid)
            <x-kartu judul="Data Anak">
                <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                    <div class="col-span-2">
                        <dt class="text-redup">Nama lengkap</dt>
                        <dd class="font-semibold text-tinta">{{ $murid->nama_lengkap }}</dd>
                    </div>
                    <div>
                        <dt class="text-redup">Nama panggilan</dt>
                        <dd class="font-medium text-tinta">{{ $murid->nama_panggilan ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-redup">Kelas</dt>
                        <dd class="font-medium text-tinta">{{ $terpilih['kelas'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-redup">NIS</dt>
                        <dd class="font-medium text-tinta">{{ $murid->nis ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-redup">Jenis kelamin</dt>
                        <dd class="font-medium text-tinta">{{ $murid->jenis_kelamin->label() }}</dd>
                    </div>
                    <div>
                        <dt class="text-redup">Status</dt>
                        <dd class="font-medium text-tinta">{{ $murid->status->label() }}</dd>
                    </div>
                </dl>
            </x-kartu>
        @endif
    @endif
</div>
