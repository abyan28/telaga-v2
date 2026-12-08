<?php

namespace App\Support\Beranda;

use App\Actions\Ppdb\SyaratUsiaPpdb;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Beranda\Berita;
use App\Models\Beranda\FotoGaleri;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Ppdb\PeriodePpdb;
use App\Support\Pengaturan;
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
     * Isi bilah atas dan kaki halaman. Menunya hanya memuat bagian landing page yang sedang tampil.
     *
     * @return array{menu: array<string, string>, yayasan: ?string, npsn: ?string}
     */
    public function kerangka(): array
    {
        return [
            'menu' => array_filter([
                'profil' => $this->profil() ? 'Profil' : null,
                'ppdb' => 'PPDB',
                'berita' => Berita::query()->terbit()->exists() ? 'Berita' : null,
                'galeri' => FotoGaleri::query()->exists() ? 'Galeri' : null,
                'kontak' => $this->kontak() ? 'Kontak' : null,
            ]),
            'yayasan' => $this->teks(KunciPengaturan::NamaYayasan),
            'npsn' => $this->teks(KunciPengaturan::Npsn),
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
     * Foto galeri terbaru menurut tanggal kegiatan.
     *
     * @return list<array{url: string, keterangan: string}>
     */
    public function galeri(): array
    {
        return array_values(FotoGaleri::query()->orderByDesc('tanggal_kegiatan')->orderByDesc('id')->limit(self::JUMLAH_FOTO)->get()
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
     * @return array{alamat: ?string, telepon: ?string, urlTelepon: ?string, whatsapp: ?string, urlWhatsapp: ?string, email: ?string, jam: ?string, urlPeta: string, urlBingkaiPeta: string}|null
     */
    public function kontak(): ?array
    {
        $isi = [
            'alamat' => $this->teks(KunciPengaturan::Alamat),
            'telepon' => $this->teks(KunciPengaturan::KontakTelepon),
            'whatsapp' => $this->teks(KunciPengaturan::KontakWhatsapp),
            'email' => $this->teks(KunciPengaturan::KontakEmail),
            'jam' => $this->teks(KunciPengaturan::KontakJamLayanan),
        ];

        if (array_filter($isi) === []) {
            return null;
        }

        /** @var array{lintang: float|int, bujur: float|int} $titik */
        $titik = $this->pengaturan->ambil(KunciPengaturan::TitikPeta);
        [$lintang, $bujur] = [(float) $titik['lintang'], (float) $titik['bujur']];

        return $isi + [
            'urlTelepon' => $isi['telepon'] === null ? null : 'tel:'.preg_replace('/[^0-9+]/', '', $isi['telepon']),
            'urlWhatsapp' => $this->urlWhatsapp($isi['whatsapp']),
            'urlPeta' => "https://www.google.com/maps/search/?api=1&query={$lintang},{$bujur}",
            'urlBingkaiPeta' => 'https://www.openstreetmap.org/export/embed.html?bbox='
                .implode('%2C', [$bujur - 0.004, $lintang - 0.0025, $bujur + 0.004, $lintang + 0.0025])
                ."&layer=mapnik&marker={$lintang}%2C{$bujur}",
        ];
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
