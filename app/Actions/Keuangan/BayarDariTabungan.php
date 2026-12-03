<?php

namespace App\Actions\Keuangan;

use App\Enums\Keuangan\CaraPembayaran;
use App\Enums\Keuangan\JenisMutasiTabungan;
use App\Enums\Keuangan\JenisTransaksiKas;
use App\Enums\Keuangan\MetodePembayaran;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\MutasiTabungan;
use App\Models\Keuangan\Pembayaran;
use App\Models\Keuangan\Tagihan;
use App\Models\Keuangan\TransaksiKas;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\AturanPembayaran;
use App\Support\Keuangan\BukuKas;
use App\Support\Keuangan\BukuTabungan;
use App\Support\Keuangan\PembagianPembayaran;
use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Bendahara membayar tagihan dari tabungan murid (alur 7, Bayar tagihan dari tabungan). Pembayarannya langsung Sah
 * lewat `CatatPembayaran::simpanSah()`, lalu saldo tabungan berkurang dan akun kas mendapat titipan keluar sebesar uang
 * masuknya, sehingga saldo akun tidak berubah.
 */
class BayarDariTabungan
{
    public function __construct(
        private AturanPembayaran $aturan,
        private CatatPembayaran $pembayaran,
        private BukuTabungan $tabungan,
        private BukuKas $kas,
    ) {}

    /**
     * Membayar dari isian: `murid_id`, `tagihan` (id tagihan murid itu), dan `akun_kas_id` (kosong = akun tabungan
     * bawaan). Tanggalnya hari ini.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, array $data): Pembayaran
    {
        Gate::forUser($pelaku)->authorize('tabungan.transaksi');

        $isian = Validator::make($data, [
            'murid_id' => ['required', 'integer'],
            'tagihan' => ['required', 'array', 'min:1'],
            'tagihan.*' => ['integer'],
            'akun_kas_id' => ['nullable', 'integer'],
        ], ['tagihan.required' => 'Pilih minimal satu tagihan.'], ['murid_id' => 'Murid', 'tagihan' => 'Tagihan', 'akun_kas_id' => 'Akun Kas'])->validate();

        return DB::transaction(function () use ($pelaku, $isian) {
            $murid = Murid::query()->findOrFail($isian['murid_id']);
            $tagihan = $this->aturan->kunciTagihan($isian['tagihan']);
            $akun = $this->aturan->akunTabungan($isian['akun_kas_id'] ?? null);

            return $this->bayar($pelaku, $murid, $tagihan, $akun);
        });
    }

    /**
     * Inti bayar dari tabungan untuk tagihan yang sudah dikunci. Jumlahnya usulan 3.3 yang dibatasi saldo: tagihan yang
     * tidak boleh dicicil hanya dibayar jika saldo cukup melunasinya, dan setiap tagihan yang dipilih harus mendapat
     * bagian. Dipakai juga bayar sekaligus satu penagihan dan pembagian akhir tahun (tanpa pemeriksaan izin).
     *
     * @param  Collection<int, Tagihan>  $tagihan
     */
    public function bayar(Akun $pelaku, Murid $murid, Collection $tagihan, AkunKas $akun, bool $pembagianAkhirTahun = false, ?string $kodeKelompok = null): Pembayaran
    {
        if ($tagihan->contains(fn (Tagihan $t): bool => $t->murid_id !== $murid->id)) {
            throw ValidationException::withMessages(['tagihan' => "Tagihan yang dibayar dari tabungan harus milik {$murid->nama_lengkap}."]);
        }

        PembagianPembayaran::periksaTagihan($tagihan);
        $this->aturan->periksaTanpaBuktiMenunggu($tagihan);
        $this->aturan->periksaTanggal(today(), $akun, 'akun_kas_id');

        $rekening = $this->tabungan->rekening($murid);

        if ($rekening->saldo <= 0) {
            throw ValidationException::withMessages(['tagihan' => "Saldo tabungan {$murid->nama_lengkap} nol."]);
        }

        $totalSisa = (int) $tagihan->sum(fn (Tagihan $t): int => $t->sisa());
        $pembagian = PembagianPembayaran::usulan($tagihan, min($rekening->saldo, $totalSisa));

        foreach (PembagianPembayaran::urutkan($tagihan) as $satu) {
            if (! isset($pembagian[$satu->id])) {
                throw ValidationException::withMessages(['tagihan' => $satu->bolehDicicil()
                    ? "Saldo tabungan {$murid->nama_lengkap} (".Rupiah::format($rekening->saldo).") tidak cukup untuk ikut membayar {$satu->label()}."
                    : "{$satu->label()} tidak boleh dicicil, dan saldo tabungan {$murid->nama_lengkap} (".Rupiah::format($rekening->saldo).') tidak cukup untuk melunasi sisanya, '.Rupiah::format($satu->sisa()).'.']);
            }
        }

        $jumlah = array_sum($pembagian);
        $pembayaran = $this->pembayaran->simpanSah($pelaku, $tagihan, $pembagian, [
            'cara' => CaraPembayaran::DariTabungan,
            'metode' => MetodePembayaran::Tabungan,
            'jumlah' => $jumlah,
            'tanggal_bayar' => today()->toDateString(),
            'akun_kas_id' => $akun->id,
            'keterangan' => $pembagianAkhirTahun ? 'Potongan pembagian tabungan akhir tahun' : null,
        ], AksiLog::TabunganBayarTagihan, $kodeKelompok);

        $mutasi = $this->tabungan->catat($rekening, [
            'tanggal' => today(),
            'jenis' => JenisMutasiTabungan::BayarTagihan,
            'nominal' => $jumlah,
            'pembayaran_id' => $pembayaran->id,
            'pembagian_akhir_tahun' => $pembagianAkhirTahun,
        ], $pelaku, 'tagihan');

        // Uang masuk sudah dicatat simpanSah(); titipan keluar sebesar sama membuat saldo akun tidak berubah.
        $this->kas->catat([
            'tanggal' => today(),
            'akun_kas_id' => $akun->id,
            'jenis' => JenisTransaksiKas::TitipanKeluar,
            'nominal' => $jumlah,
            'keterangan' => mb_substr("Bayar tagihan dari tabungan {$murid->nama_lengkap} {$pembayaran->nomor_kuitansi}", 0, 255),
            'mutasi_tabungan_id' => $mutasi->id,
        ], $pelaku, 'akun_kas_id');

        return $pembayaran;
    }

    /**
     * Membalik penggunaan tabungan sebuah pembayaran yang dibatalkan: titipan keluar lebih dulu, lalu mutasi
     * `bayar_tagihan`, sehingga saldo tabungan kembali. Dipanggil BatalkanPembayaran sebelum uang masuknya dibalik.
     */
    public function balikPembayaran(Pembayaran $pembayaran, string $alasan, Akun $pelaku): void
    {
        $mutasi = MutasiTabungan::query()
            ->where('pembayaran_id', $pembayaran->id)
            ->whereNull('membatalkan_id')
            ->whereDoesntHave('pembalik')
            ->orderBy('id')
            ->get();

        foreach ($mutasi as $satu) {
            $baris = TransaksiKas::query()->where('mutasi_tabungan_id', $satu->id)->whereNull('membatalkan_id')->whereDoesntHave('pembalik')->get();

            foreach ($baris as $kas) {
                $this->kas->batalkan($kas, $alasan, $pelaku);
            }

            $this->tabungan->batalkan($satu, $alasan, $pelaku);
        }
    }
}
