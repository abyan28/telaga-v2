<?php

namespace App\Support\Beranda;

use App\Actions\Beranda\SimpanFotoKartu;
use App\Actions\Ppdb\SyaratUsiaPpdb;
use App\Enums\Beranda\BagianSitus;
use App\Enums\Beranda\GambarPembiasaan;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Beranda\Berita;
use App\Models\Beranda\FotoGaleri;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Ppdb\PeriodePpdb;
use App\Support\Pengaturan;
use App\Support\Rupiah;
use App\Support\Sistem\FormatNomorTelepon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Isi landing page (alur 13): isian Operator dari pengaturan, berita, galeri, dan info PPDB dari data periode. Setiap bagian yang
 * belum ada isinya dijawab kosong, sehingga tidak ditampilkan.
 */
class IsiSitus
{
    private const JUMLAH_BERITA = 4;

    private const JUMLAH_FOTO = 12;

    public function __construct(private Pengaturan $pengaturan) {}

    /**
     * Semua isi landing page, dipakai halaman publik dan pratinjau.
     *
     * @return array<string, mixed>
     */
    public function halaman(): array
    {
        return [
            'kerangka' => $this->kerangka(),
            'judul' => $this->judulBagian(),
            'pembuka' => $this->pembuka(),
            'fakta' => $this->fakta(),
            'profil' => $this->profil(),
            'program' => $this->programKelas(),
            'kegiatan' => $this->kegiatan(),
            'jadwal' => $this->jadwalHarian(),
            'pembiasaan' => $this->pembiasaan(),
            'fasilitas' => $this->fasilitas(),
            'ppdb' => $this->ppdb(),
            'langkah' => $this->langkahDaftar(),
            'berita' => $this->berita(),
            'galeri' => $this->galeri(),
            'kontak' => $this->kontak(),
        ];
    }

    /**
     * Isi bilah atas dan kaki halaman. Menunya hanya memuat bagian landing page yang sedang tampil.
     *
     * @return array{menu: array<string, string>, yayasan: ?string, npsn: ?string, kota: ?string, kontak: ?array<string, mixed>, medsos: list<array{jenis: string, nama: string, url: string}>, ajakan: string}
     */
    public function kerangka(): array
    {
        return [
            'menu' => array_filter([
                'profil' => $this->profil() ? 'Profil' : null,
                'program' => $this->programKelas() ? 'Program' : null,
                'sehari' => $this->jadwalHarian() ? 'Keseharian' : null,
                'ppdb' => 'PPDB',
                'berita' => Berita::query()->terbit()->exists() ? 'Berita' : null,
                'galeri' => FotoGaleri::query()->exists() ? 'Galeri' : null,
                'kontak' => $this->kontak() ? 'Kontak' : null,
            ]),
            'yayasan' => $this->teks(KunciPengaturan::NamaYayasan),
            'npsn' => $this->teks(KunciPengaturan::Npsn),
            'kota' => $this->teks(KunciPengaturan::Kota),
            'kontak' => $this->kontak(),
            'medsos' => $this->medsos(),
            'ajakan' => $this->judulBagian()[BagianSitus::Ajakan->value]['judul'],
        ];
    }

    /**
     * Judul dan pengantar setiap bagian. Isian Operator yang kosong diganti bawaan.
     *
     * @return array<string, array{judul: string, pengantar: ?string}>
     */
    public function judulBagian(): array
    {
        $tersimpan = (array) $this->pengaturan->ambil(KunciPengaturan::SitusJudulBagian);
        $hasil = [];

        foreach (BagianSitus::cases() as $bagian) {
            $isi = (array) ($tersimpan[$bagian->value] ?? []);
            $hasil[$bagian->value] = [
                'judul' => filled($isi['judul'] ?? null) ? (string) $isi['judul'] : $bagian->judulBawaan(),
                'pengantar' => $bagian->punyaPengantar() ? (filled($isi['pengantar'] ?? null) ? (string) $isi['pengantar'] : $bagian->pengantarBawaan()) : null,
            ];
        }

        return $hasil;
    }

