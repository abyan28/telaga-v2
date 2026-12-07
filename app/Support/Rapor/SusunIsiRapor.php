<?php

namespace App\Support\Rapor;

use App\Enums\Rapor\JenisDaftarRapor;
use App\Enums\Rapor\JenisRapor;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Rapor\BagianCapaian;
use App\Models\Rapor\BagianHafalan;
use App\Models\Rapor\DaftarRapor;
use App\Models\Rapor\FotoKegiatan;
use App\Models\Rapor\KokurikulerKelas;
use App\Models\Rapor\Pengukuran;
use App\Models\Rapor\Rapor;
use App\Models\Sistem\Akun;
use App\Support\Absensi\RekapAbsensi;
use App\Support\Pengaturan;
use Illuminate\Support\Facades\Storage;

/**
 * Menyusun isi satu rapor dari data tersimpan, dalam bentuk `$isi` spec 7.1. Bentuk ini disimpan sebagai salinan
 * `rapor.isi_terbit` saat terbit (alur 9, Persetujuan dan penerbitan; spec 7.4), dan dipakai tampilan `cetak/rapor`.
 * Logo dan gambar latar tidak disalin karena termasuk tampilan; keduanya dipasang `siapCetak()` saat PDF dibuat.
 * Rapor hafalan punya bentuk isi sendiri (spec 7.8), ditandai `jenis` = `hafalan`.
 */
class SusunIsiRapor
{
    public function __construct(private Pengaturan $pengaturan, private RekapAbsensi $rekap) {}

    /**
     * Isi rapor saat ini. Foto lampiran disimpan sebagai lokasi berkas beserta ukuran pikselnya.
     *
     * @return array<string, mixed>
     */
    public function dari(Rapor $rapor): array
    {
        if ($rapor->jenis === JenisRapor::Hafalan) {
            return $this->hafalan($rapor);
        }

        $rapor->loadMissing(['murid', 'semester.tahunAjaran', 'kelas.tingkat', 'capaian', 'pancaCinta', 'lampiran']);
        $semester = $rapor->semester;
        $tahunId = $semester->tahun_ajaran_id;
        $akhirHitung = AturanRapor::akhirHitung($semester);
        $kota = $this->teks(KunciPengaturan::Kota);
        $kehadiran = $this->rekap->perMuridSemester($rapor->murid, $semester, $akhirHitung);
        $pengukuran = Pengukuran::untukRapor($rapor->murid, $semester);
        $penandaTangan = $this->pengaturan->ambil(KunciPengaturan::AkunPenandaTanganId);

        return [
            'sekolah' => ['nama' => $this->pengaturan->namaSekolah(), 'kota' => $kota, 'logo' => null],
            'tahun_pelajaran' => $semester->tahunAjaran->nama,
            'semester' => $semester->jenis->label(),
            'murid' => [
                'nama' => $rapor->murid->nama_lengkap,
                'sapaan' => filled($rapor->murid->nama_panggilan) ? (string) $rapor->murid->nama_panggilan : (string) strtok($rapor->murid->nama_lengkap, ' '),
            ],
            'kelompok' => $rapor->kelas->tingkat->kode,
            'fase' => mb_strtoupper($this->teks(KunciPengaturan::FaseRapor)),
            'bagian' => $this->bagian($rapor, $tahunId),
            'kokurikuler' => [
                'uraian' => (string) KokurikulerKelas::query()->where('kelas_id', $rapor->kelas_id)->where('semester_id', $rapor->semester_id)->value('uraian'),
                'capaian' => (string) $rapor->capaian_kokurikuler,
            ],
            'panca_cinta' => $this->pancaCinta($rapor, $tahunId),
            'refleksi_guru' => (string) $rapor->refleksi_guru,
            'kehadiran' => ['sakit' => $kehadiran['sakit'], 'izin' => $kehadiran['izin'], 'tanpa_keterangan' => $kehadiran['alpa']],
            'pengukuran' => $pengukuran?->teksRapor() ?? ['tb' => '', 'bb' => '', 'lk' => ''],
            'pengesahan' => [
                'tempat' => $kota,
                'tanggal' => $semester->tanggal_pembagian_rapor?->toDateString(),
                'wali_kelas' => self::namaPenandaTangan($rapor->kelas->waliKelasPada($akhirHitung)),
                'kepala_ra' => self::namaPenandaTangan(is_numeric($penandaTangan) ? Akun::query()->find((int) $penandaTangan) : null),
            ],
            'lampiran' => $this->lampiran($rapor, $tahunId),
        ];
    }

