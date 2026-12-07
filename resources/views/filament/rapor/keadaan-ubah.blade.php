{{-- Keadaan halaman rapor (spec 7.3): pesan bila kelas terpilih tidak dapat diubah akun. --}}
@if ($pilihan && ! $dapatDiubah)
    <div class="rounded-lg border border-warning-300 bg-warning-50 text-sm text-warning-800 dark:border-warning-500/30 dark:bg-warning-500/10 dark:text-warning-300" style="padding: 0.75rem 1rem;" data-keadaan="hanya-baca">
        Halaman ini hanya dapat dilihat: Anda tidak sedang mengampu kelas ini, atau tahun ajarannya sudah Selesai.
    </div>
@endif
