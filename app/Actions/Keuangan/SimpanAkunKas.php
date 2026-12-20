<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Keuangan\JenisAkunKas;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Keuangan\AkunKas;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\BukuKas;
use App\Support\Pengaturan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Menambah atau mengubah akun kas (alur 7, Akun kas; spec 3.5). Akun pertama memakai tanggal 1 suatu bulan
 * (tanggal mulai), akun berikutnya dari tanggal mulai sampai hari ini. Saldo awal, tanggalnya, dan jenis hanya dapat
 * diubah selama akun belum dipakai.
 */
class SimpanAkunKas
{
    public function __construct(private CatatLog $catat, private Pengaturan $pengaturan) {}

    /**
     * Menyimpan akun dari isian: nama, jenis, nama_bank, nomor_rekening, atas_nama, tampil_ke_wali, saldo_awal,
     * tanggal_saldo_awal.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, array $data, ?AkunKas $akun = null): AkunKas
    {
        Gate::forUser($pelaku)->authorize('kas.atur');

        $bank = ($data['jenis'] ?? null) === JenisAkunKas::Bank->value;
        $isian = Validator::make($data, [
            'nama' => ['required', 'string', 'max:100', Rule::unique('akun_kas', 'nama')->ignore($akun?->id)],
            'jenis' => ['required', Rule::in(JenisAkunKas::kode())],
            'nama_bank' => [$bank ? 'required' : 'nullable', 'string', 'max:50'],
            'nomor_rekening' => [$bank ? 'required' : 'nullable', 'string', 'max:30', 'regex:/^[0-9\-\s]+$/'],
            'atas_nama' => [$bank ? 'required' : 'nullable', 'string', 'max:100'],
            'tampil_ke_wali' => ['boolean'],
            'saldo_awal' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'tanggal_saldo_awal' => ['required', 'date'],
        ], [
            'nama.unique' => 'Nama akun kas sudah dipakai.',
            'nama_bank.required' => 'Nama bank wajib diisi untuk akun bank.',
            'nomor_rekening.required' => 'Nomor rekening wajib diisi untuk akun bank.',
            'nomor_rekening.regex' => 'Nomor rekening hanya berisi angka, spasi, dan tanda hubung.',
            'atas_nama.required' => 'Atas nama wajib diisi untuk akun bank.',
            'saldo_awal.min' => 'Saldo awal tidak boleh kurang dari nol.',
        ], [
            'nama' => 'Nama', 'jenis' => 'Jenis', 'nama_bank' => 'Nama Bank', 'nomor_rekening' => 'Nomor Rekening',
            'atas_nama' => 'Atas Nama', 'tampil_ke_wali' => 'Tampil ke Wali', 'saldo_awal' => 'Saldo Awal',
            'tanggal_saldo_awal' => 'Tanggal Saldo Awal',
        ])->validate();

        $jenis = JenisAkunKas::from((string) $isian['jenis']);

        if ($jenis === JenisAkunKas::Tunai && (bool) ($isian['tampil_ke_wali'] ?? false)) {
            throw ValidationException::withMessages(['tampil_ke_wali' => 'Hanya akun bank yang dapat tampil ke wali.']);
        }

        $kolom = [
            'nama' => trim((string) $isian['nama']),
            'jenis' => $jenis,
            'nama_bank' => $bank ? trim((string) $isian['nama_bank']) : null,
            'nomor_rekening' => $bank ? trim((string) $isian['nomor_rekening']) : null,
            'atas_nama' => $bank ? trim((string) $isian['atas_nama']) : null,
            'tampil_ke_wali' => $bank && (bool) ($isian['tampil_ke_wali'] ?? false),
            'saldo_awal' => (int) $isian['saldo_awal'],
            'tanggal_saldo_awal' => Carbon::parse($isian['tanggal_saldo_awal'])->toDateString(),
        ];

        return DB::transaction(function () use ($pelaku, $akun, $kolom) {
            if ($akun !== null) {
                $akun = AkunKas::query()->lockForUpdate()->findOrFail($akun->id);
                $this->periksaPerubahan($akun, $kolom);
            }

            // Tanggal hanya diperiksa saat akun baru atau tanggalnya berubah, jadi mengganti nama atau data bank saja tidak
            // tersangkut aturan tanggal (Task 14.10, cacat 180).
            if ($akun === null || $akun->tanggal_saldo_awal->toDateString() !== $kolom['tanggal_saldo_awal']) {
                $this->periksaTanggal(Carbon::parse($kolom['tanggal_saldo_awal']), $akun);
            }

            if ($akun === null) {
                $akun = AkunKas::query()->create($kolom);
                $this->catat->handle(AksiLog::AkunKasSimpan, "menambah akun kas {$akun->nama}", $akun, nilaiBaru: $this->ringkas($akun), pelaku: $pelaku);

                return $akun;
            }

            $lama = $this->ringkas($akun);
            $akun->update($kolom);
            [$nilaiLama, $nilaiBaru] = $this->catat->bandingkan($lama, $this->ringkas($akun));

            if ($nilaiLama !== [] || $nilaiBaru !== []) {
                $this->catat->handle(AksiLog::AkunKasSimpan, "mengubah akun kas {$akun->nama}", $akun, $nilaiLama, $nilaiBaru, pelaku: $pelaku);
            }

            return $akun;
        });
    }

    /**
     * Apakah akun sudah dipakai buku besar, pembayaran, atau pengembalian.
     */
    public static function sudahDipakai(AkunKas $akun): bool
    {
        return DB::table('transaksi_kas')->where('akun_kas_id', $akun->id)->orWhere('akun_kas_tujuan_id', $akun->id)->exists()
            || DB::table('pembayaran')->where('akun_kas_id', $akun->id)->exists()
            || DB::table('pengembalian')->where('akun_kas_id', $akun->id)->exists()
            || DB::table('setoran_tabungan')->where('akun_kas_id', $akun->id)->exists()
            || DB::table('mutasi_tabungan')->where('akun_kas_id', $akun->id)->exists();
    }