    /**
     * Isi yang siap dicetak `RaporPdf::buat()`: foto lampiran menjadi data URI (atau kosong jika berkasnya hilang) dan
     * logo sekolah saat ini dipasang.
     *
     * @param  array<string, mixed>  $isi
     * @return array<string, mixed>
     */
    public function siapCetak(array $isi, ?int $sisiFoto = null): array
    {
        $isi['sekolah']['logo'] = self::logo($this->pengaturan);

        if (($isi['jenis'] ?? null) === JenisRapor::Hafalan->value) {
            $isi['sekolah']['logo_qiroati'] = app(LatarRapor::class)->logoQiroati();

            return $isi;
        }

        $isi['lampiran'] = array_map(function (array $lampiran) use ($sisiFoto): array {
            $foto = $lampiran['foto'] ?? null;
            $disk = Storage::disk('local');

            $lampiran['foto'] = is_array($foto) && is_string($foto['berkas'] ?? null) && $disk->exists($foto['berkas'])
                ? ['uri' => ($sisiFoto === null ? null : GambarKecil::uri((string) $disk->get($foto['berkas']), $sisiFoto))
                    ?? 'data:'.($disk->mimeType($foto['berkas']) ?: 'image/jpeg').';base64,'.base64_encode((string) $disk->get($foto['berkas'])), 'lebar' => (int) $foto['lebar'], 'tinggi' => (int) $foto['tinggi']]
                : null;

            return $lampiran;
        }, (array) ($isi['lampiran'] ?? []));

        return $isi;
    }

    /**
     * Isi rapor hafalan saat ini: identitas, butir aktif kelompoknya beserta tingkat, Qiraati, catatan, dan penanda
     * tangan.
     *
     * @return array<string, mixed>
     */
    private function hafalan(Rapor $rapor): array
    {
        $rapor->loadMissing(['murid', 'semester.tahunAjaran', 'kelas.tingkat', 'nilaiHafalan']);
        $semester = $rapor->semester;
        $kota = $this->teks(KunciPengaturan::Kota);
        $nilai = $rapor->nilaiHafalan->keyBy('butir_hafalan_id');
        $penandaTangan = $this->pengaturan->ambil(KunciPengaturan::AkunPenandaTanganId);

        $bagian = BagianHafalan::query()->where('tahun_ajaran_id', $semester->tahun_ajaran_id)->where('tingkat_id', $rapor->kelas->tingkat_id)
            ->with(['butir' => fn ($b) => $b->where('aktif', true)])->orderBy('urutan')->get();

        return [
            'jenis' => JenisRapor::Hafalan->value,
            'sekolah' => ['nama' => $this->pengaturan->namaSekolah(), 'kota' => $kota, 'logo' => null],
            'tahun_pelajaran' => $semester->tahunAjaran->nama,
            'semester' => $semester->jenis->label(),
            'murid' => ['nama' => $rapor->murid->nama_lengkap, 'nis' => (string) $rapor->murid->nis, 'nisn' => (string) $rapor->murid->nisn],
            'kelompok' => $rapor->kelas->tingkat->kode,
            'kelas' => $rapor->kelas->nama,
            'bagian' => $bagian->map(fn (BagianHafalan $satu): array => [
                'kode' => $satu->kode,
                'nama' => $satu->nama,
                'butir' => $satu->butir->map(fn ($butir): array => ['teks' => $butir->teks, 'tingkat' => $nilai->get($butir->id)?->tingkat->value ?? ''])->values()->all(),
            ])->values()->all(),
            'qiraati' => (string) $rapor->qiraati,
            'catatan' => (string) $rapor->catatan_hafalan,
            'pengesahan' => [
                'tempat' => $kota,
                'tanggal' => $semester->tanggal_pembagian_rapor?->toDateString(),
                'guru_qiraati' => self::namaPenandaTangan($rapor->kelas->guruQiraatiPada(AturanRapor::akhirHitung($semester))),
                'kepala_ra' => self::namaPenandaTangan(is_numeric($penandaTangan) ? Akun::query()->find((int) $penandaTangan) : null),
            ],
        ];
    }

    /**
     * Logo sekolah dari pengaturan, atau logo bawaan, sebagai data URI.
     */
    public static function logo(Pengaturan $pengaturan): ?string
    {
        $lokasi = $pengaturan->ambil(KunciPengaturan::Logo);
        $berkas = is_string($lokasi) && $lokasi !== '' && Storage::disk('public')->exists($lokasi)
            ? Storage::disk('public')->path($lokasi)
            : public_path('images/logo-ra.png');

        return is_file($berkas)
            ? 'data:'.(mime_content_type($berkas) ?: 'image/png').';base64,'.base64_encode((string) file_get_contents($berkas))
            : null;
    }

