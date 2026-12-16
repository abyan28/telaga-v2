{{-- Jendela Daftarkan Kartu di halaman Pegawai (spec 13.2). Jalur utama lewat HP absensi, cadangan ketik nomor. --}}
<div style="display: flex; flex-direction: column; gap: 1rem;" data-daftarkan-kartu>
    <div class="text-sm" style="display: flex; justify-content: space-between; gap: 1rem;">
        <span class="font-semibold">{{ $pegawai->namaDenganGelar() }}</span>
        <span class="text-gray-500 dark:text-gray-400" data-kartu-sekarang>Kartu: {{ $kartu }}</span>
    </div>

    @if ($keadaan === 'pilih')
        @if ($pegawai->akun_id === null)
            <p class="text-sm text-gray-600 dark:text-gray-300">Pegawai ini belum punya akun, jadi belum dapat diabsen dengan kartu. Hubungkan ke akun lebih dulu.</p>
        @else
            @if (! $manual)
                <p class="text-sm text-gray-600 dark:text-gray-300">Pilih HP absensi yang akan membaca kartunya, lalu tempelkan kartu pegawai ini di HP itu. Layar absen kartu di HP itu harus sedang terbuka.</p>

                <div style="display: flex; flex-direction: column; gap: 0.5rem;" role="radiogroup" aria-label="HP absensi">
                    @forelse ($daftarPerangkat as $p)
                        <label class="rounded-lg border text-sm" style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.75rem 1rem; cursor: pointer; {{ (string) $p->id === $perangkatId ? 'border-color: #0E6B63; background: #DDEFEA; color: #0A524C;' : 'border-color: #E4DDCF;' }}">
                            <span style="display: flex; align-items: center; gap: 0.75rem;">
                                <input type="radio" wire:model.live="perangkatId" value="{{ $p->id }}" name="perangkat" />
                                <span><span class="font-semibold">{{ $p->nama }}</span><br><span style="font-size: 0.8125rem; opacity: .8;">{{ $p->titik->nama }}</span></span>
                            </span>
                            <span class="font-semibold" style="font-size: 0.75rem;">&#9679; Layar siap</span>
                        </label>
                    @empty
                        <div class="rounded-lg border border-gray-200 bg-gray-50 text-sm text-gray-700 dark:border-white/10 dark:bg-white/5 dark:text-gray-300" style="padding: 0.75rem 1rem;" data-keadaan="tanpa-perangkat">
                            @if ($semuaPerangkat === 0)
                                Belum ada perangkat absensi. Admin mendaftarkannya di Absensi Pegawai, Perangkat Absensi.
                            @else
                                Tidak ada HP absensi dengan layar terbuka. Buka layar absen kartu di HP itu, lalu coba lagi. Atau ketik nomor kartunya.
                            @endif
                        </div>
                    @endforelse
                </div>
            @endif

            @if ($pesan !== '')
                <p role="alert" class="rounded-lg border border-danger-300 bg-danger-50 text-sm text-danger-800 dark:border-danger-500/30 dark:bg-danger-500/10 dark:text-danger-300" style="padding: 0.625rem 0.875rem;" data-galat-kartu>{{ $pesan }}</p>
            @endif

            @if ($manual)
                <form wire:submit="simpanManual" style="display: flex; flex-direction: column; gap: 0.5rem;">
                    <label for="nomor-kartu" class="text-sm font-semibold">Nomor Kartu</label>
                    <input id="nomor-kartu" type="text" wire:model="nomor" required minlength="8" maxlength="47" autocomplete="off" spellcheck="false" placeholder="04:A2:B3:C4:D5:E6:F7" class="rounded-lg border border-gray-300 text-sm dark:border-white/20 dark:bg-white/5" style="padding: 0.625rem 0.75rem; min-height: 2.75rem;" />
                    <span class="text-xs text-gray-500 dark:text-gray-400">Nomor seri kartu, boleh memakai titik dua atau spasi. Berisi 8 sampai 32 karakter angka 0-9 atau huruf A-F.</span>
                    <div x-data="{ galat: '', memindai: false, ada: window.TelagaNfc?.adaNfc() }" x-show="ada" x-cloak style="display: flex; flex-direction: column; gap: 0.25rem;">
                        <x-filament::button type="button" color="gray" icon="lucide-nfc" data-aksi="pindai" x-bind:disabled="memindai"
                            x-on:click="memindai = true; galat = ''; window.TelagaNfc.bacaSatuKartu().then((nomor) => $wire.set('nomor', nomor)).catch((e) => galat = e?.name === 'NotAllowedError' ? 'Izin NFC ditolak di peramban ini.' : (e?.message || 'Kartu tidak terbaca.')).finally(() => memindai = false)">
                            <span x-text="memindai ? 'Tempelkan kartu di belakang HP...' : 'Pindai Kartu'">Pindai Kartu</span>
                        </x-filament::button>
                        <span x-show="galat" x-text="galat" class="text-xs" style="color: #B3261E;"></span>
                    </div>
                    <div style="display: flex; gap: 0.5rem; justify-content: flex-end;">
                        <x-filament::button type="button" color="gray" wire:click="$set('manual', false)">Kembali</x-filament::button>
                        <x-filament::button type="submit" icon="lucide-save">Simpan Kartu</x-filament::button>
                    </div>
                </form>
            @else
                <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; justify-content: space-between; align-items: center;">
                    <button type="button" class="text-sm text-gray-500 underline dark:text-gray-400" wire:click="$set('manual', true)" data-aksi="manual">Ketik nomor kartu secara manual</button>
                    <div style="display: flex; gap: 0.5rem;">
                        @if ($pegawai->kartu_nfc !== null)
                            <x-filament::button type="button" color="danger" outlined icon="lucide-trash-2" wire:click="hapusKartu" wire:confirm="Hapus kartu {{ $pegawai->nama }}? Ia tidak dapat absen dengan kartu itu lagi.">Hapus Kartu</x-filament::button>
                        @endif
                        <x-filament::button type="button" icon="lucide-nfc" wire:click="mulai" :disabled="$perangkatId === ''">Mulai Menunggu Kartu</x-filament::button>
                    </div>
                </div>
            @endif
        @endif
    @elseif ($keadaan === 'menunggu')
        <div wire:poll.2s="periksa" style="display: flex; flex-direction: column; align-items: center; gap: 0.75rem; text-align: center;" data-keadaan="menunggu">
            <x-filament::icon icon="lucide-nfc" class="h-10 w-10" style="color: #0E6B63;" />
            <div class="font-bold">Menunggu kartu ditempelkan</div>
            <p class="text-sm text-gray-600 dark:text-gray-300">Tempelkan kartu pegawai ini di HP absensi yang dipilih. Jendela ini terbarui sendiri begitu kartunya terbaca.</p>
            <div class="text-xs text-gray-500 dark:text-gray-400" style="font-variant-numeric: tabular-nums;">Sisa waktu: <span data-sisa>{{ $sisa }}</span> detik</div>
            <div class="rounded-lg text-sm" style="background: #FDEBD3; color: #6B3205; padding: 0.625rem 0.875rem; text-align: left;">Selama menunggu, pegawai lain yang menempelkan kartu di HP itu tidak tercatat absen.</div>
            <x-filament::button type="button" color="gray" wire:click="batalkan">Batalkan</x-filament::button>
        </div>
    @elseif ($keadaan === 'berhasil')
        <div style="display: flex; flex-direction: column; align-items: center; gap: 0.5rem; text-align: center;" data-keadaan="berhasil">
            <x-filament::icon icon="lucide-circle-check" class="h-12 w-12" style="color: #0E6B63;" />
            <div class="font-bold">{{ $akhiran === '' ? 'Kartu dihapus' : 'Kartu terdaftar' }}</div>
            <p class="text-sm text-gray-600 dark:text-gray-300">{{ $pesan }}</p>
        </div>
    @else
        <div style="display: flex; flex-direction: column; align-items: center; gap: 0.5rem; text-align: center;" data-keadaan="{{ $keadaan }}">
            <x-filament::icon icon="{{ $keadaan === 'habis' ? 'lucide-clock' : 'lucide-circle-x' }}" class="h-12 w-12" style="color: {{ $keadaan === 'habis' ? '#B45309' : '#B3261E' }};" />
            <div class="font-bold">{{ $keadaan === 'habis' ? 'Waktu habis' : 'Kartu belum terdaftar' }}</div>
            <p class="text-sm text-gray-600 dark:text-gray-300">{{ $keadaan === 'habis' ? 'Tidak ada kartu yang terbaca dalam 90 detik. HP absensi sudah kembali ke mode biasa.' : $pesan }}</p>
            <x-filament::button type="button" wire:click="ulangi">Ulangi</x-filament::button>
        </div>
    @endif
</div>
