<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Keuangan\JenisMutasiTabungan;
use App\Enums\Keuangan\JenisTransaksiKas;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\MutasiTabungan;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\AturanPembayaran;
use App\Support\Keuangan\BukuKas;
use App\Support\Keuangan\BukuTabungan;
use App\Support\Pengaturan;
use App\Support\Rupiah;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Penarikan tunai tabungan oleh orang tua (alur 7, Penarikan tunai). Saldo tabungan dan saldo akun kas berkurang
 * bersama: satu mutasi `penarikan` dan satu titipan keluar.
 */
class TarikTabungan
{
    public function __construct(
        private CatatLog $catat,
        private AturanPembayaran $aturan,
        private BukuTabungan $tabungan,
        private BukuKas $kas,
        private Pengaturan $pengaturan,
    ) {}

    /**
     * Menarik dari isian: `murid_id`, `tanggal`, `akun_kas_id`, `nominal`, `penerima`, `keterangan`.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, array $data): MutasiTabungan
    {
        Gate::forUser($pelaku)->authorize('tabungan.transaksi');

        $isian = Validator::make($data, [
            'murid_id' => ['required', 'integer'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'akun_kas_id' => ['required', 'integer'],
            'nominal' => ['required', 'integer', 'min:1', 'max:999999999'],
            'penerima' => ['required', 'string', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'tanggal.before_or_equal' => 'Tanggal tidak boleh setelah hari ini.',
            'nominal.min' => 'Nominal minimal Rp1.',
        ], [
            'murid_id' => 'Murid', 'tanggal' => 'Tanggal', 'akun_kas_id' => 'Akun Kas', 'nominal' => 'Nominal', 'penerima' => 'Penerima',
            'keterangan' => 'Keterangan',
        ])->validate();

        return DB::transaction(function () use ($pelaku, $isian) {
            $murid = Murid::query()->findOrFail($isian['murid_id']);
            $akun = $this->aturan->akunAktif($isian['akun_kas_id']);
            $mutasi = $this->tarik($pelaku, $murid, $akun, Carbon::parse($isian['tanggal']), (int) $isian['nominal'], (string) $isian['penerima'], $isian['keterangan'] ?? null);

            $this->catat->handle(
                AksiLog::TabunganTarik,
                'mencatat penarikan tabungan '.Rupiah::format($mutasi->nominal)." {$murid->nama_lengkap} oleh {$mutasi->penerima} dari {$akun->nama}",
                $mutasi,
                nilaiBaru: ['murid_id' => $murid->id, 'nominal' => $mutasi->nominal, 'tanggal' => $mutasi->tanggal->toDateString(), 'penerima' => $mutasi->penerima, 'akun_kas' => $akun->nama],
                pelaku: $pelaku,
            );

            return $mutasi;
        });
    }

    /**
     * Murid Aktif yang menarik di luar bulan pembagian wajib diberi keterangan (alur 7, Penarikan tunai).
     */
    public function perluKeterangan(Murid $murid, CarbonInterface $tanggal): bool
    {
        return $murid->status === StatusMurid::Aktif && $tanggal->month !== (int) $this->pengaturan->ambil(KunciPengaturan::BulanPembagianTabungan);
    }

    /**
     * Inti penarikan tanpa pemeriksaan izin dan log, untuk dipanggil di dalam transaksi. Dipakai juga pembagian akhir
     * tahun dengan `$pembagianAkhirTahun`, yang tidak memerlukan keterangan di luar bulan pembagian.
     */
    public function tarik(Akun $pelaku, Murid $murid, AkunKas $akun, CarbonInterface $tanggal, int $nominal, string $penerima, ?string $keterangan, bool $pembagianAkhirTahun = false): MutasiTabungan
    {
        $penerima = trim($penerima);
        $keterangan = filled($keterangan) ? trim((string) $keterangan) : null;
        $pilihan = $murid->pilihanPenerimaTabungan();

        // Murid tanpa nama ayah, nama ibu, dan akun wali: penerima diketik Bendahara (alur 7, Penarikan tunai).
        if ($penerima === '') {
            throw ValidationException::withMessages(['penerima' => $pilihan === [] ? 'Ketik nama orang yang menerima uang tabungan.' : 'Pilih penerima uang tabungan.']);
        }

        if ($pilihan !== [] && ! in_array($penerima, $pilihan, true)) {
            throw ValidationException::withMessages(['penerima' => 'Pilih penerima dari nama ayah, nama ibu, atau akun wali yang tertaut.']);
        }

        if (! $pembagianAkhirTahun && $keterangan === null && $this->perluKeterangan($murid, $tanggal)) {
            throw ValidationException::withMessages(['keterangan' => "{$murid->nama_lengkap} masih Aktif dan sekarang bukan bulan pembagian tabungan. Isi alasan penarikan di keterangan."]);
        }

        $this->aturan->periksaTanggal($tanggal, $akun, 'tanggal');
        $rekening = $this->tabungan->rekening($murid);

        $mutasi = $this->tabungan->catat($rekening, [
            'tanggal' => $tanggal,
            'jenis' => JenisMutasiTabungan::Penarikan,
            'nominal' => $nominal,
            'akun_kas_id' => $akun->id,
            'penerima' => $penerima,
            'pembagian_akhir_tahun' => $pembagianAkhirTahun,
            'keterangan' => $keterangan,
        ], $pelaku, 'nominal');

        $this->kas->catat([
            'tanggal' => $tanggal,
            'akun_kas_id' => $akun->id,
            'jenis' => JenisTransaksiKas::TitipanKeluar,
            'nominal' => $nominal,
            'keterangan' => mb_substr("Penarikan tabungan {$murid->nama_lengkap} oleh {$penerima}", 0, 255),
            'mutasi_tabungan_id' => $mutasi->id,
        ], $pelaku, 'nominal');

        return $mutasi;
    }
}
