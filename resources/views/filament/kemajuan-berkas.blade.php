{{--
    Bilah kemajuan berkas yang dibuat di antrean (spec 7.9). Dipakai selama keadaannya `antre` atau `proses`;
    halaman pemanggil yang memuat ulang keadaan. `$keadaan`: status, kerjakan, total. `$apa`: nama berkas. `$satuan`: yang dihitung.
--}}
@php
    $total = max(1, (int) $keadaan['total']);
    $persen = min(100, (int) floor((int) $keadaan['kerjakan'] / $total * 100));
    $menunggu = $keadaan['status'] === 'antre';
@endphp
<div style="width: 100%;">
    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; margin-bottom: 0.5rem;">
        <span style="display: flex; align-items: center; gap: 0.5rem;">
            <x-filament::loading-indicator style="width: 1.1rem; height: 1.1rem;" />
            <span>
                @if ($menunggu)
                    {{ $apa }} menunggu giliran dibuat. Biasanya mulai dalam satu menit.
                @elseif ((int) $keadaan['kerjakan'] >= (int) $keadaan['total'])
                    {{ $apa }} sedang digabungkan menjadi satu berkas.
                @else
                    {{ $apa }} sedang dibuat: {{ $keadaan['kerjakan'] }} dari {{ $keadaan['total'] }} {{ $satuan }}.
                @endif
            </span>
        </span>
        <span style="font-variant-numeric: tabular-nums;">{{ $persen }}%</span>
    </div>
    <div class="bg-gray-200 dark:bg-white/10" style="height: 0.5rem; border-radius: 9999px; overflow: hidden;" role="progressbar" aria-label="Kemajuan {{ $apa }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $persen }}">
        <div class="bg-primary-600" style="height: 100%; width: {{ $persen }}%; transition: width 400ms ease-out;"></div>
    </div>
</div>
