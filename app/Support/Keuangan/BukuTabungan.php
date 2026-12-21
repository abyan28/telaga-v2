<?php

namespace App\Support\Keuangan;

use App\Enums\Keuangan\JenisMutasiTabungan;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\MutasiTabungan;
use App\Models\Keuangan\Tabungan;
use App\Models\Sistem\Akun;
use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Buku besar tabungan (alur 7; db tabungan dan mutasi_tabungan; spec 3.7): satu-satunya jalan menambah baris
 * `mutasi_tabungan` dan mengubah `tabungan.saldo`. Baris tidak pernah diubah atau dihapus; pembatalan menambah baris
 * pembalik. Saldo tidak boleh kurang dari 0; `CHECK` di database menjadi pengaman terakhir.
 */
class BukuTabungan
{
    public function __construct(private BukuKas $kas) {}

    /**
     * Rekening tabungan murid. Dibuat jika belum ada (db tabungan: dibuat saat pertama dibutuhkan), lalu dikunci sampai
     * transaksi pemanggil selesai jika `$kunci`.
     */
    public function rekening(Murid|int $murid, bool $kunci = true): Tabungan
    {
        $id = $murid instanceof Murid ? $murid->id : $murid;

        // insertOrIgnore agar dua transaksi yang membuat rekening bersamaan tidak saling menolak.
        DB::table('tabungan')->insertOrIgnore(['murid_id' => $id, 'saldo' => 0, 'created_at' => now(), 'updated_at' => now()]);

        return Tabungan::query()->where('murid_id', $id)->when($kunci, fn ($q) => $q->lockForUpdate())->firstOrFail();
    }

    /**
     * Saldo tabungan murid, 0 jika belum punya rekening.
     */
    public function saldo(Murid|int $murid): int
    {
        $id = $murid instanceof Murid ? $murid->id : $murid;

        return (int) (Tabungan::query()->where('murid_id', $id)->value('saldo') ?? 0);
    }

    /**
     * Menambah satu baris mutasi ke rekening yang sudah dikunci, lalu memperbarui saldonya di transaksi yang sama.
     * Tanggal tidak boleh setelah hari ini atau sebelum tanggal mulai pembukuan (kecuali saldo awal). Ditolak jika saldo
     * akan kurang dari 0, dengan pesan memakai kunci `$kunci`.
     *
     * @param  array<string, mixed>  $kolom  kolom mutasi_tabungan tanpa `tabungan_id` dan `dicatat_oleh_id`
     */
    public function catat(Tabungan $rekening, array $kolom, Akun $pelaku, string $kunci = 'nominal'): MutasiTabungan
    {
        return DB::transaction(function () use ($rekening, $kolom, $pelaku, $kunci) {
            $rekening = Tabungan::query()->with('murid')->lockForUpdate()->findOrFail($rekening->id);
            $jenis = $kolom['jenis'] instanceof JenisMutasiTabungan ? $kolom['jenis'] : JenisMutasiTabungan::from((string) $kolom['jenis']);
            $tanggal = Carbon::parse($kolom['tanggal'])->startOfDay();

            if (! is_int($kolom['nominal'] ?? null) || $kolom['nominal'] < 1) {
                throw ValidationException::withMessages([$kunci => 'Nominal minimal Rp1.']);
            }

            if ($tanggal->gt(today())) {
                throw ValidationException::withMessages(['tanggal' => 'Tanggal tidak boleh setelah hari ini.']);
            }

            $mulai = $this->kas->tanggalMulai();

            if ($jenis !== JenisMutasiTabungan::SaldoAwal && $mulai !== null && $tanggal->lt($mulai)) {
                throw ValidationException::withMessages(['tanggal' => 'Tanggal tidak boleh sebelum tanggal mulai pembukuan ('.$mulai->format('d/m/Y').').']);
            }

            $mutasi = new MutasiTabungan([...$kolom, 'jenis' => $jenis, 'tanggal' => $tanggal->toDateString(), 'tabungan_id' => $rekening->id, 'dicatat_oleh_id' => $pelaku->id]);
            $saldoBaru = $rekening->saldo + $mutasi->perubahan();

            if ($saldoBaru < 0) {
                $nama = $rekening->murid->nama_lengkap ?? '';
                throw ValidationException::withMessages([$kunci => "Saldo tabungan {$nama} hanya ".Rupiah::format($rekening->saldo).', tidak cukup untuk '.Rupiah::format($mutasi->nominal).'. Saldo tabungan tidak boleh kurang dari nol.']);
            }

            $mutasi->save();
            $rekening->update(['saldo' => $saldoBaru]);

            return $mutasi;
        });
    }

