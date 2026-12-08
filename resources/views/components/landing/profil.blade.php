@props(['profil', 'judul'])
{{-- Profil (ui 9): judul, profil sekolah, visi, misi bertanda centang, akreditasi, dan ilustrasi maskot mengaji. --}}
<section id="profil" data-bagian="profil" aria-labelledby="judul-profil" class="krem band layar">
    <div class="isi dua">
        <div>
            <h2 id="judul-profil" class="pecah">{{ $judul['judul'] }}</h2>
            @if ($profil['profil'])
                <p class="profil-teks m" data-m="naik">{{ $profil['profil'] }}</p>
            @endif
            @if ($profil['visi'])
                <p class="visi m" data-m="naik"><span class="sr-only">Visi: </span>"{{ $profil['visi'] }}"</p>
            @endif
            @if ($profil['misi'])
                <h3 class="sr-only">Misi</h3>
                <ul class="misi" data-urut="kiri">
                    @foreach ($profil['misi'] as $butir)
                        <li>
                            <svg viewBox="-20 -20 40 40" aria-hidden="true"><circle r="19" fill="#F2B632"/><path d="m-8 0 5 6 11-12" stroke="#2A1D00" stroke-width="4" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <span>{{ $butir }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
            @if ($profil['akreditasi'])
                <span class="lencana m" data-m="pop"><x-lucide-award aria-hidden="true" />Akreditasi: {{ $profil['akreditasi'] }}</span>
            @endif
        </div>
        <div class="mengaji m" data-m="zoom" role="img" aria-label="Ilustrasi anak berpeci memegang Al-Qur'an dan anak berkerudung berdoa">
            <x-landing.ilustrasi nama="mengaji" />
        </div>
    </div>
</section>
