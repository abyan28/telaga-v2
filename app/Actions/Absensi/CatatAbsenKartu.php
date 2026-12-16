<?php

namespace App\Actions\Absensi;

use App\Actions\Sistem\CatatLog;
use App\Actions\Sistem\DaftarkanKartuPegawai;
use App\Enums\Absensi\AlasanTolakKartu;
use App\Enums\Absensi\MetodeAbsen;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Absensi\AbsensiPegawai;
use App\Models\Absensi\PerangkatAbsen;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pegawai;
use App\Support\Absensi\HasilAbsenKartu;
use App\Support\Absensi\KalenderSekolah;
use App\Support\Absensi\KalimatSuara;
use App\Support\Absensi\NomorKartu;
use App\Support\Absensi\PendaftaranKartu;
use App\Support\Pengaturan;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Satu tap kartu NFC di HP absensi (alur 10, arsi 7). Masuk atau Pulang ditentukan dari data absensi hari itu di
 * server, bukan dari sesi HP. Semua penolakan tidak mengubah data. Bila perangkat sedang dalam mode pendaftaran,
 * kartu pertama didaftarkan atas nama pegawai yang diminta dan tidak ada absen yang dicatat.
 */
class CatatAbsenKartu
{
    /** Tap paling banyak per perangkat per menit. */
    public const BATAS_TAP_PER_MENIT = 30;

    /** Kartu tidak dikenal paling banyak per perangkat per menit, agar nomor kartu tidak dapat ditebak. */
    public const BATAS_ASING_PER_MENIT = 8;

    public function __construct(
        private CatatLog $catat,
        private KalenderSekolah $kalender,
        private PendaftaranKartu $pendaftaran,
        private DaftarkanKartuPegawai $daftarkan,
        private Pengaturan $pengaturan,
    ) {}

    /**
     * Memproses satu tap. Penolakan dikembalikan sebagai hasil `ditolak`. Akun yang bukan perangkat aktif ditolak
     * dengan pengecualian izin, bukan sebagai penolakan layar.
     *
     * @throws AuthorizationException jika pemanggil bukan akun perangkat absensi yang aktif
     */
    public function handle(Akun $akunPerangkat, string $nomorSeri): HasilAbsenKartu
    {
        $perangkat = PerangkatAbsen::untukAkun($akunPerangkat);

        if ($perangkat === null) {
            throw new AuthorizationException('Akun ini bukan perangkat absensi yang aktif.');
        }

        $kunciTap = "absen-kartu:{$perangkat->id}";
        $kunciAsing = "absen-kartu-asing:{$perangkat->id}";

        foreach ([[$kunciTap, self::BATAS_TAP_PER_MENIT], [$kunciAsing, self::BATAS_ASING_PER_MENIT]] as [$kunci, $batas]) {
            if (RateLimiter::tooManyAttempts($kunci, $batas)) {
                $detik = max(RateLimiter::availableIn($kunci), 1);

                return HasilAbsenKartu::ditolak(AlasanTolakKartu::TerlaluBanyakTap, "Terlalu banyak tap. Tunggu {$detik} detik.", 'Maaf, terlalu banyak tap. Tunggu sebentar.');
            }
        }

        RateLimiter::hit($kunciTap, 60);
        $nomor = NomorKartu::normalkan($nomorSeri);
        $permintaan = $this->pendaftaran->aktifUntuk($perangkat);

        if ($permintaan !== null) {
            return $this->daftarkanKartu($perangkat, $permintaan, $nomor);
        }

        $pegawai = NomorKartu::sah($nomor) ? Pegawai::query()->with('akun.peran')->where('kartu_nfc', $nomor)->first() : null;

        if ($pegawai === null) {
            RateLimiter::hit($kunciAsing, 60);

            return HasilAbsenKartu::ditolak(AlasanTolakKartu::KartuTidakDikenal, 'Kartu tidak dikenal.', 'Maaf, kartu tidak dikenal.', null, 'Hubungi Operator untuk mendaftarkan kartu ini.');
        }

        $akun = $pegawai->akun;

        if ($akun === null || $akun->status !== Akun::STATUS_AKTIF || ! $akun->wajib_absen || ! $akun->punyaPeranStaf()) {
            return HasilAbsenKartu::ditolak(AlasanTolakKartu::TidakWajibAbsen, 'Pegawai ini tidak wajib absen, atau akunnya tidak aktif.', KalimatSuara::tolak('Anda tidak wajib absen.', $pegawai), $pegawai);
        }

        $sekarang = now();

        if (! $this->kalender->hariKerja($sekarang)) {
            return HasilAbsenKartu::ditolak(AlasanTolakKartu::BukanHariKerja, 'Hari ini bukan hari kerja.', 'Maaf, hari ini bukan hari kerja.', $pegawai);
        }

        return DB::transaction(fn (): HasilAbsenKartu => $this->catatHariIni($akunPerangkat, $perangkat, $pegawai, $akun, $sekarang));
    }

