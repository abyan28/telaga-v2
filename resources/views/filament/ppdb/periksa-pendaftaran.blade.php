@php
    use App\Enums\Ppdb\StatusDokumen;
    use App\Support\Rupiah;

    $pendaftaran = $this->pendaftaran();
    $peringatanNik = $this->peringatanNik();
    $biaya = $pendaftaran->keadaanBiayaPendaftaran();
    $penerimaan = $this->biayaPenerimaan();
@endphp

<x-filament-panels::page>
    @if ($peringatanNik)
        <div class="flex items-start gap-3 rounded-xl border border-warning-300 bg-warning-50 p-4 text-sm text-warning-800 dark:border-warning-500/40 dark:bg-warning-500/10 dark:text-warning-300" role="alert">
            <x-filament::icon icon="lucide-triangle-alert" class="mt-0.5 size-5 shrink-0" />
            <div>
                <p class="font-semibold">NIK ganda</p>
                <p>{{ $peringatanNik }} Pendaftaran tidak diterima otomatis sampai NIK-nya diperiksa.</p>
            </div>
        </div>
    @endif

    {{-- Kepala profil dan tab (Task 11.8): tab diingat di alamat halaman (?tab=), semua isi tab dimuat sekali. --}}
    @include('filament.profil.kepala', $this->kepalaProfil())

    @php
        $dokumenMenunggu = $this->daftarDokumen()->filter(fn (array $baris): bool => $baris['dokumen']?->status === StatusDokumen::Menunggu)->count();
        $tabPeriksa = [
            ['ringkasan', 'Ringkasan', 'lucide-clipboard-list', null],
            ['dokumen', 'Dokumen', 'lucide-files', $dokumenMenunggu ?: null],
            ['identitas', 'Identitas Anak', 'lucide-baby', null],
            ['orang-tua', 'Orang Tua dan Wali', 'lucide-users', null],
            ['keterangan-lain', 'Keterangan Lain', 'lucide-notebook-pen', null],
            ['buku-induk', 'Buku Induk', 'lucide-book-marked', null],
            ['riwayat', 'Riwayat Status', 'lucide-history', null],
            ['tagihan', 'Tagihan', 'lucide-receipt', null],
        ];
    @endphp

    <div
        class="telaga-profil-periksa grid gap-4"
        x-data="{
            tab: (new URLSearchParams(window.location.search).get('tab')) || 'ringkasan',
            pilih(kunci) {
                this.tab = kunci
                const alamat = new URL(window.location.href)
                alamat.searchParams.set('tab', kunci)
                window.history.replaceState(window.history.state, '', alamat)
            },
        }"
    >
        <x-filament::tabs class="telaga-profil-tab" label="Bagian pendaftaran">
            @foreach ($tabPeriksa as [$kunci, $label, $ikon, $lencana])
                <x-filament::tabs.item
                    :icon="$ikon"
                    :badge="$lencana"
                    badge-color="warning"
                    alpine-active="tab === '{{ $kunci }}'"
                    x-on:click="pilih('{{ $kunci }}')"
                >
                    {{ $label }}
                </x-filament::tabs.item>
            @endforeach
        </x-filament::tabs>

    <div x-show="tab === 'ringkasan'" x-cloak class="grid gap-4">
        <x-filament::section icon="lucide-clipboard-list">
            <x-slot name="heading">Ringkasan</x-slot>

            <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-sm">
                <dt class="text-gray-500 dark:text-gray-400">Nomor</dt>
                <dd class="font-medium">{{ $pendaftaran->nomor ?? '-' }}</dd>
                <dt class="text-gray-500 dark:text-gray-400">Status</dt>
                <dd><x-filament::badge :color="$pendaftaran->status->warna()" class="w-fit">{{ $pendaftaran->status->label() }}</x-filament::badge></dd>
                <dt class="text-gray-500 dark:text-gray-400">Periode</dt>
                <dd>{{ $pendaftaran->periode->nama() }}</dd>
                <dt class="text-gray-500 dark:text-gray-400">Jenis</dt>
                <dd>{{ $pendaftaran->jenis->label() }}</dd>
                <dt class="text-gray-500 dark:text-gray-400">Tingkat Tujuan</dt>
                <dd>{{ $pendaftaran->tingkat->nama }}</dd>
                <dt class="text-gray-500 dark:text-gray-400">Pendaftar</dt>
                <dd>{{ $pendaftaran->akun->nama }}<span class="block text-xs text-gray-500 dark:text-gray-400">{{ $pendaftaran->akun->email }}</span></dd>
                <dt class="text-gray-500 dark:text-gray-400">Dikirim</dt>
                <dd>{{ $pendaftaran->dikirim_pada?->format('d/m/Y H.i') ?? '-' }}</dd>
                <dt class="text-gray-500 dark:text-gray-400">Biaya Pendaftaran</dt>
                <dd>{{ $biaya ?? 'Belum ditagih' }}</dd>
                @if ($pendaftaran->jatuh_tempo_penerimaan)
                    <dt class="text-gray-500 dark:text-gray-400">Jatuh Tempo Biaya Penerimaan</dt>
                    <dd>{{ $pendaftaran->jatuh_tempo_penerimaan->format('d/m/Y') }}</dd>
                @endif
                @if ($pendaftaran->diisi_oleh_id !== $pendaftaran->akun_id)
                    <dt class="text-gray-500 dark:text-gray-400">Dibuat Oleh</dt>
                    <dd>{{ $pendaftaran->diisiOleh->nama }}</dd>
                @endif
                @if ($pendaftaran->murid)
                    <dt class="text-gray-500 dark:text-gray-400">Murid</dt>
                    <dd>{{ $pendaftaran->murid->nama_lengkap }} ({{ $pendaftaran->murid->status->label() }}){{ $pendaftaran->murid->nis ? ', NIS '.$pendaftaran->murid->nis : '' }}</dd>
                @endif
            </dl>

            @if ($penerimaan)
                <h3 class="mt-6 text-sm font-semibold">Biaya Penerimaan</h3>
                <dl class="mt-2 grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-sm tabular-nums">
                    <dt class="text-gray-500 dark:text-gray-400">Dasar Hitung</dt>
                    <dd>{{ Rupiah::format($penerimaan->dasar()) }}</dd>
                    <dt class="text-gray-500 dark:text-gray-400">Terbayar</dt>
                    <dd>{{ Rupiah::format($penerimaan->terbayar()) }} ({{ $penerimaan->persen() }}%)</dd>
                    @if ($pendaftaran->nominal_potongan === null)
                        <dt class="text-gray-500 dark:text-gray-400">Syarat Aktif</dt>
                        <dd>
                            {{ $penerimaan->minimal() === null ? 'Semua lunas (pindahan)' : 'Minimal '.Rupiah::format($penerimaan->minimal()) }}
                            <x-filament::badge :color="$penerimaan->bolehAktif() ? 'success' : 'warning'" class="mt-1 w-fit">{{ $penerimaan->labelKelompok() }}</x-filament::badge>
                            @if ($pendaftaran->alasan_pengecualian)
                                <span class="block text-xs text-gray-500 dark:text-gray-400">Dispensasi: {{ $pendaftaran->alasan_pengecualian }}</span>
                            @endif
                        </dd>
                    @else
                        <dt class="text-gray-500 dark:text-gray-400">Potongan</dt>
                        <dd>{{ Rupiah::format($pendaftaran->nominal_potongan) }} ({{ $pendaftaran->persen_potongan }}%)</dd>
                        @if ($penerimaan->kelebihan() > 0)
                            <dt class="text-gray-500 dark:text-gray-400">Kelebihan</dt>
                            <dd class="text-warning-700 dark:text-warning-400">Kelebihan bayar {{ Rupiah::format($penerimaan->kelebihan()) }} menunggu pengembalian</dd>
                        @endif
                    @endif
                </dl>
            @endif
        </x-filament::section>
    </div>

    <div x-show="tab === 'dokumen'" x-cloak class="grid gap-4">
        <x-filament::section icon="lucide-files">
            <x-slot name="heading">Dokumen</x-slot>
            @if ($pendaftaran->status === \App\Enums\Ppdb\StatusPendaftaran::Dikirim && ! $pendaftaran->biayaPendaftaranLunas())
                <x-slot name="description">Dokumen diperiksa setelah biaya pendaftaran Lunas.</x-slot>
            @elseif ($pendaftaran->status === \App\Enums\Ppdb\StatusPendaftaran::PerluPerbaikan)
                <x-slot name="description">Menunggu wali memperbaiki dan mengirim ulang.</x-slot>
            @endif

            <ul class="divide-y divide-gray-100 dark:divide-white/5">
                @foreach ($this->daftarDokumen() as $baris)
                    @php
                        $dokumen = $baris['dokumen'];
                        $url = $dokumen ? route('berkas', ['jenis' => 'dokumen-pendaftaran', 'id' => $dokumen->id, 'v' => md5($dokumen->berkas)]) : null;
                        $pdf = $dokumen && str_ends_with(strtolower($dokumen->berkas), '.pdf');
                    @endphp
                    <li class="flex flex-wrap items-center gap-4 py-3" wire:key="dokumen-{{ $loop->index }}">
                        <div class="size-16 shrink-0 overflow-hidden rounded-lg border border-gray-200 bg-gray-50 dark:border-white/10 dark:bg-white/5">
                            @if ($url && ! $pdf)
                                <a href="{{ $url }}" target="_blank" rel="noopener" title="Buka ukuran penuh">
                                    <img src="{{ $url }}" alt="{{ $baris['jenis'] }} {{ $pendaftaran->nama_lengkap }}" class="size-full object-cover">
                                </a>
                            @else
                                <div class="flex size-full items-center justify-center text-gray-400">
                                    <x-filament::icon :icon="$pdf ? 'lucide-file-text' : 'lucide-file-x'" class="size-6" />
                                </div>
                            @endif
                        </div>
                        <div class="min-w-0 flex-1 text-sm">
                            <p class="font-medium">{{ $baris['jenis'] }}</p>
                            @if ($dokumen === null)
                                <p class="text-gray-500 dark:text-gray-400">Belum diunggah</p>
                            @else
                                <div class="mt-1 flex flex-wrap items-center gap-2">
                                    <x-filament::badge :color="match ($dokumen->status) { StatusDokumen::Diterima => 'success', StatusDokumen::Ditolak => 'danger', default => 'gray' }" class="w-fit">{{ $dokumen->status->label() }}</x-filament::badge>
                                    @if ($pdf)
                                        <a href="{{ $url }}" target="_blank" rel="noopener" class="text-primary-600 hover:underline dark:text-primary-400">Buka PDF</a>
                                    @endif
                                </div>
                                @if ($dokumen->catatan)
                                    <p class="mt-1 text-danger-600 dark:text-danger-400">Catatan: {{ $dokumen->catatan }}</p>
                                @endif
                                @if ($dokumen->diperiksaOleh)
                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Diperiksa {{ $dokumen->diperiksaOleh->nama }}, {{ $dokumen->diperiksa_pada?->format('d/m/Y H.i') }}</p>
                                @endif
                            @endif
                        </div>
                        @if ($dokumen && $this->dokumenDapatDiperiksa())
                            <div class="flex gap-2">
                                {{-- Tombol tersembunyi yang dicetak langsung tetap tampil pudar, jadi keterlihatannya diperiksa di sini. --}}
                                @foreach ([$this->tolakDokumenAction, $this->terimaDokumenAction] as $aksi)
                                    @if (($tombol = $aksi(['dokumen' => $dokumen->id]))->isVisible())
                                        {{ $tombol }}
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-filament::section>
    </div>

    <div x-show="tab === 'identitas'" x-cloak>{{ $this->infolistAnak }}</div>
    <div x-show="tab === 'orang-tua'" x-cloak>{{ $this->infolistOrangTua }}</div>
    <div x-show="tab === 'keterangan-lain'" x-cloak>{{ $this->infolistKeterangan }}</div>
    <div x-show="tab === 'buku-induk'" x-cloak>{{ $this->infolistBukuInduk }}</div>

    <div x-show="tab === 'riwayat'" x-cloak class="grid gap-4">
        <x-filament::section icon="lucide-history">
            <x-slot name="heading">Riwayat Status</x-slot>

            <ol class="space-y-3 text-sm">
                @forelse ($this->riwayat() as $riwayat)
                    <li wire:key="riwayat-{{ $riwayat->id }}">
                        <p class="font-medium">{{ $riwayat->status_lama?->label() ?? 'Baru' }} → {{ $riwayat->status_baru->label() }}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $riwayat->created_at->format('d/m/Y H.i') }} · {{ $riwayat->oleh?->nama ?? 'Sistem' }}</p>
                        @if ($riwayat->catatan)
                            <p class="mt-1">{{ $riwayat->catatan }}</p>
                        @endif
                    </li>
                @empty
                    <li class="text-gray-500 dark:text-gray-400">Belum ada riwayat.</li>
                @endforelse
            </ol>
        </x-filament::section>
    </div>

    <div x-show="tab === 'tagihan'" x-cloak class="grid gap-4">
        <x-filament::section icon="lucide-receipt">
            <x-slot name="heading">Tagihan</x-slot>

            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-200 text-xs text-gray-500 dark:border-white/10 dark:text-gray-400">
                    <tr>
                        <th class="py-2 pe-3 font-medium">Tagihan</th>
                        <th class="py-2 pe-3 text-end font-medium">Nominal</th>
                        <th class="py-2 pe-3 text-end font-medium">Terbayar</th>
                        <th class="py-2 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @forelse ($this->tagihan() as $tagihan)
                        <tr wire:key="tagihan-{{ $tagihan->id }}">
                            <td class="py-2 pe-3">{{ $tagihan->nama }}<span class="block text-xs text-gray-500 dark:text-gray-400">jatuh tempo {{ $tagihan->jatuh_tempo->format('d/m/Y') }}{{ $tagihan->keterangan ? ' · '.$tagihan->keterangan : '' }}</span></td>
                            <td class="py-2 pe-3 text-end tabular-nums whitespace-nowrap">{{ Rupiah::format($tagihan->nominal) }}</td>
                            <td class="py-2 pe-3 text-end tabular-nums whitespace-nowrap">{{ Rupiah::format($tagihan->terbayar) }}</td>
                            {{-- Lencana Filament memotong labelnya saat sel menyempit; w-max menahan sel selebar lencananya (temuan U1 cek ulang 4.7). --}}
                            <td class="py-2 whitespace-nowrap telaga-status-tagihan"><x-filament::badge :color="$tagihan->status->warna()" class="w-max">{{ $tagihan->status->label() }}</x-filament::badge></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-2 text-gray-500 dark:text-gray-400">Belum ada tagihan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-filament::section>
    </div>
    </div>

    <x-filament-actions::modals />
</x-filament-panels::page>
