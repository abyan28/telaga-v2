@props(['kontak', 'medsos' => [], 'judul', 'pratinjau' => false])
{{--
    Kontak (ui 9): alamat dan kontak berikon, tombol media sosial, dan peta Google Maps satu lokasi. Tombol Buka Google Maps
    ada di baris di bawah peta, supaya tidak menutupi kontrol peta.
    Peta tertutup lapisan sampai diklik, agar gulir halaman tidak berubah menjadi zoom peta, dan tertutup lagi saat
    kursor keluar atau ada klik di luar peta.
--}}
<section id="kontak" data-bagian="kontak" aria-labelledby="judul-kontak" class="band layar">
    <div class="isi dua" style="align-items: stretch">
        <div class="kontak-isi">
            <x-landing.kepala :isi="$judul" id="judul-kontak" kiri style="margin-bottom: 8px" />
            <div class="kontak-isi" data-urut="kiri">
                @if ($kontak['alamat'])
                    <div class="baris-kontak"><div class="ik"><x-lucide-map-pin aria-hidden="true" /></div><div><span>Alamat</span><b>{{ $kontak['alamat'] }}</b></div></div>
                @endif
                @if ($kontak['telepon'])
                    <div class="baris-kontak" data-kontak="telepon"><div class="ik"><x-lucide-phone aria-hidden="true" /></div><div><span>Telepon</span><a href="{{ $kontak['urlTelepon'] }}">{{ $kontak['telepon'] }}</a></div></div>
                @endif
                @if ($kontak['whatsapp'])
                    <div class="baris-kontak"><div class="ik"><x-lucide-message-circle aria-hidden="true" /></div><div><span>WhatsApp</span><a href="{{ $kontak['urlWhatsapp'] }}" target="_blank" rel="noopener">{{ $kontak['whatsapp'] }}</a></div></div>
                @endif
                @if ($kontak['email'])
                    <div class="baris-kontak"><div class="ik"><x-lucide-mail aria-hidden="true" /></div><div><span>Email</span><a href="mailto:{{ $kontak['email'] }}">{{ $kontak['email'] }}</a></div></div>
                @endif
                @if ($kontak['jam'])
                    <div class="baris-kontak"><div class="ik"><x-lucide-clock aria-hidden="true" /></div><div><span>Jam layanan</span><b>{{ $kontak['jam'] }}</b></div></div>
                @endif
            </div>
            @if ($medsos)
                <div class="ikuti m" data-m="naik"><b>Ikuti kami</b><x-landing.medsos :tombol="$medsos" /></div>
            @endif
        </div>
        <div class="peta-kolom">
            <div
                class="peta m"
                data-m="zoom"
                x-data="{ aktif: false }"
                x-on:mouseleave="aktif = false"
                x-on:click.outside="aktif = false"
            >
                {{-- Peta Google butuh skrip, yang dimatikan di pratinjau. --}}
                @if ($pratinjau)
                    <p class="kosong-pratinjau">Peta Google Maps tampil di situs.</p>
                @else
                    <iframe title="Peta lokasi sekolah" src="{{ $kontak['urlBingkaiPeta'] }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                    <button type="button" class="peta-penutup" x-show="! aktif" x-on:click="aktif = true" aria-label="Aktifkan peta untuk digeser dan diperbesar">
                        <span aria-hidden="true">Klik untuk menggeser peta</span>
                    </button>
                @endif
            </div>
            <a class="tombol utama kecil buka-peta" href="{{ $kontak['urlPeta'] }}" target="_blank" rel="noopener">Buka Google Maps</a>
        </div>
    </div>
</section>