    /**
     * Membatalkan satu baris dengan baris pembalik: jenis, nominal, dan sumber sama, alasan sebagai keterangan, tanggal
     * sama dengan baris asal. Baris pembalik, atau baris yang sudah dibatalkan, ditolak.
     */
    public function batalkan(MutasiTabungan $asal, string $alasan, Akun $pelaku, string $kunci = 'alasan'): MutasiTabungan
    {
        return DB::transaction(function () use ($asal, $alasan, $pelaku, $kunci) {
            $rekening = Tabungan::query()->lockForUpdate()->findOrFail($asal->tabungan_id);
            $asal = MutasiTabungan::query()->lockForUpdate()->findOrFail($asal->id);

            if ($asal->adalahPembalik()) {
                throw ValidationException::withMessages([$kunci => 'Catatan koreksi tidak dapat dibatalkan.']);
            }

            if ($asal->pembalik()->exists()) {
                throw ValidationException::withMessages([$kunci => 'Mutasi ini sudah dibatalkan.']);
            }

            return $this->catat($rekening, [
                'tanggal' => $asal->tanggal->toDateString(),
                'jenis' => $asal->jenis,
                'nominal' => $asal->nominal,
                'setoran_tabungan_rincian_id' => $asal->setoran_tabungan_rincian_id,
                'pembayaran_id' => $asal->pembayaran_id,
                'akun_kas_id' => $asal->akun_kas_id,
                'penerima' => $asal->penerima,
                'pembagian_akhir_tahun' => $asal->pembagian_akhir_tahun,
                'keterangan' => mb_substr($alasan, 0, 255),
                'membatalkan_id' => $asal->id,
            ], $pelaku, $kunci);
        });
    }

    /**
     * Riwayat mutasi murid dengan saldo berjalan, terbaru di atas.
     *
     * @return list<array{tanggal: string, jenis: string, keterangan: string, masuk: ?int, keluar: ?int, saldo: int, keadaan: ?string}>
     */
    public function riwayat(Murid $murid): array
    {
        $mutasi = MutasiTabungan::query()
            ->whereHas('tabungan', fn (Builder $t) => $t->where('murid_id', $murid->id))
            ->with(['pembayaran', 'rincianSetoran.setoran.kelas'])
            ->withExists('pembalik')
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();
        $saldo = 0;
        $hasil = [];

        foreach ($mutasi as $satu) {
            $ubah = $satu->perubahan();
            $saldo += $ubah;
            $hasil[] = [
                'tanggal' => $satu->tanggal->format('d/m/Y'),
                'jenis' => $satu->jenis->label(),
                'keterangan' => self::keteranganMutasi($satu),
                'masuk' => $ubah > 0 ? $ubah : null,
                'keluar' => $ubah < 0 ? -$ubah : null,
                'saldo' => $saldo,
                'keadaan' => $satu->adalahPembalik() ? 'Koreksi' : ($satu->getAttribute('pembalik_exists') ? 'Dibatalkan' : null),
            ];
        }

        return array_reverse($hasil);
    }

    /**
     * Keterangan satu baris mutasi: kelas setoran, nomor kuitansi, atau penerima, ditambah keterangan baris.
     */
    private static function keteranganMutasi(MutasiTabungan $mutasi): string
    {
        $sumber = match ($mutasi->jenis) {
            JenisMutasiTabungan::Setoran => ($kelas = $mutasi->rincianSetoran?->setoran?->kelas) !== null ? "Kelas {$kelas->nama}" : 'Setoran langsung',
            JenisMutasiTabungan::BayarTagihan => 'Kuitansi '.($mutasi->pembayaran->nomor_kuitansi ?? '-'),
            JenisMutasiTabungan::Penarikan => "Diterima {$mutasi->penerima}",
            JenisMutasiTabungan::SaldoAwal => 'Saldo per tanggal mulai pembukuan',
        };

        return trim($sumber.($mutasi->pembagian_akhir_tahun ? ' · Pembagian akhir tahun' : '').(filled($mutasi->keterangan) ? " · {$mutasi->keterangan}" : ''));
    }
}
