<?php

namespace App\Support\Keuangan;

use App\Enums\Keuangan\JenisAkunKas;
use App\Enums\Keuangan\MetodePembayaran;
use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\Tagihan;
use App\Support\Pengaturan;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Aturan bersama pencatatan pembayaran dan pengembalian (spec 3.3, Aturan bersama): mengunci tagihan, memilih dan
 * memeriksa akun kas tujuan, memeriksa tanggal, dan memeriksa bukti yang masih Menunggu verifikasi.
 */
class AturanPembayaran
{
    public function __construct(private Pengaturan $pengaturan) {}

    /**
     * Mengunci tagihan sampai transaksi selesai, beserta jenis dan muridnya. Id yang tidak ada ditolak.
     *
     * @param  array<array-key, mixed>  $id
     * @return Collection<int, Tagihan>
     */
    public function kunciTagihan(array $id, string $kunci = 'tagihan'): Collection
    {
        $id = array_values(array_unique(array_map('intval', $id)));
        $tagihan = Tagihan::query()->with(['jenis', 'murid', 'pendaftaran'])->whereKey($id)->orderBy('id')->lockForUpdate()->get();

        if ($tagihan->count() !== count($id)) {
            throw ValidationException::withMessages([$kunci => 'Ada tagihan yang tidak ditemukan.']);
        }

        return $tagihan;
    }

    /**
     * Akun kas tujuan uang: tunai memakai akun tunai bawaan di pengaturan, transfer memakai akun bank yang dipilih.
     * Akun harus aktif.
     */
    public function akunTujuan(MetodePembayaran $metode, mixed $idAkun, string $kunci = 'akun_kas_id'): AkunKas
    {
        if ($metode === MetodePembayaran::Tunai) {
            $akun = AkunKas::query()->find($this->pengaturan->ambil(KunciPengaturan::AkunKasTunaiBawaanId));

            if ($akun === null || ! $akun->aktif) {
                throw ValidationException::withMessages([$kunci => 'Akun kas tunai bawaan belum diatur atau tidak aktif. Admin mengaturnya di Pengaturan.']);
            }

            return $akun;
        }

        $akun = AkunKas::query()->find($idAkun);

        if ($akun === null || ! $akun->aktif || $akun->jenis !== JenisAkunKas::Bank) {
            throw ValidationException::withMessages([$kunci => 'Pilih rekening bank yang aktif.']);
        }

        return $akun;
    }

    /**
     * Akun kas aktif berdasarkan id, untuk pengembalian dan tabungan.
     */
    public function akunAktif(mixed $idAkun, string $kunci = 'akun_kas_id'): AkunKas
    {
        $akun = AkunKas::query()->find($idAkun);

        if ($akun === null || ! $akun->aktif) {
            throw ValidationException::withMessages([$kunci => 'Pilih akun kas yang aktif.']);
        }

        return $akun;
    }

    /**
     * Akun kas tempat uang tabungan disimpan: yang dipilih, atau akun kas tabungan bawaan di pengaturan. Akun harus
     * aktif (spec 3.7).
     */
    public function akunTabungan(mixed $idAkun, string $kunci = 'akun_kas_id'): AkunKas
    {
        $idAkun = blank($idAkun) ? $this->pengaturan->ambil(KunciPengaturan::AkunKasTabunganBawaanId) : $idAkun;

        if (blank($idAkun)) {
            throw ValidationException::withMessages([$kunci => 'Pilih akun kas. Akun kas tabungan bawaan belum diatur di Pengaturan.']);
        }

        return $this->akunAktif($idAkun, $kunci);
    }

    /**
     * Tanggal uang berpindah tidak boleh setelah hari ini, dan tidak boleh sebelum tanggal saldo awal akun kasnya,
     * karena akun itu baru dicatat sejak tanggal tersebut.
     */
    public function periksaTanggal(CarbonInterface $tanggal, AkunKas $akun, string $kunci = 'tanggal_bayar'): void
    {
        if ($tanggal->toDateString() > today()->toDateString()) {
            throw ValidationException::withMessages([$kunci => 'Tanggal tidak boleh setelah hari ini.']);
        }

        if ($tanggal->toDateString() < $akun->tanggal_saldo_awal->toDateString()) {
            throw ValidationException::withMessages([$kunci => "Tanggal tidak boleh sebelum {$akun->tanggal_saldo_awal->format('d/m/Y')}, tanggal saldo awal {$akun->nama}."]);
        }
    }

    /**
     * Menolak tagihan yang masih punya bukti transfer Menunggu verifikasi (alur 6, Pembagian ke tagihan), kecuali bukti
     * milik pembayaran yang sedang diproses.
     *
     * @param  Collection<int, Tagihan>  $tagihan
     */
    public function periksaTanpaBuktiMenunggu(Collection $tagihan, ?int $kecualiPembayaran = null, string $kunci = 'tagihan'): void
    {
        $menunggu = DB::table('pembayaran_tagihan')
            ->join('pembayaran', 'pembayaran.id', '=', 'pembayaran_tagihan.pembayaran_id')
            ->where('pembayaran.status', StatusPembayaran::MenungguVerifikasi->value)
            ->whereIn('pembayaran_tagihan.tagihan_id', $tagihan->modelKeys())
            ->when($kecualiPembayaran !== null, fn ($q) => $q->where('pembayaran.id', '<>', $kecualiPembayaran))
            ->pluck('pembayaran_tagihan.tagihan_id')
            ->all();

        $tertahan = $tagihan->first(fn (Tagihan $t): bool => in_array($t->id, $menunggu, false));

        if ($tertahan !== null) {
            throw ValidationException::withMessages([$kunci => "Tagihan {$tertahan->label()} masih punya bukti transfer yang Menunggu verifikasi. Sahkan atau tolak bukti itu lebih dulu."]);
        }
    }

    /**
     * Tagihan belum lunas yang boleh ikut satu pembayaran bersama murid ini: milik murid itu dan saudaranya yang tertaut
     * ke akun wali yang sama. Dipakai pilihan tagihan di halaman Catat Pembayaran.
     *
     * @return Builder<Tagihan>
     */
    public static function tagihanKeluarga(int $idMurid): Builder
    {
        $wali = DB::table('wali_murid')->where('murid_id', $idMurid)->pluck('akun_id');
        $saudara = DB::table('wali_murid')->whereIn('akun_id', $wali)->pluck('murid_id')->push($idMurid)->unique()->all();

        return Tagihan::query()->whereIn('murid_id', $saudara)->belumLunas();
    }
}
