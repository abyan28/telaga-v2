{{-- Logo, nama aplikasi, dan nama sekolah di kepala sidebar panel staf (saat sidebar terbuka). --}}
<span class="telaga-merek">
    <x-logo />
    <span class="telaga-merek-teks">
        <span class="telaga-merek-nama">{{ $pengaturan->namaAplikasi() }}</span>
        @if ($pengaturan->namaSekolah() !== '')
            <span class="telaga-merek-sekolah">{{ $pengaturan->namaSekolah() }}</span>
        @endif
    </span>
</span>
