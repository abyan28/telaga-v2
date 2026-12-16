{{-- Halaman Absen Saya (spec 8.1): keadaan hari ini dan tombol Masuk serta Pulang. Lokasi dibaca saat tombol ditekan (arsi 7). --}}
<div
    x-data="{
        memproses: null,
        pesan: null,
        absen(arah) {
            if (this.memproses) return
            this.pesan = null

            if (! ('geolocation' in navigator)) {
                this.pesan = 'Peramban ini tidak dapat membaca lokasi. Buka dengan Chrome atau Safari di ponsel.'
                return
            }

            this.memproses = arah
            navigator.geolocation.getCurrentPosition(
                (posisi) => {
                    if (posisi.coords.accuracy > {{ \App\Actions\Absensi\CatatAbsenPegawai::BATAS_AKURASI }}) {
                        this.pesan = @js(\App\Actions\Absensi\CatatAbsenPegawai::PESAN_TIDAK_AKURAT);
                        this.memproses = null
                        return
                    }

                    this.$wire.absen(arah, posisi.coords.latitude, posisi.coords.longitude, posisi.coords.accuracy)
                        .finally(() => this.memproses = null)
                },
                (galat) => {
                    this.pesan = galat.code === galat.PERMISSION_DENIED
                        ? 'Izin lokasi ditolak. Izinkan akses lokasi untuk situs ini di pengaturan peramban, lalu coba lagi.'
                        : 'Lokasi tidak terbaca. Pastikan GPS menyala, lalu coba lagi di luar ruangan.'
                    this.memproses = null
                },
                { enableHighAccuracy: true, maximumAge: 0, timeout: 20000 },
            )
        },
    }"
    style="display: flex; flex-direction: column; gap: 1rem; max-width: 32rem;"
>
    <x-filament::section icon="lucide-calendar-days">
        <x-slot name="heading">{{ $tanggal }}</x-slot>

        <dl class="text-sm" style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
            <div>
                <dt class="text-gray-500 dark:text-gray-400">Absen masuk</dt>
                <dd class="text-xl font-bold" data-jam="masuk">{{ \App\Models\Absensi\AbsensiPegawai::jam($catatan?->jam_masuk) }}</dd>
                <dd class="text-gray-500 dark:text-gray-400">Jam resmi {{ str_replace(':', '.', $resmi['masuk']) }}</dd>
            </div>
            <div>
                <dt class="text-gray-500 dark:text-gray-400">Absen pulang</dt>
                <dd class="text-xl font-bold" data-jam="pulang">{{ \App\Models\Absensi\AbsensiPegawai::jam($catatan?->jam_pulang) }}</dd>
                <dd class="text-gray-500 dark:text-gray-400">Jam resmi {{ str_replace(':', '.', $resmi['pulang']) }}</dd>
            </div>
        </dl>

        @if ($catatan?->titikMasuk)
            <p class="text-sm text-gray-500 dark:text-gray-400" style="margin-top: 0.75rem;">{{ $catatan->titikMasuk->nama }}@if ($catatan->jarak_masuk !== null), sekitar {{ $catatan->jarak_masuk }} meter saat masuk.@else, masuk {{ $catatan->metode_masuk?->label() ?? 'tercatat' }}.@endif</p>
        @endif
    </x-filament::section>

    @if (! $ponselAktif)
        <div class="rounded-lg border border-gray-200 bg-gray-50 text-sm text-gray-700 dark:border-white/10 dark:bg-white/5 dark:text-gray-300" style="padding: 0.75rem 1rem; display: flex; gap: 0.75rem; align-items: flex-start;" data-keadaan="kartu">
            <x-filament::icon icon="lucide-nfc" class="h-5 w-5" style="flex: none; margin-top: 0.125rem;" />
            <span>Absen memakai kartu di HP absensi sekolah. Tempelkan kartu Anda di HP itu saat datang dan saat pulang.</span>
        </div>
    @elseif (! $hariKerja)
        <div class="rounded-lg border border-gray-200 bg-gray-50 text-sm text-gray-700 dark:border-white/10 dark:bg-white/5 dark:text-gray-300" style="padding: 0.75rem 1rem;" data-keadaan="libur">
            Hari ini bukan hari kerja, jadi tidak perlu absen.
        </div>
    @else
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
            <x-filament::button class="telaga-absen-tombol" size="xl" icon="lucide-log-in" x-on:click="absen('masuk')" x-bind:disabled="memproses !== null || {{ $bolehMasuk ? 'false' : 'true' }}" :disabled="! $bolehMasuk">
                <span x-text="memproses === 'masuk' ? 'Membaca lokasi...' : 'Masuk'">Masuk</span>
            </x-filament::button>
            <x-filament::button class="telaga-absen-tombol" size="xl" color="gray" icon="lucide-log-out" x-on:click="absen('pulang')" x-bind:disabled="memproses !== null || {{ $bolehPulang ? 'false' : 'true' }}" :disabled="! $bolehPulang">
                <span x-text="memproses === 'pulang' ? 'Membaca lokasi...' : 'Pulang'">Pulang</span>
            </x-filament::button>
        </div>
    @endif

    <p x-cloak x-show="pesan" x-text="pesan" role="alert" class="rounded-lg border border-warning-300 bg-warning-50 text-sm text-warning-800 dark:border-warning-500/30 dark:bg-warning-500/10 dark:text-warning-300" style="padding: 0.75rem 1rem;"></p>
</div>