    /**
     * Kartu Program Kelas, paling banyak empat.
     *
     * @return list<array{usia: ?string, nama: string, keterangan: ?string, poin: list<string>}>
     */
    public function programKelas(): array
    {
        return array_map(fn (array $kelas): array => [
            'usia' => $kelas['usia'] ?? null,
            'nama' => (string) $kelas['nama'],
            'keterangan' => $kelas['keterangan'] ?? null,
            'poin' => array_values((array) ($kelas['poin'] ?? [])),
        ], $this->daftar(KunciPengaturan::SitusProgramKelas));
    }

    /**
     * Ubin Kegiatan Belajar.
     *
     * @return list<array{ikon: string, judul: string, keterangan: ?string}>
     */
    public function kegiatan(): array
    {
        return $this->daftar(KunciPengaturan::SitusKegiatan);
    }

    /**
     * Jadwal sehari, urut jam.
     *
     * @return list<array{jam: string, kegiatan: string, keterangan: ?string}>
     */
    public function jadwalHarian(): array
    {
        $jadwal = $this->daftar(KunciPengaturan::SitusJadwalHarian);
        usort($jadwal, fn (array $a, array $b): int => strcmp((string) $a['jam'], (string) $b['jam']));

        return $jadwal;
    }

    /**
     * Kartu Pembiasaan Islami.
     *
     * @return list<array{gambar: string, judul: string, keterangan: ?string, foto_url: ?string}>
     */
    public function pembiasaan(): array
    {
        // Kartu yang tersimpan dengan nilai lama (misalnya `berbagi`) tetap tampil, memakai ilustrasi penggantinya.
        return array_map(function (array $kartu): array {
            $kartu['gambar'] = GambarPembiasaan::PENGGANTI_LAMA[$kartu['gambar'] ?? ''] ?? ($kartu['gambar'] ?? '');

            return $this->denganFoto($kartu);
        }, $this->daftar(KunciPengaturan::SitusPembiasaan));
    }

    /**
     * Kartu Fasilitas.
     *
     * @return list<array{gambar: string, nama: string, keterangan: ?string, foto_url: ?string}>
     */
    public function fasilitas(): array
    {
        return array_map(fn (array $kartu): array => $this->denganFoto($kartu), $this->daftar(KunciPengaturan::SitusFasilitas));
    }

    /**
     * Menambahkan `foto_url` pada kartu: alamat foto sendiri, atau null bila kartu memakai ilustrasi bawaan. Pratinjau
     * mengisi `foto_url` lebih dulu untuk foto yang baru dipilih dan belum disimpan.
     *
     * @param  array<string, mixed>  $kartu
     * @return array<string, mixed>
     */
    private function denganFoto(array $kartu): array
    {
        $foto = $kartu['foto'] ?? null;
        $kartu['foto_url'] = $kartu['foto_url'] ?? (is_string($foto) && preg_match(SimpanFotoKartu::POLA_LOKASI, $foto) === 1 ? $this->urlBerkas($foto) : null);

        return $kartu;
    }

    /**
     * Tombol media sosial berurutan WhatsApp, Instagram, Facebook, YouTube (ui 9). Yang alamatnya kosong tidak ada.
     *
     * @return list<array{jenis: string, nama: string, url: string}>
     */
    public function medsos(): array
    {
        $tombol = [
            ['jenis' => 'whatsapp', 'nama' => 'WhatsApp', 'url' => $this->urlWhatsapp($this->teks(KunciPengaturan::KontakWhatsapp))],
            ['jenis' => 'instagram', 'nama' => 'Instagram', 'url' => $this->teks(KunciPengaturan::MedsosInstagram)],
            ['jenis' => 'facebook', 'nama' => 'Facebook', 'url' => $this->teks(KunciPengaturan::MedsosFacebook)],
            ['jenis' => 'youtube', 'nama' => 'YouTube', 'url' => $this->teks(KunciPengaturan::MedsosYoutube)],
        ];

        return array_values(array_filter($tombol, fn (array $satu): bool => $satu['url'] !== null));
    }

