@props(['profil'])
{{-- Profil sekolah di pita hijau: profil dan visi di kiri, misi bernomor di kanan. --}}
<section id="profil" data-bagian="profil" aria-labelledby="judul-profil" class="pita-hijau">
    <div class="mx-auto max-w-6xl space-y-10 px-6 py-16">
        <div class="muncul space-y-4">
            <h2 id="judul-profil" class="text-3xl font-extrabold">Profil Sekolah</h2>
            @if ($profil['profil'])
                <p class="max-w-2xl whitespace-pre-line">{{ $profil['profil'] }}</p>
            @endif
            @if ($profil['akreditasi'])
                <p class="pita-label text-sm font-semibold">Akreditasi: {{ $profil['akreditasi'] }}</p>
            @endif
        </div>

        @if ($profil['visi'] || $profil['misi'])
            <div @class(['grid gap-10', 'lg:grid-cols-2' => $profil['visi'] && $profil['misi']])>
                @if ($profil['visi'])
                    <div class="muncul space-y-3">
                        <h3 class="pita-label text-sm font-bold">Visi</h3>
                        <p class="max-w-2xl whitespace-pre-line text-2xl font-extrabold leading-snug sm:text-3xl">{{ $profil['visi'] }}</p>
                    </div>
                @endif
                @if ($profil['misi'])
                    <div class="space-y-3">
                        <h3 class="pita-label muncul text-sm font-bold">Misi</h3>
                        <ol>
                            @foreach ($profil['misi'] as $butir)
                                <li class="muncul flex gap-4 border-t border-white/25 py-3.5">
                                    <span class="pita-label angka w-7 shrink-0 font-extrabold" aria-hidden="true">{{ $loop->iteration }}</span>
                                    <span>{{ $butir }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @endif
            </div>
        @endif
    </div>
</section>
