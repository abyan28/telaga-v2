@props(['kontak'])
{{-- Kontak di pita hijau: alamat dan kontak di kiri, peta satu lokasi di bingkai lengkung di kanan. --}}
<section id="kontak" data-bagian="kontak" aria-labelledby="judul-kontak" class="pita-hijau">
    <div class="mx-auto grid max-w-6xl items-center gap-10 px-6 py-16 lg:grid-cols-2">
        <div class="muncul space-y-5">
            <h2 id="judul-kontak" class="text-3xl font-extrabold">Kunjungi Kami</h2>
            @if ($kontak['alamat'])
                <p class="max-w-xl whitespace-pre-line text-lg">{{ $kontak['alamat'] }}</p>
            @endif
            <dl class="grid grid-cols-[max-content_minmax(0,1fr)] items-center gap-x-5">
                @if ($kontak['telepon'])
                    <dt class="pita-label">Telepon</dt>
                    <dd data-kontak="telepon"><a class="inline-flex min-h-11 items-center underline" href="{{ $kontak['urlTelepon'] }}">{{ $kontak['telepon'] }}</a></dd>
                @endif
                @if ($kontak['whatsapp'])
                    <dt class="pita-label">WhatsApp</dt>
                    <dd><a class="inline-flex min-h-11 items-center underline" href="{{ $kontak['urlWhatsapp'] }}" rel="noopener" target="_blank">{{ $kontak['whatsapp'] }}</a></dd>
                @endif
                @if ($kontak['email'])
                    <dt class="pita-label">Email</dt>
                    <dd><a class="inline-flex min-h-11 items-center underline wrap-anywhere" href="mailto:{{ $kontak['email'] }}">{{ $kontak['email'] }}</a></dd>
                @endif
                @if ($kontak['jam'])
                    <dt class="pita-label py-2.5">Jam layanan</dt>
                    <dd class="py-2.5">{{ $kontak['jam'] }}</dd>
                @endif
            </dl>
            <a href="{{ $kontak['urlPeta'] }}" target="_blank" rel="noopener" class="transisi-warna inline-flex min-h-12 items-center rounded-kontrol bg-[#f6eccf] px-5 font-bold text-[#0a4d37] hover:bg-white">Buka di Google Maps</a>
        </div>

        {{-- Ruang di atas peta menampung lengkungan, supaya tombol perbesaran peta tidak terpotong. --}}
        <div class="muncul rounded-b-kartu rounded-t-[10rem] border-2 border-white/30 bg-white/10 p-3 pt-20">
            <iframe title="Peta lokasi sekolah" src="{{ $kontak['urlBingkaiPeta'] }}" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" class="block h-72 w-full rounded-kontrol"></iframe>
        </div>
    </div>
</section>