    /**
     * Langkah Mendaftar, mengikuti alur PPDB (alur 5). Nominal biaya pendaftaran diambil dari jenis tagihannya.
     *
     * @return list<array{judul: string, keterangan: string}>
     */
    public function langkahDaftar(): array
    {
        $biaya = $this->biayaPendaftaran();

        return [
            ['judul' => 'Isi formulir', 'keterangan' => 'Buat akun dengan email, lalu isi data anak dan unggah dokumen.'],
            ['judul' => 'Bayar pendaftaran', 'keterangan' => ($biaya === null ? 'Transfer biaya pendaftaran' : 'Transfer '.Rupiah::format($biaya)).' dan unggah buktinya.'],
            ['judul' => 'Berkas diperiksa', 'keterangan' => 'Sekolah memeriksa dokumen dan mengabari hasilnya lewat email.'],
            ['judul' => 'Diterima', 'keterangan' => 'Lunasi biaya penerimaan, lalu anak siap masuk di tahun ajaran baru.'],
        ];
    }

    /**
     * Judul, kata yang berganti, kalimat pengantar, foto pembuka, dan gambar karya anak.
     *
     * @return array{judul: string, kata: list<string>, pengantar: ?string, foto: ?string, karya: list<array{lokasi: string, url: string}>}
     */
    public function pembuka(): array
    {
        $judul = (string) $this->pengaturan->ambil(KunciPengaturan::SitusJudul);

        return [
            'judul' => $judul,
            // Judul tanpa {kata} ditampilkan apa adanya, tanpa kata yang berganti.
            'kata' => str_contains($judul, '{kata}') ? array_values((array) $this->pengaturan->ambil(KunciPengaturan::SitusKataBerganti)) : [],
            'pengantar' => $this->teks(KunciPengaturan::SitusPengantar),
            'foto' => $this->urlBerkas($this->teks(KunciPengaturan::SitusFotoPembuka)),
            'karya' => $this->karyaAnak(),
        ];
    }

    /**
     * Gambar karya anak, paling banyak empat, tanpa nama anak.
     *
     * @return list<array{lokasi: string, url: string}>
     */
    public function karyaAnak(): array
    {
        return array_values(array_map(
            fn (string $lokasi): array => ['lokasi' => $lokasi, 'url' => (string) $this->urlBerkas($lokasi)],
            (array) $this->pengaturan->ambil(KunciPengaturan::SitusKaryaAnak),
        ));
    }

    /**
     * Berita terbit terbaru untuk landing page: satu utama dan tiga berikutnya.
     *
     * @return Collection<int, Berita>
     */
    public function berita(): Collection
    {
        return Berita::query()->terbit()->limit(self::JUMLAH_BERITA)->get();
    }

    /**
     * Foto galeri terbaru menurut waktu unggah. Foto dari satu kali unggahan tetap berurutan.
     *
     * @return list<array{url: string, keterangan: string}>
     */
    public function galeri(): array
    {
        return array_values(FotoGaleri::query()->orderByDesc('created_at')->orderBy('id')->limit(self::JUMLAH_FOTO)->get()
            ->map(fn (FotoGaleri $foto): array => ['url' => (string) $this->urlBerkas($foto->berkas), 'keterangan' => $foto->nama_kegiatan])
            ->all());
    }

    /**
     * Fakta sekolah, paling banyak tiga.
     *
     * @return list<array{nilai: string, keterangan: string}>
     */
    public function fakta(): array
    {
        return array_values((array) $this->pengaturan->ambil(KunciPengaturan::SitusFakta));
    }

    /**
     * Isi bagian Profil, atau null jika semuanya kosong.
     *
     * @return array{profil: ?string, visi: ?string, misi: list<string>, akreditasi: ?string}|null
     */
    public function profil(): ?array
    {
        $isi = [
            'profil' => $this->teks(KunciPengaturan::SitusProfil),
            'visi' => $this->teks(KunciPengaturan::SitusVisi),
            'misi' => array_values((array) $this->pengaturan->ambil(KunciPengaturan::SitusMisi)),
            'akreditasi' => $this->teks(KunciPengaturan::Akreditasi),
        ];

        return array_filter($isi) === [] ? null : $isi;
    }