    /**
     * Akun yang sudah dipakai tidak dapat diubah jenis, saldo awal, atau tanggalnya. Akun tunai bawaan tetap tunai.
     *
     * @param  array<string, mixed>  $kolom
     */
    private function periksaPerubahan(AkunKas $akun, array $kolom): void
    {
        $berubah = $akun->jenis !== $kolom['jenis']
            || $akun->saldo_awal !== $kolom['saldo_awal']
            || $akun->tanggal_saldo_awal->toDateString() !== $kolom['tanggal_saldo_awal'];

        if ($berubah && self::sudahDipakai($akun)) {
            throw ValidationException::withMessages(['saldo_awal' => "Akun {$akun->nama} sudah punya transaksi, jadi jenis, saldo awal, dan tanggalnya tidak dapat diubah."]);
        }

        if ($kolom['jenis'] !== JenisAkunKas::Tunai && (int) $this->pengaturan->ambil(KunciPengaturan::AkunKasTunaiBawaanId) === $akun->id) {
            throw ValidationException::withMessages(['jenis' => "Akun {$akun->nama} adalah akun kas tunai bawaan di Pengaturan, jadi jenisnya tetap tunai."]);
        }
    }

    /**
     * Memeriksa tanggal saldo awal terhadap semua akun lain (Task 14.10, catatan 179 dan 180):
     * - akun pertama, atau akun paling awal, menentukan tanggal mulai pembukuan: tanggal 1 suatu bulan, dan tidak
     *   melewati tanggal akun lain;
     * - akun berikutnya: dari tanggal mulai pembukuan sampai hari ini, tidak di masa depan.
     */
    private function periksaTanggal(Carbon $tanggal, ?AkunKas $akun): void
    {
        $lain = AkunKas::query()->when($akun !== null, fn ($q) => $q->whereKeyNot($akun->id))->min('tanggal_saldo_awal');
        $lain = $lain === null ? null : Carbon::parse($lain);

        if ($lain === null) {
            if ($tanggal->day !== 1) {
                throw ValidationException::withMessages(['tanggal_saldo_awal' => 'Akun kas pertama memakai tanggal 1 suatu bulan, yaitu tanggal mulai pembukuan.']);
            }
        } elseif ($akun !== null && $akun->tanggal_saldo_awal->lte($lain)) {
            if ($tanggal->day !== 1 || $tanggal->gt($lain)) {
                throw ValidationException::withMessages(['tanggal_saldo_awal' => 'Akun kas paling awal menentukan tanggal mulai pembukuan: pakai tanggal 1 suatu bulan, dan tidak setelah akun lain ('.$lain->format('d/m/Y').').']);
            }
        } else {
            if ($tanggal->lt($lain)) {
                throw ValidationException::withMessages(['tanggal_saldo_awal' => 'Tanggal saldo awal tidak boleh sebelum tanggal mulai pembukuan, '.$lain->format('d/m/Y').'.']);
            }

            if ($tanggal->gt(today())) {
                throw ValidationException::withMessages(['tanggal_saldo_awal' => 'Tanggal saldo awal tidak boleh di masa depan.']);
            }
        }

        // Saldo awal di bulan yang sudah ditutup akan mengubah laporan bulan itu (alur 7, Tutup buku bulanan).
        if (app(BukuKas::class)->bulanDitutup($tanggal)) {
            throw ValidationException::withMessages(['tanggal_saldo_awal' => 'Buku bulan '.$tanggal->translatedFormat('F Y').' sudah ditutup. Pakai tanggal di bulan yang belum ditutup.']);
        }
    }

    /**
     * Kolom akun yang dicatat di log.
     *
     * @return array<string, scalar|null>
     */
    private function ringkas(AkunKas $akun): array
    {
        return [
            'nama' => $akun->nama,
            'jenis' => $akun->jenis->value,
            'nama_bank' => $akun->nama_bank,
            'nomor_rekening' => $akun->nomor_rekening,
            'atas_nama' => $akun->atas_nama,
            'tampil_ke_wali' => $akun->tampil_ke_wali,
            'saldo_awal' => $akun->saldo_awal,
            'tanggal_saldo_awal' => $akun->tanggal_saldo_awal->toDateString(),
        ];
    }
}
