<?php

namespace App\Actions\Ppdb;

use App\Actions\Sistem\CatatLog;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Ppdb\JenisDokumen;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Menambah atau mengubah periode PPDB (alur 5, Periode PPDB; spec 4.1). Periode baru berstatus Draf. Dokumen wajib
 * terkunci setelah ada formulir yang dikirim, dan kuota tidak boleh di bawah kursi terisi.
 */
class SimpanPeriodePpdb
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menyimpan periode dari isian (kunci: tahun_ajaran_id, tanggal_buka, tanggal_tutup, kuota,
     * jatuh_tempo_uang_pangkal, dokumen_wajib berupa daftar id jenis dokumen).
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, array $data, ?PeriodePpdb $periode = null): PeriodePpdb
    {
        Gate::forUser($pelaku)->authorize('ppdb.periode');

        $isian = Validator::make($data, [
            'tahun_ajaran_id' => ['required', 'integer', 'exists:tahun_ajaran,id'],
            'tanggal_buka' => ['nullable', 'date'],
            'tanggal_tutup' => ['nullable', 'date', 'after_or_equal:tanggal_buka'],
            'kuota' => ['required', 'integer', 'min:1', 'max:999'],
            'jatuh_tempo_uang_pangkal' => ['nullable', 'date'],
            'dokumen_wajib' => ['required', 'array', 'min:1'],
            'dokumen_wajib.*' => ['integer', 'exists:jenis_dokumen,id'],
        ], [
            'tanggal_tutup.after_or_equal' => 'Tanggal tutup tidak boleh sebelum tanggal buka.',
            'dokumen_wajib.required' => 'Pilih minimal satu dokumen wajib.',
            'dokumen_wajib.min' => 'Pilih minimal satu dokumen wajib.',
        ], [
            'tahun_ajaran_id' => 'Tahun ajaran tujuan',
            'tanggal_buka' => 'Tanggal buka',
            'tanggal_tutup' => 'Tanggal tutup',
            'kuota' => 'Kuota',
            'jatuh_tempo_uang_pangkal' => 'Jatuh tempo biaya penerimaan',
            'dokumen_wajib' => 'Dokumen wajib',
        ])->validate();

        $tahun = TahunAjaran::query()->findOrFail((int) $isian['tahun_ajaran_id']);
        $dokumen = array_values(array_unique(array_map('intval', $isian['dokumen_wajib'])));
        sort($dokumen);

        return DB::transaction(function () use ($pelaku, $periode, $isian, $tahun, $dokumen) {
            $lama = null;

            if ($periode !== null) {
                // Baris periode dikunci selama kuota dibandingkan dengan kursi terisi (db periode_ppdb).
                $periode = PeriodePpdb::query()->lockForUpdate()->findOrFail($periode->id);
                $lama = $this->ringkas($periode);
            }

            $this->periksaTahun($tahun, $periode);
            $this->periksaDokumen($dokumen, $periode);

            $kuota = (int) $isian['kuota'];

            if ($periode !== null && $kuota < ($terisi = $periode->kursiTerisi())) {
                throw ValidationException::withMessages(['kuota' => "Kuota tidak boleh di bawah kursi terisi ({$terisi})."]);
            }

            $nilai = [
                'tahun_ajaran_id' => $tahun->id,
                'tanggal_buka' => $isian['tanggal_buka'] ?? null,
                'tanggal_tutup' => $isian['tanggal_tutup'] ?? null,
                'kuota' => $kuota,
                'jatuh_tempo_uang_pangkal' => filled($isian['jatuh_tempo_uang_pangkal'] ?? null)
                    ? $isian['jatuh_tempo_uang_pangkal']
                    : self::jatuhTempoBawaan($tahun)->toDateString(),
            ];

            if ($periode === null) {
                $periode = PeriodePpdb::query()->create([...$nilai, 'status' => StatusPeriodePpdb::Draf]);
                $periode->dokumenWajib()->sync($dokumen);
                $periode->setRelation('tahunAjaran', $tahun);
                $this->catat->handle(AksiLog::Tambah, 'menambah periode '.$periode->nama(), $periode, nilaiBaru: $this->ringkas($periode), pelaku: $pelaku);

                return $periode;
            }

            $periode->update($nilai);
            $periode->dokumenWajib()->sync($dokumen);
            $periode->setRelation('tahunAjaran', $tahun);
            [$nilaiLama, $nilaiBaru] = $this->catat->bandingkan($lama ?? [], $this->ringkas($periode->fresh() ?? $periode));

            if ($nilaiLama !== [] || $nilaiBaru !== []) {
                $this->catat->handle(AksiLog::Ubah, 'mengubah periode '.$periode->nama(), $periode, $nilaiLama, $nilaiBaru, pelaku: $pelaku);
            }

            return $periode;
        });
    }

    /**
     * Jatuh tempo biaya penerimaan bawaan: 31 Januari sebelum tahun ajaran tujuan dimulai (alur 5, Biaya penerimaan).
     */
    public static function jatuhTempoBawaan(TahunAjaran $tahun): Carbon
    {
        return Carbon::create($tahun->tanggal_mulai->year, 1, 31)->startOfDay();
    }

    /**
     * Tahun tujuan harus Disiapkan atau Aktif, belum punya periode lain, dan tidak dapat diganti setelah ada pendaftaran.
     */
    private function periksaTahun(TahunAjaran $tahun, ?PeriodePpdb $periode): void
    {
        if ($periode !== null && $periode->tahun_ajaran_id !== $tahun->id && $periode->pendaftaran()->exists()) {
            throw ValidationException::withMessages(['tahun_ajaran_id' => 'Periode ini sudah punya pendaftaran, jadi tahun ajaran tujuannya tidak dapat diganti.']);
        }

        if (($periode === null || $periode->tahun_ajaran_id !== $tahun->id) && $tahun->status === StatusTahunAjaran::Selesai) {
            throw ValidationException::withMessages(['tahun_ajaran_id' => "Tahun ajaran {$tahun->nama} sudah Selesai."]);
        }

        $bentrok = PeriodePpdb::query()
            ->where('tahun_ajaran_id', $tahun->id)
            ->when($periode !== null, fn ($q) => $q->where('id', '<>', $periode?->id))
            ->exists();

        if ($bentrok) {
            throw ValidationException::withMessages(['tahun_ajaran_id' => "Tahun ajaran {$tahun->nama} sudah punya periode PPDB."]);
        }
    }

    /**
     * Jenis dokumen yang baru dipilih harus aktif, dan dokumen wajib tidak dapat diubah setelah ada formulir yang dikirim.
     *
     * @param  list<int>  $dokumen
     */
    private function periksaDokumen(array $dokumen, ?PeriodePpdb $periode): void
    {
        $sekarang = $periode === null ? [] : $periode->dokumenWajib()->pluck('jenis_dokumen.id')->map(fn ($id): int => (int) $id)->sort()->values()->all();

        if ($periode !== null && $sekarang !== $dokumen && $periode->dokumenTerkunci()) {
            throw ValidationException::withMessages(['dokumen_wajib' => 'Sudah ada formulir yang dikirim pada periode ini, jadi dokumen wajibnya tidak dapat diubah.']);
        }

        $nonaktif = JenisDokumen::query()
            ->whereIn('id', array_diff($dokumen, $sekarang))
            ->where('aktif', false)
            ->pluck('nama');

        if ($nonaktif->isNotEmpty()) {
            throw ValidationException::withMessages(['dokumen_wajib' => 'Jenis dokumen nonaktif tidak dapat dipilih: '.$nonaktif->implode(', ').'.']);
        }
    }

    /**
     * Kolom periode yang dicatat di log.
     *
     * @return array<string, scalar|null>
     */
    private function ringkas(PeriodePpdb $periode): array
    {
        return [
            'tahun_ajaran' => $periode->tahunAjaran->nama,
            'tanggal_buka' => $periode->tanggal_buka?->format('d/m/Y'),
            'tanggal_tutup' => $periode->tanggal_tutup?->format('d/m/Y'),
            'kuota' => $periode->kuota,
            'jatuh_tempo_uang_pangkal' => $periode->jatuh_tempo_uang_pangkal->format('d/m/Y'),
            'dokumen_wajib' => $periode->dokumenWajib()->pluck('nama')->implode(', '),
        ];
    }
}
