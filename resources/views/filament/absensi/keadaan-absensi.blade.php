{{-- Keadaan pilihan di halaman Absensi Kelas (spec 6.2): alasan tidak dapat diisi, atau tanda absensi yang sudah tersimpan. --}}
{{-- Jarak dalam dan antar-kotak dipasang inline karena kelas Tailwind kustom tidak selalu ikut dibangun di tema panel. --}}
<div style="display: flex; flex-direction: column; gap: 0.75rem;">
@if ($menunggu > 0)
    <div class="rounded-lg border border-warning-300 bg-warning-50 text-sm text-warning-800 dark:border-warning-500/30 dark:bg-warning-500/10 dark:text-warning-300" style="padding: 0.75rem 1rem;" data-keadaan="pengajuan-menunggu">
        {{ $menunggu }} pengajuan izin atau sakit dari wali menunggu diproses.
        <a href="{{ $urlPengajuan }}" class="font-medium underline">Buka Pengajuan Izin</a>
    </div>
@endif
@if ($keadaan['pesan'])
    <div class="rounded-lg border border-warning-300 bg-warning-50 text-sm text-warning-800 dark:border-warning-500/30 dark:bg-warning-500/10 dark:text-warning-300" style="padding: 0.75rem 1rem;" data-keadaan="tidak-bisa">
        {{ $keadaan['pesan'] }}
    </div>
@elseif ($keadaan['bisaDiisi'])
    <div class="rounded-lg border text-sm {{ $keadaan['tersimpan'] ? 'border-info-300 bg-info-50 text-info-800 dark:border-info-500/30 dark:bg-info-500/10 dark:text-info-300' : 'border-gray-200 bg-gray-50 text-gray-700 dark:border-white/10 dark:bg-white/5 dark:text-gray-300' }}" style="padding: 0.75rem 1rem;" data-keadaan="bisa">
        {{ $keadaan['tersimpan'] ?? 'Belum diisi. Semua murid sudah terpilih Hadir; ubah murid yang tidak masuk, lalu tekan Simpan Absensi.' }}
        <span class="block text-xs opacity-80">{{ $keadaan['jumlahMurid'] }} murid</span>
    </div>
@endif
</div>
