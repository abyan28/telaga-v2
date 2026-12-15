{{--
    Footer dasar kartu konten panel staf dan portal wali (spec 11.1): hak cipta dengan nama sekolah, lalu nama aplikasi
    beserta kepanjangannya. Di layar sempit hanya bagian hak cipta.
--}}
<footer {{ $attributes->class('telaga-footer border-t border-garis px-6 py-4 text-center text-xs leading-5 text-redup') }}>
    <p>
        <span>&copy; {{ now()->year }}@if ($pengaturan->namaSekolah() !== '') {{ $pengaturan->namaSekolah() }}@endif</span><span class="hidden sm:inline"> · {{ $pengaturan->namaAplikasi() }}@if ($pengaturan->kepanjanganAplikasi() !== '') - {{ $pengaturan->kepanjanganAplikasi() }}@endif</span>. Hak cipta dilindungi.
    </p>
</footer>