    /**
     * Menentukan Masuk atau Pulang dari baris hari ini dan mencatatnya. Baris akun dikunci agar dua tap bersamaan
     * tidak membuat dua catatan.
     */
    private function catatHariIni(Akun $akunPerangkat, PerangkatAbsen $perangkat, Pegawai $pegawai, Akun $akun, CarbonInterface $sekarang): HasilAbsenKartu
    {
        Akun::query()->whereKey($akun->id)->lockForUpdate()->first();

        $catatan = AbsensiPegawai::query()->with('jenisKetidakhadiran')->where('akun_id', $akun->id)->whereDate('tanggal', $sekarang)->first();
        $jam = $sekarang->format('H:i').':00';

        if ($catatan !== null && $catatan->jam_masuk === null) {
            $jenis = mb_strtolower((string) ($catatan->jenisKetidakhadiran->nama ?? 'tidak hadir'));

            return HasilAbsenKartu::ditolak(AlasanTolakKartu::TidakHadirKeterangan, "Hari ini Anda tercatat {$jenis}.", KalimatSuara::tolak("hari ini Anda tercatat {$jenis}.", $pegawai), $pegawai, 'Hubungi Operator jika itu keliru.');
        }

        $titik = ['id' => $perangkat->titik_absen_id, 'nama' => $perangkat->titik->nama];

        if ($catatan === null) {
            $resmi = $this->kalender->jamKerja($sekarang);
            $catatan = AbsensiPegawai::query()->create([
                'akun_id' => $akun->id,
                'tanggal' => $sekarang->toDateString(),
                'jam_masuk' => $jam,
                'titik_masuk_id' => $titik['id'],
                'metode_masuk' => MetodeAbsen::Kartu->value,
                'jam_masuk_resmi' => $resmi['masuk'].':00',
                'jam_pulang_resmi' => $resmi['pulang'].':00',
            ]);

            $terlambat = max(0, self::menit($jam) - self::menit((string) $catatan->jam_masuk_resmi));
            $lencana = [$terlambat > 0 ? "Terlambat {$terlambat} menit" : 'Tepat waktu'];

            return $this->selesai($akunPerangkat, $perangkat, $pegawai, $catatan, HasilAbsenKartu::MASUK, $jam, $lencana, KalimatSuara::masuk($pegawai, $sekarang, $terlambat));
        }

        if ($catatan->jam_pulang !== null) {
            $pukul = AbsensiPegawai::jam($catatan->jam_pulang);

            return HasilAbsenKartu::ditolak(AlasanTolakKartu::SudahPulang, "Sudah absen Pulang pukul {$pukul}.", KalimatSuara::tolak('Anda sudah absen pulang.', $pegawai), $pegawai);
        }

        $jeda = (int) $this->pengaturan->ambil(KunciPengaturan::JedaTapKartu);
        $masuk = Carbon::parse($catatan->tanggal->toDateString().' '.$catatan->jam_masuk);

        if ($sekarang->getTimestamp() - $masuk->getTimestamp() < $jeda * 60) {
            $pukul = AbsensiPegawai::jam($catatan->jam_masuk);
            $boleh = str_replace(':', '.', $masuk->copy()->addMinutes($jeda)->format('H:i'));

            return HasilAbsenKartu::ditolak(AlasanTolakKartu::SudahMasuk, "Sudah absen Masuk pukul {$pukul}.", KalimatSuara::tolak('Anda sudah absen masuk.', $pegawai), $pegawai, "Pulang dapat dicatat mulai {$boleh}");
        }

        $catatan->update(['jam_pulang' => $jam, 'titik_pulang_id' => $titik['id'], 'metode_pulang' => MetodeAbsen::Kartu->value]);

        $lencana = [];

        if ($catatan->jam_pulang_resmi !== null && self::menit($jam) < self::menit($catatan->jam_pulang_resmi)) {
            $lencana[] = 'Pulang cepat '.(self::menit($catatan->jam_pulang_resmi) - self::menit($jam)).' menit';
        }

        $lencana[] = 'Lama bekerja '.self::lama(self::menit($jam) - self::menit((string) $catatan->jam_masuk));

        return $this->selesai($akunPerangkat, $perangkat, $pegawai, $catatan, HasilAbsenKartu::PULANG, $jam, $lencana, KalimatSuara::pulang($pegawai));
    }

