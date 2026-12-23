@props(['tagihan', 'kosong' => ''])
{{--
    Daftar tagihan satu anak di halaman Tagihan portal wali (Task 14.25): kartu di bawah 1024 px, tabel mulai 1024 px,
    dengan sisa, jatuh tempo ("lewat N hari" merah bila terlambat), dan status. Tanpa tombol bayar per baris: satu tombol
    Unggah Bukti Transfer ada di ringkasan. Daftar dengan tombol Bayar Tagihan Ini tetap dipakai halaman PPDB (daftar-tagihan).
--}}
@php
    $warna = fn (string $w): string => match ($w) { 'danger' => 'bahaya', 'warning' => 'peringatan', 'success' => 'sukses', default => 'netral' };
    $baris = $tagihan->map(function ($satu) use ($warna): array {
        $belumLunas = in_array($satu->status, \App\Enums\Keuangan\StatusTagihan::belumLunas(), true);
        $lewatHari = $belumLunas && $satu->jatuh_tempo->lt(today()) ? (int) $satu->jatuh_tempo->copy()->startOfDay()->diffInDays(today()) : 0;
        $menunggu = (bool) $satu->getAttribute('bukti_menunggu');

        return [
            'model' => $satu,
            'belumLunas' => $belumLunas,
            'lewatHari' => $lewatHari,
            'jumlah' => $belumLunas ? $satu->sisa() : $satu->nominal,
            'statusTeks' => $menunggu && $belumLunas ? 'Menunggu verifikasi' : $satu->status->label(),
            'statusWarna' => $menunggu && $belumLunas ? 'peringatan' : $warna($satu->status->warna()),
        ];
    });
@endphp
@if ($baris->isEmpty())
    <x-keadaan.kosong judul="Belum ada tagihan" :keterangan="$kosong" />
@else
    {{-- Ponsel: kartu. --}}
    <ul class="divide-y divide-garis overflow-hidden rounded-kartu border border-garis bg-permukaan lg:hidden" data-daftar="tagihan-kartu">
        @foreach ($baris as $b)
            @php($satu = $b['model'])
            <li wire:key="tagihan-kartu-{{ $satu->id }}" class="space-y-1.5 px-4 py-3">
                <div class="flex items-start justify-between gap-3">
                    <p class="min-w-0 font-medium text-tinta">{{ $satu->nama }}</p>
                    <span class="angka shrink-0 font-semibold text-tinta">{{ \App\Support\Rupiah::format($b['jumlah']) }}</span>
                </div>
                @if ($satu->keterangan)
                    <p class="text-sm text-redup">{{ ucfirst($satu->keterangan) }}</p>
                @endif
                @if ($satu->keringanan_murid_id !== null && $satu->relationLoaded('keringananMurid') && $satu->keringananMurid !== null)
                    <p class="text-sm text-sukses-teks" data-keringanan>Keringanan {{ $satu->keringananMurid->persen }}% · dari {{ \App\Support\Rupiah::format($satu->nominalPenuh()) }}</p>
                @endif
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p @class(['text-sm', 'font-semibold text-bahaya' => $b['lewatHari'] > 0, 'text-redup' => $b['lewatHari'] === 0])>
                        Jatuh tempo {{ $satu->jatuh_tempo->format('d/m/Y') }}@if ($b['lewatHari'] > 0) · lewat {{ $b['lewatHari'] }} hari @endif
                    </p>
                    <x-label-status :warna="$b['statusWarna']">{{ $b['statusTeks'] }}</x-label-status>
                </div>
                @if ($satu->status === \App\Enums\Keuangan\StatusTagihan::Sebagian)
                    <p class="text-sm text-redup">Terbayar {{ \App\Support\Rupiah::format($satu->terbayar) }} dari {{ \App\Support\Rupiah::format($satu->nominal) }}</p>
                @endif
            </li>
        @endforeach
    </ul>

    {{-- PC: tabel. --}}
    <div class="hidden overflow-hidden rounded-kartu border border-garis bg-permukaan lg:block" data-daftar="tagihan-tabel">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-garis bg-permukaan-2 text-xs font-semibold uppercase tracking-wide text-redup">
                <tr>
                    <th scope="col" class="px-4 py-3">Tagihan</th>
                    <th scope="col" class="px-4 py-3">Jatuh Tempo</th>
                    <th scope="col" class="px-4 py-3 text-right">Jumlah</th>
                    <th scope="col" class="px-4 py-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-garis">
                @foreach ($baris as $b)
                    @php($satu = $b['model'])
                    <tr wire:key="tagihan-tabel-{{ $satu->id }}">
                        <td class="px-4 py-3">
                            <p class="font-medium text-tinta">{{ $satu->nama }}</p>
                            @if ($satu->keterangan)
                                <p class="text-redup">{{ ucfirst($satu->keterangan) }}</p>
                            @endif
                            @if ($satu->keringanan_murid_id !== null && $satu->relationLoaded('keringananMurid') && $satu->keringananMurid !== null)
                                <p class="text-sukses-teks">Keringanan {{ $satu->keringananMurid->persen }}% · dari {{ \App\Support\Rupiah::format($satu->nominalPenuh()) }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <p class="text-tinta">{{ $satu->jatuh_tempo->format('d/m/Y') }}</p>
                            @if ($b['lewatHari'] > 0)
                                <p class="font-semibold text-bahaya">lewat {{ $b['lewatHari'] }} hari</p>
                            @endif
                        </td>
                        <td class="angka px-4 py-3 text-right">
                            <p class="font-semibold text-tinta">{{ \App\Support\Rupiah::format($b['jumlah']) }}</p>
                            @if ($satu->status === \App\Enums\Keuangan\StatusTagihan::Sebagian)
                                <p class="text-xs text-redup">terbayar {{ \App\Support\Rupiah::format($satu->terbayar) }} dari {{ \App\Support\Rupiah::format($satu->nominal) }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3"><x-label-status :warna="$b['statusWarna']">{{ $b['statusTeks'] }}</x-label-status></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
