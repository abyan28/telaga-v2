{{-- Foto pembuka yang tersimpan (spec 9.1). --}}
@if ($url)
    <img src="{{ $url }}" alt="Foto pembuka situs sekolah" style="max-height: 14rem; max-width: 100%; border-radius: 0.5rem;" data-foto-pembuka>
@else
    <p class="text-sm text-gray-500 dark:text-gray-400" data-kosong="foto-pembuka">Belum diunggah. Landing page tampil tanpa foto pembuka.</p>
@endif