    /**
     * Info PPDB. Isian periode diambil dari data PPDB. Tanpa periode Dibuka, `periode` bernilai null.
     *
     * @return array{periode: array{tahun: string, tutup: ?string, syaratUsia: string, dokumen: list<string>, biaya: ?int, penuh: bool}|null, berikutnya: ?string, tanyaJawab: list<array{pertanyaan: string, jawaban: string}>}
     */
    public function ppdb(): array
    {
        $periode = PeriodePpdb::dibuka();

        return [
            'periode' => $periode === null ? null : [
                'tahun' => $periode->tahunAjaran->nama,
                'tutup' => $periode->tanggal_tutup?->translatedFormat('j F Y'),
                'syaratUsia' => SyaratUsiaPpdb::kalimat($periode->tahunAjaran),
                'dokumen' => array_values($periode->dokumenWajib->pluck('nama')->all()),
                'biaya' => $this->biayaPendaftaran(),
                'penuh' => $periode->kuotaPenuh(),
            ],
            'berikutnya' => $this->teks(KunciPengaturan::SitusPpdbBerikutnya),
            'tanyaJawab' => array_values((array) $this->pengaturan->ambil(KunciPengaturan::SitusTanyaJawabPpdb)),
        ];
    }

    /**
     * Isi bagian Kontak beserta tautannya, atau null jika alamat dan semua kontak kosong. Titik peta punya nilai
     * bawaan, sehingga tidak membuat bagian ini tampil sendirian.
     *
     * @return array{alamat: ?string, whatsapp: ?string, urlWhatsapp: ?string, email: ?string, jam: ?string, urlPeta: string, urlBingkaiPeta: string}|null
     */
    public function kontak(): ?array
    {
        $isi = [
            'alamat' => $this->teks(KunciPengaturan::Alamat),
            'whatsapp' => $this->teks(KunciPengaturan::KontakWhatsapp),
            'email' => $this->teks(KunciPengaturan::KontakEmail),
            'jam' => $this->teks(KunciPengaturan::KontakJamLayanan),
        ];

        if (array_filter($isi) === []) {
            return null;
        }

        $nomorWa = $isi['whatsapp'];

        /** @var array{lintang: float|int, bujur: float|int} $titik */
        $titik = $this->pengaturan->ambil(KunciPengaturan::TitikPeta);
        [$lintang, $bujur] = [(float) $titik['lintang'], (float) $titik['bujur']];

        // Nomor tersimpan sebagai angka; tanda baca baru ditambahkan untuk tampilan.
        $isi['whatsapp'] = $isi['whatsapp'] === null ? null : FormatNomorTelepon::tampil($isi['whatsapp']);

        return $isi + [
            'urlWhatsapp' => $this->urlWhatsapp($nomorWa),
            'urlPeta' => "https://www.google.com/maps/search/?api=1&query={$lintang},{$bujur}",
            'urlBingkaiPeta' => "https://maps.google.com/maps?q={$lintang},{$bujur}&z=17&hl=id&output=embed",
        ];
    }

    /**
     * Daftar isian Operator yang tersimpan, dengan nomor urut ulang.
     *
     * @return list<array<string, mixed>>
     */
    private function daftar(KunciPengaturan $kunci): array
    {
        return array_values(array_filter((array) $this->pengaturan->ambil($kunci), 'is_array'));
    }

    /**
     * Tautan wa.me. Nomor lokal berawalan 0 diubah ke kode negara 62.
     */
    private function urlWhatsapp(?string $nomor): ?string
    {
        if ($nomor === null) {
            return null;
        }

        $angka = (string) preg_replace('/\D/', '', $nomor);

        return $angka === '' ? null : 'https://wa.me/'.preg_replace('/^0/', '62', $angka);
    }

    /**
     * Nominal biaya pendaftaran dari jenis tagihannya, atau null jika jenisnya belum aktif atau belum bernominal.
     */
    private function biayaPendaftaran(): ?int
    {
        $jenis = JenisTagihan::berkode(KodeJenisTagihan::BiayaPendaftaran);

        return $jenis->aktif && $jenis->nominal_bawaan !== null ? (int) $jenis->nominal_bawaan : null;
    }

    /**
     * Nilai teks sebuah pengaturan, atau null jika kosong.
     */
    private function teks(KunciPengaturan $kunci): ?string
    {
        $nilai = $this->pengaturan->ambil($kunci);

        return $nilai === null || $nilai === '' ? null : (string) $nilai;
    }

    /**
     * Alamat publik berkas di disk publik.
     */
    private function urlBerkas(?string $lokasi): ?string
    {
        return $lokasi === null ? null : Storage::disk('public')->url($lokasi);
    }
}
