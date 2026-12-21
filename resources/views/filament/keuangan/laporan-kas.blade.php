{{-- Laporan kas satu periode (spec 5.2, Task 14.8): saldo awal, uang masuk dan keluar per kategori, titipan, pindah dana, saldo akhir. --}}
@php
    $rupiah = fn (?int $n): string => \App\Support\Rupiah::format($n);
    $judul = ($laporan['akun']?->nama ?? 'Semua akun').' · '.$laporan['periode']->nama;
@endphp
<div class="space-y-4" data-laporan="kas">
    @php
        $selisih = $laporan['totalMasuk'] - $laporan['totalKeluar'];
    @endphp
    {{-- Strip kartu bersama (Task 14.11): angka sama dengan blok total di bawah, tanpa kueri tambahan. --}}
    <x-strip-kartu nama="laporan-kas" :kartu="[
        ['kunci' => 'masuk', 'judul' => 'Uang Masuk', 'nilai' => '+'.$rupiah($laporan['totalMasuk']), 'ikon' => 'lucide-arrow-down-left', 'warna' => 'success'],
        ['kunci' => 'keluar', 'judul' => 'Uang Keluar', 'nilai' => '−'.$rupiah($laporan['totalKeluar']), 'ikon' => 'lucide-arrow-up-right', 'warna' => 'danger'],
        ['kunci' => 'selisih', 'judul' => 'Selisih', 'nilai' => ($selisih >= 0 ? '+' : '−').$rupiah(abs($selisih)), 'ikon' => 'lucide-scale', 'warna' => $selisih >= 0 ? 'success' : 'danger', 'keterangan' => 'Masuk dikurangi keluar'],
    ]" />

    <x-filament::section icon="lucide-landmark">
        <x-slot name="heading">{{ $judul }}</x-slot>
        <x-slot name="afterHeader"><x-aksi-kartu /></x-slot>
        <x-slot name="description">
            {{ $laporan['bulan']->format('d/m/Y') }} sampai {{ $laporan['sampai']->format('d/m/Y') }}.
            Catatan yang dibatalkan tidak dihitung, karena koreksinya bertanggal sama dengan catatan semula.
        </x-slot>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <tbody>
                    <tr class="border-b border-gray-200 font-semibold dark:border-white/10">
                        <td class="py-2 pe-3">Saldo awal</td>
                        <td class="py-2 text-end tabular-nums" data-baris="saldo-awal">{{ $rupiah($laporan['saldoAwal']) }}</td>
                    </tr>
                    @if ($laporan['saldoAwalBaru'] > 0)
                        <tr class="border-b border-gray-100 dark:border-white/5">
                            <td class="py-2 pe-3">Saldo awal akun yang dibuat di periode ini</td>
                            <td class="py-2 text-end tabular-nums">{{ $rupiah($laporan['saldoAwalBaru']) }}</td>
                        </tr>
                    @endif

                    <tr><td class="pt-4 pb-1 text-xs font-medium uppercase text-gray-500 dark:text-gray-400" colspan="2">Uang masuk</td></tr>
                    @forelse ($laporan['masuk'] as $baris)
                        <tr class="border-b border-gray-100 dark:border-white/5">
                            <td class="py-2 ps-3 pe-3">{{ $baris['kategori'] }}</td>
                            <td class="py-2 text-end tabular-nums">{{ $rupiah($baris['jumlah']) }}</td>
                        </tr>
                    @empty
                        <tr><td class="py-2 ps-3 text-gray-500 dark:text-gray-400" colspan="2">Tidak ada uang masuk.</td></tr>
                    @endforelse
                    {{-- Blok total berlatar lembut dengan ikon dan tanda, warna teks dipilih lolos kontras di mode gelap (keputusan 189). --}}
                    <tr aria-hidden="true"><td class="h-2" colspan="2"></td></tr>
                    <tr data-blok="total-masuk">
                        <td class="rounded-s-xl bg-success-50 px-4 py-3 text-base font-extrabold text-success-800 dark:bg-success-500/15 dark:text-success-300">
                            <span class="flex items-center gap-2"><x-filament::icon icon="lucide-arrow-down-left" class="size-5" />Total uang masuk</span>
                        </td>
                        <td class="rounded-e-xl bg-success-50 px-4 py-3 text-end text-base font-extrabold tabular-nums text-success-800 dark:bg-success-500/15 dark:text-success-300" data-baris="total-masuk">+{{ $rupiah($laporan['totalMasuk']) }}</td>
                    </tr>

                    <tr><td class="pt-4 pb-1 text-xs font-medium uppercase text-gray-500 dark:text-gray-400" colspan="2">Uang keluar</td></tr>
                    @forelse ($laporan['keluar'] as $baris)
                        <tr class="border-b border-gray-100 dark:border-white/5">
                            <td class="py-2 ps-3 pe-3">{{ $baris['kategori'] }}</td>
                            <td class="py-2 text-end tabular-nums">{{ $rupiah($baris['jumlah']) }}</td>
                        </tr>
                    @empty
                        <tr><td class="py-2 ps-3 text-gray-500 dark:text-gray-400" colspan="2">Tidak ada uang keluar.</td></tr>
                    @endforelse
                    <tr aria-hidden="true"><td class="h-2" colspan="2"></td></tr>
                    <tr data-blok="total-keluar">
                        <td class="rounded-s-xl bg-danger-50 px-4 py-3 text-base font-extrabold text-danger-800 dark:bg-danger-500/15 dark:text-danger-300">
                            <span class="flex items-center gap-2"><x-filament::icon icon="lucide-arrow-up-right" class="size-5" />Total uang keluar</span>
                        </td>
                        <td class="rounded-e-xl bg-danger-50 px-4 py-3 text-end text-base font-extrabold tabular-nums text-danger-800 dark:bg-danger-500/15 dark:text-danger-300" data-baris="total-keluar">−{{ $rupiah($laporan['totalKeluar']) }}</td>
                    </tr>

                    <tr><td class="pt-4 pb-1 text-xs font-medium uppercase text-gray-500 dark:text-gray-400" colspan="2">Titipan tabungan (bukan pemasukan atau pengeluaran sekolah)</td></tr>
                    <tr class="border-b border-gray-100 dark:border-white/5">
                        <td class="py-2 ps-3 pe-3">Titipan tabungan masuk</td>
                        <td class="py-2 text-end tabular-nums" data-baris="titipan-masuk">{{ $rupiah($laporan['titipanMasuk']) }}</td>
                    </tr>
                    <tr class="border-b border-gray-100 dark:border-white/5">
                        <td class="py-2 ps-3 pe-3">Titipan tabungan keluar</td>
                        <td class="py-2 text-end tabular-nums" data-baris="titipan-keluar">{{ $rupiah($laporan['titipanKeluar']) }}</td>
                    </tr>

                    @if ($laporan['akun'] !== null)
                        <tr><td class="pt-4 pb-1 text-xs font-medium uppercase text-gray-500 dark:text-gray-400" colspan="2">Pindah dana</td></tr>
                        <tr class="border-b border-gray-100 dark:border-white/5">
                            <td class="py-2 ps-3 pe-3">Pindah dana masuk</td>
                            <td class="py-2 text-end tabular-nums" data-baris="pindah-masuk">{{ $rupiah($laporan['pindahMasuk']) }}</td>
                        </tr>
                        <tr class="border-b border-gray-100 dark:border-white/5">
                            <td class="py-2 ps-3 pe-3">Pindah dana keluar</td>
                            <td class="py-2 text-end tabular-nums" data-baris="pindah-keluar">{{ $rupiah($laporan['pindahKeluar']) }}</td>
                        </tr>
                    @endif

                    <tr aria-hidden="true"><td class="h-2" colspan="2"></td></tr>
                    <tr data-blok="saldo-akhir">
                        <td class="rounded-s-xl bg-gray-100 px-4 py-4 text-xl font-extrabold text-gray-950 dark:bg-white/10 dark:text-white">Saldo akhir</td>
                        <td class="rounded-e-xl bg-gray-100 px-4 py-4 text-end text-xl font-extrabold tabular-nums text-gray-950 dark:bg-white/10 dark:text-white" data-baris="saldo-akhir">{{ $rupiah($laporan['saldoAkhir']) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </x-filament::section>

    @if ($laporan['akun'] === null)
        <x-filament::section icon="lucide-wallet" :compact="true">
            <x-slot name="heading">Saldo Akhir per Akun</x-slot>
            <x-slot name="description">Uang milik sekolah adalah total saldo semua akun dikurangi total saldo tabungan semua murid.</x-slot>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <tbody>
                        @foreach ($laporan['perAkun'] as $baris)
                            <tr class="border-b border-gray-100 dark:border-white/5" wire:key="akun-{{ $loop->index }}">
                                <td class="py-2 pe-3">{{ $baris['nama'] }}</td>
                                <td class="py-2 text-end tabular-nums">{{ $rupiah($baris['saldoAkhir']) }}</td>
                            </tr>
                        @endforeach
                        <tr class="border-b border-gray-200 font-medium dark:border-white/10">
                            <td class="py-2 pe-3">Total saldo semua akun</td>
                            <td class="py-2 text-end tabular-nums">{{ $rupiah($laporan['saldoAkhir']) }}</td>
                        </tr>
                        <tr class="border-b border-gray-100 dark:border-white/5">
                            <td class="py-2 pe-3">Total saldo tabungan semua murid</td>
                            <td class="py-2 text-end tabular-nums" data-baris="saldo-tabungan">{{ $rupiah($laporan['saldoTabungan']) }}</td>
                        </tr>
                        <tr class="font-semibold">
                            <td class="py-2 pe-3">Uang milik sekolah</td>
                            <td class="py-2 text-end tabular-nums" data-baris="uang-sekolah">{{ $rupiah($laporan['uangSekolah']) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    @endif
</div>
