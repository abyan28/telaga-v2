<?php

namespace App\Support\Absensi;

use App\Enums\Absensi\AlasanTolakKartu;
use App\Models\Sistem\Pegawai;

/**
 * Hasil satu tap kartu di layar absen kartu (alur 10). Hanya berisi yang boleh tampil di layar: nama, jabatan, jam,
 * keterangan, dan kalimat suara. Data pribadi lain tidak ikut.
 */
final class HasilAbsenKartu
{
    public const MASUK = 'masuk';

    public const PULANG = 'pulang';

    public const DITOLAK = 'ditolak';

    public const TERDAFTAR = 'terdaftar';

    /**
     * @param  list<string>  $lencana  keterangan pendek, misalnya "Terlambat 14 menit"
     */
    private function __construct(
        public readonly string $hasil,
        public readonly string $pesan,
        public readonly string $suara,
        public readonly ?AlasanTolakKartu $alasan = null,
        public readonly ?int $pegawaiId = null,
        public readonly ?string $nama = null,
        public readonly ?string $jabatan = null,
        public readonly ?string $jam = null,
        public readonly array $lencana = [],
        public readonly bool $adaFoto = false,
        public readonly ?string $akhiranKartu = null,
        public readonly ?string $keteranganTambahan = null,
    ) {}

    /**
     * Masuk atau Pulang yang berhasil dicatat.
     *
     * @param  list<string>  $lencana
     */
    public static function berhasil(string $arah, Pegawai $pegawai, string $jam, array $lencana, string $suara): self
    {
        return new self($arah, $arah === self::MASUK ? 'Absen masuk tercatat.' : 'Absen pulang tercatat.', $suara, null, $pegawai->id, self::namaTampil($pegawai), $pegawai->jabatan, $jam, $lencana, filled($pegawai->foto));
    }

    /**
     * Penolakan. `$pegawai` kosong untuk kartu yang tidak dikenal, supaya tidak membocorkan nama siapa pun.
     */
    public static function ditolak(AlasanTolakKartu $alasan, string $pesan, string $suara, ?Pegawai $pegawai = null, ?string $keterangan = null): self
    {
        return new self(self::DITOLAK, $pesan, $suara, $alasan, $pegawai?->id, $pegawai === null ? null : self::namaTampil($pegawai), $pegawai?->jabatan, null, [], false, null, $keterangan);
    }

    /**
     * Kartu yang berhasil didaftarkan lewat mode pendaftaran. Tidak ada absen yang dicatat.
     */
    public static function terdaftar(Pegawai $pegawai, string $akhiran, string $suara): self
    {
        return new self(self::TERDAFTAR, 'Kartu berhasil didaftarkan.', $suara, null, $pegawai->id, self::namaTampil($pegawai), $pegawai->jabatan, null, ['Absen tidak dicatat'], false, $akhiran);
    }

    /**
     * Nama beserta gelar, misalnya "Siti Aminah, S.Pd.".
     */
    public static function namaTampil(Pegawai $pegawai): string
    {
        return trim($pegawai->nama.(filled($pegawai->gelar) ? ', '.$pegawai->gelar : ''));
    }

    /**
     * Judul lencana di layar: penolakan saat pendaftaran kartu memakai "Pendaftaran gagal", bukan "Absen ditolak".
     */
    public function judul(): string
    {
        return match (true) {
            $this->hasil === self::MASUK => 'Masuk berhasil',
            $this->hasil === self::PULANG => 'Pulang berhasil',
            $this->hasil === self::TERDAFTAR => 'Kartu terdaftar',
            $this->alasan?->saatPendaftaran() === true => 'Pendaftaran gagal',
            default => 'Absen ditolak',
        };
    }

    /**
     * Bentuk larik untuk Livewire dan JavaScript.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'hasil' => $this->hasil,
            'judul' => $this->judul(),
            'alasan' => $this->alasan?->value,
            'pesan' => $this->pesan,
            'suara' => $this->suara,
            'pegawaiId' => $this->pegawaiId,
            'nama' => $this->nama,
            'jabatan' => $this->jabatan,
            'jam' => $this->jam,
            'lencana' => $this->lencana,
            'adaFoto' => $this->adaFoto,
            'akhiranKartu' => $this->akhiranKartu,
            'keterangan' => $this->keteranganTambahan,
        ];
    }
}
