{{-- Ringkasan kelengkapan draf rapor di halaman Isi Rapor (spec 7.3, 7.4): kemajuan, isian yang masih kosong, catatan pengembalian, dan alasan revisi. --}}
{{-- Jarak dipasang inline karena kelas Tailwind kustom tidak selalu ikut dibangun di tema panel. --}}
<div class="rounded-lg border border-gray-200 bg-gray-50 text-sm dark:border-white/10 dark:bg-white/5" style="padding: 0.75rem 1rem;" data-rapor="kelengkapan">
    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 0.5rem;">
        <span class="font-medium">Status: {{ $status }}@if ($versi > 1) · Versi {{ $versi }}@endif</span>
        <span>{{ $terisi }} dari {{ $total }} isian wajib terisi</span>
        {{-- Tombol Pratinjau, Ajukan, dan sejenisnya ada di kartu ini (Task 14.5), bukan di kepala halaman. --}}
        <x-aksi-kartu style="margin-inline-start: auto;" />
    </div>
    <div class="rounded-full bg-gray-200 dark:bg-white/10" style="height: 0.35rem; margin-top: 0.4rem;">
        <div class="rounded-full bg-primary-600" style="height: 0.35rem; width: {{ $total > 0 ? round($terisi / $total * 100) : 0 }}%;"></div>
    </div>
    @if ($catatan)
        <div class="rounded-lg border border-warning-300 bg-warning-50 text-warning-800 dark:border-warning-500/30 dark:bg-warning-500/10 dark:text-warning-300" style="padding: 0.6rem 0.8rem; margin-top: 0.6rem;" data-rapor="catatan-pengembalian">
            <p class="font-medium">Dikembalikan Kepala RA dengan catatan:</p>
            <p style="white-space: pre-line; margin-top: 0.2rem;">{{ $catatan }}</p>
        </div>
    @endif
    @if ($alasanRevisi)
        <p class="text-gray-700 dark:text-gray-300" style="margin-top: 0.5rem;" data-rapor="alasan-revisi">Revisi dibuka dengan alasan: {{ $alasanRevisi }}</p>
    @endif
    @unless ($dapatDiubah)
        <p class="text-gray-600 dark:text-gray-400" style="margin-top: 0.5rem;">Rapor ini hanya dapat dilihat.</p>
    @endunless
    @if ($kekurangan !== [])
        <p class="font-medium" style="margin-top: 0.6rem;">Yang masih kosong:</p>
        <ul class="list-disc text-gray-700 dark:text-gray-300" style="padding-left: 1.25rem; margin-top: 0.2rem;">
            @foreach ($kekurangan as $kalimat)
                <li>{{ $kalimat }}</li>
            @endforeach
        </ul>
    @else
        <p class="text-success-700 dark:text-success-400" style="margin-top: 0.5rem;">Semua isian wajib sudah terisi.</p>
    @endif
</div>
