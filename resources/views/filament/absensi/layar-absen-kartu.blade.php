{{-- Layar Absen Kartu (spec 13.3): kartu putih di atas latar kertas hangat, warna hanya sebagai aksen. Logika di resources/js/absen-kartu.js. --}}
<x-filament-panels::page>
    <style>
        /* Layar penuh untuk HP absensi: sidebar, bilah atas, dan kaki panel disembunyikan selama halaman ini tampil. */
        body:has([data-layar-kartu]) .fi-sidebar,
        body:has([data-layar-kartu]) .telaga-bilah-atas,
        body:has([data-layar-kartu]) .fi-header,
        body:has([data-layar-kartu]) .fi-footer { display: none !important; }
        body:has([data-layar-kartu]) .fi-page-header-main-ctn { padding: 0 !important; row-gap: 0 !important; }
        body:has([data-layar-kartu]) .fi-main { max-width: 100% !important; padding: 0 !important; }
        .lak { --hijau: #0E6B63; --hijau-lembut: #DDEFEA; --hijau-teks: #0A524C; --biru: #245DA8; --biru-lembut: #E1ECF9; --biru-teks: #1B4580; --merah: #B3261E; --merah-lembut: #FBE7E4; --merah-teks: #8C1D17; --jingga: #B45309; --jingga-lembut: #FDEBD3; --jingga-teks: #8A3F07; --garis: #E4DDCF; --tinta: #1E2B28; --redup: #56605C;
            min-height: 100dvh; background: #FAF7F1; color: var(--tinta); font-family: 'Plus Jakarta Sans', system-ui, sans-serif; display: flex; flex-direction: column; align-items: center; gap: 1rem; padding: 1rem; box-sizing: border-box; }
        .lak * { box-sizing: border-box; }
        .lak-kepala { width: 100%; max-width: 34rem; display: flex; justify-content: space-between; align-items: flex-end; gap: 1rem; }
        .lak-merek { display: flex; align-items: center; gap: .75rem; min-width: 0; }
        .lak-logo { width: 2.75rem; height: 2.75rem; flex: none; object-fit: contain; }
        .lak-sekolah { font-size: 0.8125rem; font-weight: 600; color: var(--redup); }
        .lak-tanggal { font-size: 0.8125rem; color: var(--redup); }
        .lak-jam { font-size: 2.25rem; font-weight: 800; letter-spacing: -0.02em; font-variant-numeric: tabular-nums; line-height: 1; }
        .lak-kartu { width: 100%; max-width: 34rem; flex: 1; background: #fff; border: 1px solid var(--garis); border-radius: 1.5rem; box-shadow: 0 10px 30px -18px rgba(30, 43, 40, .35); padding: 1.5rem 1.25rem; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 1rem; text-align: center; }
        .lak-judul { font-size: 1.375rem; font-weight: 800; }
        .lak-teks { font-size: 0.9375rem; color: var(--redup); max-width: 24rem; }
        .lak-tombol { min-height: 3.25rem; padding: 0 1.75rem; border: 0; border-radius: 999px; background: var(--hijau); color: #fff; font-size: 1rem; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: .5rem; }
        .lak-tombol:focus-visible, .lak-chip:focus-visible { outline: 3px solid var(--biru); outline-offset: 2px; }
        .lak-cincin { position: relative; width: 9rem; height: 9rem; display: grid; place-items: center; }
        .lak-cincin i { position: absolute; inset: 0; border-radius: 50%; border: 2px solid var(--hijau); opacity: 0; animation: lak-denyut 2.4s ease-out infinite; }
        .lak-cincin i:nth-child(2) { animation-delay: .8s; } .lak-cincin i:nth-child(3) { animation-delay: 1.6s; }
        .lak-ikon { width: 4.25rem; height: 4.25rem; border-radius: 50%; background: var(--hijau-lembut); color: var(--hijau-teks); display: grid; place-items: center; }
        @keyframes lak-denyut { 0% { transform: scale(.55); opacity: .7; } 100% { transform: scale(1.1); opacity: 0; } }
        @media (prefers-reduced-motion: reduce) { .lak-cincin i { animation: none; opacity: .25; } }
        .lak-batang { width: 100%; max-width: 20rem; height: .5rem; border-radius: 999px; background: var(--hijau-lembut); overflow: hidden; }
        .lak-batang > span { display: block; height: 100%; background: var(--hijau); border-radius: inherit; transition: width .6s ease; }
        .lak-baris { display: flex; flex-wrap: wrap; justify-content: center; gap: .5rem; }
        .lak-chip { display: inline-flex; align-items: center; gap: .375rem; border: 1px solid var(--garis); background: #fff; color: var(--redup); font-size: .8125rem; font-weight: 600; padding: .375rem .75rem; border-radius: 999px; min-height: 2.25rem; }
        button.lak-chip { cursor: pointer; min-height: 3rem; padding: .5rem 1.125rem; touch-action: manipulation; -webkit-tap-highlight-color: rgba(14, 107, 99, .18); }
        button.lak-chip:active { background: var(--hijau-lembut); }
        .lak-lencana { display: inline-flex; align-items: center; gap: .375rem; padding: .375rem .875rem; border-radius: 999px; font-size: .8125rem; font-weight: 700; }
        .lak-foto { position: relative; width: 8.5rem; height: 8.5rem; display: grid; place-items: center; }
        .lak-foto svg { position: absolute; inset: 0; transform: rotate(-90deg); }
        .lak-foto img, .lak-foto .lak-inisial { width: 6.75rem; height: 6.75rem; border-radius: 50%; object-fit: cover; }
        .lak-inisial { display: grid; place-items: center; font-size: 2.25rem; font-weight: 800; }
        .lak-nama { font-size: 1.5rem; font-weight: 800; line-height: 1.2; }
        .lak-jamlebar { font-size: 2.75rem; font-weight: 800; font-variant-numeric: tabular-nums; line-height: 1; }
        .lak-tema-hijau { --aksen: var(--hijau); --lembut: var(--hijau-lembut); --teks: var(--hijau-teks); }
        .lak-tema-biru { --aksen: var(--biru); --lembut: var(--biru-lembut); --teks: var(--biru-teks); }
        .lak-tema-merah { --aksen: var(--merah); --lembut: var(--merah-lembut); --teks: var(--merah-teks); }
        .lak-tema-jingga { --aksen: var(--jingga); --lembut: var(--jingga-lembut); --teks: var(--jingga-teks); }
        .lak-aksen { background: var(--lembut); color: var(--teks); }
        .lak-kecil { font-size: .8125rem; color: var(--redup); }
        @media (min-width: 900px) { .lak { padding: 2rem; } .lak-kartu { padding: 2.5rem; } .lak-jam { font-size: 3rem; } }
    </style>

    <div class="lak" data-layar-kartu x-data="layarAbsenKartu(@js($konfigurasi))" x-cloak>
        <div class="lak-kepala">
            <div class="lak-merek">
                <x-logo class="lak-logo" />
                <div>
                    <div class="lak-sekolah">{{ $namaSekolah }}</div>
                    <div class="lak-tanggal" x-text="tanggal"></div>
                </div>
            </div>
            <div class="lak-jam" x-text="jam" aria-live="off"></div>
        </div>

        <main class="lak-kartu" aria-live="polite">
            {{-- Belum dimulai: izin NFC dan suara hanya dapat diminta lewat sentuhan --}}
            <template x-if="keadaan === 'belum'">
                <div style="display: contents;" data-keadaan="belum">
                    <div class="lak-ikon"><x-filament::icon icon="lucide-nfc" style="width: 2rem; height: 2rem;" /></div>
                    <div class="lak-judul">Layar absen kartu</div>
                    <p class="lak-teks">Sentuh tombol di bawah untuk mulai membaca kartu pegawai. HP ini dijaga tetap menyala.</p>
                    <button type="button" class="lak-tombol" x-on:click="mulai()" data-aksi="mulai"><x-filament::icon icon="lucide-play" style="width: 1.25rem; height: 1.25rem;" /> Mulai Membaca Kartu</button>
                </div>
            </template>

            {{-- Siap membaca --}}
            <template x-if="keadaan === 'siap' && ! pendaftaran">
                <div style="display: contents;" data-keadaan="siap">
                    <div class="lak-cincin" aria-hidden="true"><i></i><i></i><i></i><div class="lak-ikon"><x-filament::icon icon="lucide-nfc" style="width: 2rem; height: 2rem;" /></div></div>
                    <div class="lak-judul">Tempelkan kartu Anda</div>
                    <p class="lak-teks">Tempelkan kartu di bagian belakang HP ini untuk absen masuk atau pulang.</p>
                    <div class="lak-batang" role="progressbar" aria-label="Pegawai yang sudah masuk" x-bind:aria-valuenow="persen" aria-valuemin="0" aria-valuemax="100"><span x-bind:style="`width: ${persen}%`"></span></div>
                    <div class="lak-kecil" data-ringkasan><strong x-text="ringkasan.sudah"></strong> dari <strong x-text="ringkasan.dari"></strong> pegawai sudah Masuk</div>
                    <div class="lak-baris">
                        <span class="lak-chip"><x-filament::icon icon="lucide-sun" style="width: 1rem; height: 1rem;" /> <span x-text="layarDijaga ? 'Layar dijaga menyala' : 'Layar belum dijaga'"></span></span>
                        <button type="button" class="lak-chip" x-on:click="layarPenuh()" data-aksi="layar-penuh"><x-filament::icon icon="lucide-maximize" style="width: 1rem; height: 1rem;" /> <span x-text="layarPenuhAktif ? 'Keluar layar penuh' : (galatLayarPenuh || 'Layar penuh: ketuk')"></span></button>
                        <button type="button" class="lak-chip" x-on:click="ubahSuara()" x-bind:aria-pressed="suaraAktif"><x-filament::icon icon="lucide-volume-2" style="width: 1rem; height: 1rem;" /> <span x-text="suaraAktif ? 'Suara menyala' : 'Suara mati'"></span></button>
                    </div>
                </div>
            </template>

            {{-- Mode pendaftaran kartu: kartu pertama didaftarkan, bukan absen --}}
            <template x-if="keadaan === 'siap' && pendaftaran">
                <div style="display: contents;" class="lak-tema-jingga" data-keadaan="daftar">
                    <div class="lak-cincin" aria-hidden="true"><i style="border-color: var(--jingga);"></i><i style="border-color: var(--jingga);"></i><i style="border-color: var(--jingga);"></i><div class="lak-ikon" style="background: var(--jingga-lembut); color: var(--jingga-teks);"><x-filament::icon icon="lucide-nfc" style="width: 2rem; height: 2rem;" /></div></div>
                    <span class="lak-lencana" style="background: var(--jingga-lembut); color: var(--jingga-teks);">Mode pendaftaran kartu</span>
                    <div class="lak-judul">Tempelkan kartu <span x-text="pendaftaran.nama"></span></div>
                    <p class="lak-teks">Kartu pertama yang ditempel didaftarkan, bukan untuk absen. Sisa waktu <strong x-text="pendaftaran.sisa"></strong> detik. Absen pegawai lain dijeda.</p>
                </div>
            </template>

            {{-- Profil hasil tap --}}
            <template x-if="keadaan === 'profil' && hasil">
                <div style="display: contents;" data-keadaan="profil" x-bind:data-hasil="hasil.hasil"
                     x-bind:class="{ 'lak-tema-hijau': hasil.hasil === 'masuk' || hasil.hasil === 'terdaftar', 'lak-tema-biru': hasil.hasil === 'pulang', 'lak-tema-merah': hasil.hasil === 'ditolak' }">
                    <span class="lak-lencana lak-aksen" data-lencana-status
                          x-text="hasil.judul ?? { masuk: 'Masuk berhasil', pulang: 'Pulang berhasil', terdaftar: 'Kartu terdaftar', ditolak: 'Absen ditolak' }[hasil.hasil]"></span>
                    <template x-if="hasil.nama">
                        <div class="lak-foto">
                            <svg viewBox="0 0 140 140" aria-hidden="true"><circle cx="70" cy="70" r="62" fill="none" stroke="var(--lembut)" stroke-width="6" /><circle cx="70" cy="70" r="62" fill="none" stroke="var(--aksen)" stroke-width="6" stroke-linecap="round" stroke-dasharray="390" x-bind:stroke-dashoffset="390 - cincin" style="transition: stroke-dashoffset 1s linear;" /></svg>
                            <template x-if="fotoUrl"><img x-bind:src="fotoUrl" alt="" /></template>
                            <template x-if="! fotoUrl"><div class="lak-inisial lak-aksen" x-text="hasil.nama.split(' ').slice(0, 2).map((k) => k[0]).join('').toUpperCase()"></div></template>
                        </div>
                    </template>
                    <template x-if="hasil.nama"><div><div class="lak-nama" x-text="hasil.nama"></div><div class="lak-kecil" x-text="hasil.jabatan" x-show="hasil.jabatan"></div></div></template>
                    <template x-if="hasil.jam"><div class="lak-jamlebar" x-text="hasil.jam"></div></template>
                    <div class="lak-baris">
                        <template x-for="butir in hasil.lencana" x-bind:key="butir"><span class="lak-lencana lak-aksen" x-text="butir"></span></template>
                    </div>
                    <p class="lak-teks" data-pesan x-text="hasil.pesan"></p>
                    <p class="lak-kecil" x-show="hasil.keterangan" x-text="hasil.keterangan"></p>
                    <p class="lak-kecil" x-show="hasil.akhiranKartu" x-text="'Kartu …' + hasil.akhiranKartu"></p>
                    <div class="lak-batang" style="background: var(--lembut);"><span style="background: var(--aksen);" x-bind:style="`width: ${lamaProfil > 0 ? (sisaProfil / lamaProfil) * 100 : 0}%; background: var(--aksen); transition: width 1s linear;`"></span></div>
                    <div class="lak-kecil">Kembali ke layar siap dalam <span x-text="sisaProfil"></span> detik</div>
                </div>
            </template>

            {{-- Tidak didukung --}}
            <template x-if="keadaan === 'tidak-didukung'">
                <div style="display: contents;" class="lak-tema-jingga" data-keadaan="tidak-didukung">
                    <div class="lak-ikon" style="background: var(--jingga-lembut); color: var(--jingga-teks);"><x-filament::icon icon="lucide-nfc" style="width: 2rem; height: 2rem;" /></div>
                    <div class="lak-judul">Peramban belum mendukung NFC</div>
                    <p class="lak-teks">Buka layar ini dengan Chrome di HP Android lewat alamat HTTPS, dan pastikan NFC menyala di pengaturan HP.</p>
                </div>
            </template>

            {{-- Galat --}}
            <template x-if="keadaan === 'galat'">
                <div style="display: contents;" data-keadaan="galat">
                    <div class="lak-ikon" style="background: var(--merah-lembut); color: var(--merah-teks);"><x-filament::icon icon="lucide-circle-alert" style="width: 2rem; height: 2rem;" /></div>
                    <div class="lak-judul">Pembaca belum menyala</div>
                    <p class="lak-teks" x-text="galat"></p>
                    <button type="button" class="lak-tombol" x-on:click="mulai()">Coba Lagi</button>
                </div>
            </template>
        </main>

        {{-- Keluar: bilah atas panel disembunyikan di layar ini, jadi tombolnya di sini. Dua langkah agar tidak terpencet tak sengaja. --}}
        <form method="POST" action="{{ route('logout') }}" x-data="{ yakin: false }" class="lak-baris" style="align-items: center; min-height: 2.25rem;" data-keluar>
            @csrf
            <button type="button" class="lak-chip" x-show="! yakin" x-on:click="yakin = true" data-aksi="keluar"><x-filament::icon icon="lucide-log-out" style="width: 1rem; height: 1rem;" /> Keluar</button>
            <template x-if="yakin">
                <div style="display: contents;">
                    <span class="lak-kecil">Keluar dari akun HP absensi ini?</span>
                    <button type="submit" class="lak-chip" style="background: var(--merah-lembut); color: var(--merah-teks); border-color: var(--merah-lembut);" data-aksi="keluar-ya">Ya, keluar</button>
                    <button type="button" class="lak-chip" x-on:click="yakin = false">Batal</button>
                </div>
            </template>
        </form>
    </div>
</x-filament-panels::page>
