{{-- Ringkasan kelengkapan draf rapor di halaman Isi Rapor (spec 7.3): kemajuan dan isian yang masih kosong. --}}
{{-- Jarak dipasang inline karena kelas Tailwind kustom tidak selalu ikut dibangun di tema panel. --}}
<div class="rounded-lg border border-gray-200 bg-gray-50 text-sm dark:border-white/10 dark:bg-white/5" style="padding: 0.75rem 1rem;" data-rapor="kelengkapan">
    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 0.5rem;">
        <span class="font-medium">Status: {{ $status }}</span>
        <span>{{ $terisi }} dari {{ $total }} isian wajib terisi</span>
    </div>
    <div class="rounded-full bg-gray-200 dark:bg-white/10" style="height: 0.35rem; margin-top: 0.4rem;">
        <div class="rounded-full bg-primary-600" style="height: 0.35rem; width: {{ $total > 0 ? round($terisi / $total * 100) : 0 }}%;"></div>
    </div>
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
