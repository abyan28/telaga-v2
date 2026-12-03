<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Keuangan\CaraSetoran;
use App\Enums\Keuangan\StatusSetoran;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\SetoranTabungan;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\AturanPembayaran;
use App\Support\Rupiah;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Bendahara mencatat setoran langsung, misalnya wali yang menyetor ke kantor (alur 7, Setoran tabungan cara 2).
 * Setoran ini langsung Diposting.
 */
class SetoranLangsung
{
    public function __construct(private CatatLog $catat, private AturanPembayaran $aturan, private PostingSetoran $posting) {}

    /**
     * Mencatat dari isian: `murid_id`, `tanggal`, `nominal`, `akun_kas_id` (kosong = akun tabungan bawaan), `keterangan`.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, array $data): SetoranTabungan
    {
        Gate::forUser($pelaku)->authorize('tabungan.transaksi');

        $isian = Validator::make($data, [
            'murid_id' => ['required', 'integer'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'nominal' => ['required', 'integer', 'min:1', 'max:999999999'],
            'akun_kas_id' => ['nullable', 'integer'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'tanggal.before_or_equal' => 'Tanggal tidak boleh setelah hari ini.',
            'nominal.min' => 'Nominal minimal Rp1.',
        ], ['murid_id' => 'Murid', 'tanggal' => 'Tanggal', 'nominal' => 'Nominal', 'akun_kas_id' => 'Akun Kas', 'keterangan' => 'Keterangan'])->validate();

        $murid = Murid::query()->find($isian['murid_id']);

        if ($murid === null) {
            throw ValidationException::withMessages(['murid_id' => 'Murid tidak ditemukan.']);
        }

        $tanggal = Carbon::parse($isian['tanggal'])->startOfDay();

        return DB::transaction(function () use ($pelaku, $isian, $murid, $tanggal) {
            $akun = $this->aturan->akunTabungan($isian['akun_kas_id'] ?? null);
            $this->aturan->periksaTanggal($tanggal, $akun, 'tanggal');

            $setoran = SetoranTabungan::query()->create([
                'cara' => CaraSetoran::Langsung,
                'tanggal' => $tanggal->toDateString(),
                'status' => StatusSetoran::Diposting,
                'dicatat_oleh_id' => $pelaku->id,
                'akun_kas_id' => $akun->id,
                'tanggal_diposting' => $tanggal->toDateString(),
                'diposting_oleh_id' => $pelaku->id,
            ]);
            $setoran->rincian()->create([
                'murid_id' => $murid->id,
                'nominal_dicatat' => (int) $isian['nominal'],
                'nominal_diterima' => (int) $isian['nominal'],
                'keterangan' => filled($isian['keterangan'] ?? null) ? trim((string) $isian['keterangan']) : null,
            ]);
            $this->posting->bukukan($setoran, $pelaku);

            $this->catat->handle(
                AksiLog::TabunganSetorLangsung,
                'mencatat setoran langsung '.Rupiah::format((int) $isian['nominal'])." untuk {$murid->nama_lengkap} ke {$akun->nama}",
                $setoran,
                nilaiBaru: ['murid_id' => $murid->id, 'nominal' => (int) $isian['nominal'], 'tanggal' => $tanggal->toDateString(), 'akun_kas' => $akun->nama],
                pelaku: $pelaku,
            );

            return $setoran;
        });
    }
}