    /**
     * Nama penanda tangan beserta gelar dari profil pegawai (tanpa NIP, alur 9 Cetak), atau teks kosong.
     */
    public static function namaPenandaTangan(?Akun $akun): string
    {
        if ($akun === null) {
            return '';
        }

        $profil = $akun->profilPegawai()->first();

        return $profil !== null ? $profil->namaDenganGelar() : $akun->nama;
    }

    /**
     * Bagian capaian beserta butir aktif dan tingkat lengkapnya.
     *
     * @return list<array<string, mixed>>
     */
    private function bagian(Rapor $rapor, int $tahunId): array
    {
        $tingkat = $rapor->capaian->keyBy('butir_capaian_id');

        return BagianCapaian::query()->where('tahun_ajaran_id', $tahunId)->orderBy('urutan')->get()
            ->map(fn (BagianCapaian $bagian): array => [
                'kode' => $bagian->kode,
                'judul' => mb_strtoupper($bagian->nama),
                'judul_tabel' => 'CAPAIAN PEMBELAJARAN '.mb_strtoupper($bagian->nama),
                'kalimat_umum' => $bagian->kalimat_capaian_umum,
                'butir' => $bagian->butir()->where('aktif', true)->get()
                    ->map(fn ($butir): array => ['teks' => $butir->teks, 'tingkat' => $tingkat->get($butir->id)?->tingkat->label() ?? ''])
                    ->values()->all(),
            ])->values()->all();
    }

    /**
     * Predikat dan deskripsi setiap aspek Panca Cinta yang aktif.
     *
     * @return list<array{aspek: string, predikat: string, deskripsi: string}>
     */
    private function pancaCinta(Rapor $rapor, int $tahunId): array
    {
        $isi = $rapor->pancaCinta->keyBy('aspek_id');
        $predikat = DaftarRapor::query()->where('tahun_ajaran_id', $tahunId)->jenis(JenisDaftarRapor::PredikatPancaCinta)->pluck('nama', 'id');

        return DaftarRapor::query()->where('tahun_ajaran_id', $tahunId)->aktif()->jenis(JenisDaftarRapor::AspekPancaCinta)->get()
            ->map(fn (DaftarRapor $aspek): array => [
                'aspek' => $aspek->nama,
                'predikat' => (string) $predikat->get($isi->get($aspek->id)->predikat_id ?? 0, ''),
                'deskripsi' => (string) $isi->get($aspek->id)?->deskripsi,
            ])->values()->all();
    }

    /**
     * Capaian dan foto setiap dimensi lampiran yang aktif.
     *
     * @return list<array{dimensi: string, foto: array{id: int, berkas: string, lebar: int, tinggi: int}|null, capaian: string}>
     */
    private function lampiran(Rapor $rapor, int $tahunId): array
    {
        $isi = $rapor->lampiran->keyBy('dimensi_id');
        $foto = FotoKegiatan::query()->whereKey($isi->pluck('foto_kegiatan_id')->filter()->all())->get()->keyBy('id');

        return DaftarRapor::query()->where('tahun_ajaran_id', $tahunId)->aktif()->jenis(JenisDaftarRapor::DimensiProfil)->get()
            ->map(function (DaftarRapor $dimensi) use ($isi, $foto): array {
                $baris = $isi->get($dimensi->id);

                return [
                    'dimensi' => $dimensi->nama,
                    'foto' => $this->foto($foto->get($baris->foto_kegiatan_id ?? 0)),
                    'capaian' => (string) $baris?->capaian,
                ];
            })->values()->all();
    }

    /**
     * Lokasi dan ukuran piksel satu foto kegiatan, atau null jika tidak ada atau berkasnya tidak terbaca.
     *
     * @return array{id: int, berkas: string, lebar: int, tinggi: int}|null
     */
    private function foto(?FotoKegiatan $foto): ?array
    {
        if ($foto === null || ! Storage::disk('local')->exists($foto->berkas)) {
            return null;
        }

        $ukuran = @getimagesize(Storage::disk('local')->path($foto->berkas));

        return $ukuran === false ? null : ['id' => $foto->id, 'berkas' => $foto->berkas, 'lebar' => $ukuran[0], 'tinggi' => $ukuran[1]];
    }

    /**
     * Pengaturan berbentuk teks, atau teks kosong.
     */
    private function teks(KunciPengaturan $kunci): string
    {
        $nilai = $this->pengaturan->ambil($kunci);

        return is_string($nilai) ? $nilai : '';
    }
}
