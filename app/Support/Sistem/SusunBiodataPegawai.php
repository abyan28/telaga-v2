<?php

namespace App\Support\Sistem;

use App\Enums\Sistem\JenisBerkas;
use App\Models\Sistem\Pegawai;
use App\Support\Pengaturan;
use App\Support\Rapor\GambarKecil;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Menyusun isi lembar Biodata satu pegawai (Task 14.21): identitas, kepegawaian, alamat dan kontak, serta foto. Isian
 * yang kosong berupa teks kosong agar tercetak sebagai garis titik-titik, seperti lembar buku induk murid.
 */
class SusunBiodataPegawai
{
    /** Sisi terpanjang foto di lembar, dalam piksel. */
    public const SISI_FOTO = 400;

    public function __construct(private readonly Pengaturan $pengaturan) {}

    /**
     * Isi lembar, untuk tampilan `cetak.biodata-pegawai`.
     *
     * @return array<string, mixed>
     */
    public function isi(Pegawai $pegawai): array
    {
        $pegawai->loadMissing('akun');

        return [
            'sekolah' => $this->pengaturan->namaSekolah(),
            'foto' => $this->foto($pegawai),
            'nama' => $pegawai->nama,
            'gelar' => (string) $pegawai->gelar,
            'jenis_kelamin' => (string) $pegawai->jenis_kelamin?->value,
            'nik' => (string) $pegawai->nik,
            'nuptk' => (string) $pegawai->nuptk,
            'tempat_lahir' => (string) $pegawai->tempat_lahir,
            'tanggal_lahir' => $this->tanggal($pegawai->tanggal_lahir),
            'jabatan' => (string) $pegawai->jabatan,
            'fungsi' => $pegawai->fungsiBerlaku()->label(),
            'status_kepegawaian' => (string) $pegawai->status_kepegawaian?->label(),
            'mulai_mengajar' => $this->tanggal($pegawai->mulai_mengajar),
            'sertifikasi_pendidik' => $pegawai->sertifikasi_pendidik === null ? '' : ($pegawai->sertifikasi_pendidik ? 'Sudah' : 'Belum'),
            'pendidikan_terakhir' => (string) $pegawai->pendidikan_terakhir?->label(),
            'jurusan' => (string) $pegawai->jurusan,
            'alamat' => (string) $pegawai->alamat,
            'no_hp' => (string) $pegawai->nomorHp(),
            'email' => (string) $pegawai->akun?->email,
        ];
    }

    /**
     * Foto pegawai yang sudah dikecilkan, atau null bila belum ada.
     */
    private function foto(Pegawai $pegawai): ?string
    {
        $disk = Storage::disk(JenisBerkas::FotoPegawai->disk());

        return filled($pegawai->foto) && $disk->exists((string) $pegawai->foto)
            ? GambarKecil::uri((string) $disk->get((string) $pegawai->foto), self::SISI_FOTO)
            : null;
    }

    /**
     * Tanggal seperti "16 Desember 2019", atau teks kosong.
     */
    private function tanggal(?DateTimeInterface $tanggal): string
    {
        return $tanggal === null ? '' : Carbon::instance($tanggal)->locale('id')->translatedFormat('j F Y');
    }
}