    /**
     * Mencatat log dan menyusun hasil berhasil.
     *
     * @param  list<string>  $lencana
     */
    private function selesai(Akun $akunPerangkat, PerangkatAbsen $perangkat, Pegawai $pegawai, AbsensiPegawai $catatan, string $arah, string $jam, array $lencana, string $suara): HasilAbsenKartu
    {
        $pukul = AbsensiPegawai::jam($jam);

        $this->catat->handle(
            $arah === HasilAbsenKartu::MASUK ? AksiLog::AbsenPegawaiMasuk : AksiLog::AbsenPegawaiPulang,
            "absen {$arah} {$pegawai->nama} pukul {$pukul} lewat kartu di {$perangkat->nama}",
            $catatan,
            nilaiBaru: ['jam' => $jam, 'titik' => $perangkat->titik->nama, 'metode' => MetodeAbsen::Kartu->value],
            pelaku: $akunPerangkat,
        );

        return HasilAbsenKartu::berhasil($arah, $pegawai, $pukul, $lencana, $suara);
    }

    /**
     * Kartu pertama yang ditempel selama mode pendaftaran didaftarkan atas nama pegawai yang diminta, lalu permintaan
     * selesai. Gagal (nomor ganda, izin pemohon dicabut, kartu tidak terbaca) juga menyelesaikan permintaan.
     *
     * @param  array{token: string, pegawai_id: int, pemohon_id: int, sampai: int}  $permintaan
     */
    private function daftarkanKartu(PerangkatAbsen $perangkat, array $permintaan, string $nomor): HasilAbsenKartu
    {
        $pegawai = Pegawai::query()->find($permintaan['pegawai_id']);
        $pemohon = Akun::query()->with('peran')->find($permintaan['pemohon_id']);

        $gagal = function (AlasanTolakKartu $alasan, string $pesanLaptop, string $pesanLayar) use ($perangkat, $permintaan, $pegawai): HasilAbsenKartu {
            $this->pendaftaran->simpanHasil($permintaan['token'], ['status' => 'gagal', 'pesan' => $pesanLaptop]);
            $this->pendaftaran->hapus($perangkat);

            return HasilAbsenKartu::ditolak($alasan, $pesanLayar, 'Maaf, pendaftaran kartu gagal.', $pegawai);
        };

        if ($pegawai === null || $pemohon === null) {
            return $gagal(AlasanTolakKartu::PendaftaranGagal, 'Pegawai atau pemohon tidak ditemukan lagi.', 'Pendaftaran kartu gagal.');
        }

        if (! NomorKartu::sah($nomor)) {
            return $gagal(AlasanTolakKartu::PendaftaranGagal, 'Kartu tidak terbaca dengan baik. Mulai lagi lalu tempelkan kartunya sekali lagi.', 'Kartu tidak terbaca dengan baik.');
        }

        if (Pegawai::query()->where('kartu_nfc', $nomor)->where('id', '!=', $pegawai->id)->exists()) {
            $pemilik = (string) Pegawai::query()->where('kartu_nfc', $nomor)->value('nama');

            return $gagal(AlasanTolakKartu::NomorGanda, "Kartu ini sudah terdaftar atas nama {$pemilik}. Hapus kartu itu lebih dulu atau pakai kartu lain.", 'Kartu ini sudah terdaftar atas nama pegawai lain.');
        }

        try {
            $this->daftarkan->handle($pemohon, $pegawai, $nomor);
        } catch (ValidationException $e) {
            return $gagal(AlasanTolakKartu::PendaftaranGagal, (string) collect($e->errors())->flatten()->first(), 'Pendaftaran kartu gagal.');
        } catch (AuthorizationException) {
            return $gagal(AlasanTolakKartu::PendaftaranGagal, 'Izin pemohon untuk mengelola pegawai sudah dicabut, jadi kartu tidak didaftarkan.', 'Pendaftaran kartu dibatalkan.');
        }

        $akhiran = NomorKartu::akhiran($nomor);
        $this->pendaftaran->simpanHasil($permintaan['token'], ['status' => 'berhasil', 'pesan' => "Kartu …{$akhiran} sekarang milik {$pegawai->nama}.", 'akhiran' => $akhiran]);
        $this->pendaftaran->hapus($perangkat);

        return HasilAbsenKartu::terdaftar($pegawai, $akhiran, KalimatSuara::kartuTerdaftar($pegawai));
    }

    /**
     * Menit sejak tengah malam dari jam "HH:MM" atau "HH:MM:SS".
     */
    private static function menit(string $jam): int
    {
        [$j, $m] = array_map('intval', explode(':', $jam));

        return $j * 60 + $m;
    }

    /**
     * Lama dalam menit sebagai teks, misalnya "5 jam 2 menit", "3 jam", atau "40 menit".
     */
    private static function lama(int $menit): string
    {
        $menit = max($menit, 0);
        $jam = intdiv($menit, 60);
        $sisa = $menit % 60;

        return match (true) {
            $jam === 0 => "{$sisa} menit",
            $sisa === 0 => "{$jam} jam",
            default => "{$jam} jam {$sisa} menit",
        };
    }
}
