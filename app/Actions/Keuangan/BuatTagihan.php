<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Keuangan\SifatTagihan;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Membuat satu tagihan untuk satu murid (alur 6, Pembuatan tagihan), misalnya biaya kegiatan satu murid atau
 * SPP satu bulan. Hanya murid Aktif yang ditagih, dan jenis yang dibuat alur PPDB tidak dapat dipilih.
 */
class BuatTagihan
{
    public function __construct(private CatatLog $catat, private KabariTagihanBaru $kabari) {}

    /**
     * Membuat tagihan dari isian (kunci: murid_id, jenis_tagihan_id, nama, bulan, nominal, jatuh_tempo, keterangan).
     * Jenis bulanan memakai `bulan` (Y-m atau tanggal apa pun di bulan itu): nama dan jatuh tempo diisi otomatis.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, array $data): Tagihan
    {
        Gate::forUser($pelaku)->authorize('tagihan.kelola');

        $jenis = JenisTagihan::query()->find($data['jenis_tagihan_id'] ?? null);

        if ($jenis === null || ! $jenis->dapatDitagih()) {
            throw ValidationException::withMessages(['jenis_tagihan_id' => 'Pilih jenis tagihan yang aktif. Biaya pendaftaran dan biaya penerimaan dibuat lewat PPDB.']);
        }

        $bulanan = $jenis->sifat === SifatTagihan::Bulanan;

        $isian = Validator::make($data, [
            'murid_id' => ['required', 'integer', Rule::exists('murid', 'id')],
            'nama' => [$bulanan ? 'nullable' : 'required', 'string', 'max:150'],
            'bulan' => [$bulanan ? 'required' : 'nullable', 'date'],
            'nominal' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'jatuh_tempo' => [$bulanan ? 'nullable' : 'required', 'date'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'bulan.required' => 'Pilih bulan tagihan.',
            'nominal.min' => 'Nominal minimal Rp1.',
        ], [
            'murid_id' => 'Murid',
            'nama' => 'Nama tagihan',
            'bulan' => 'Bulan',
            'nominal' => 'Nominal',
            'jatuh_tempo' => 'Jatuh tempo',
            'keterangan' => 'Keterangan',
        ])->validate();

        $bulan = $bulanan ? Carbon::parse($isian['bulan'])->startOfMonth() : null;

        return DB::transaction(function () use ($pelaku, $jenis, $isian, $bulan) {
            $murid = Murid::query()->lockForUpdate()->findOrFail($isian['murid_id']);

            if ($murid->status !== StatusMurid::Aktif) {
                throw ValidationException::withMessages(['murid_id' => "Murid {$murid->nama_lengkap} berstatus {$murid->status->label()}. Hanya murid Aktif yang dapat ditagih."]);
            }

            $nama = $bulan !== null ? self::namaBulanan($jenis, $bulan) : trim((string) $isian['nama']);

            if ($bulan !== null && Tagihan::query()->where('murid_id', $murid->id)->where('jenis_tagihan_id', $jenis->id)->whereDate('bulan', $bulan)->exists()) {
                throw ValidationException::withMessages(['bulan' => "Murid {$murid->nama_lengkap} sudah punya tagihan {$nama} (termasuk yang dibatalkan)."]);
            }

            $jatuhTempo = $bulan !== null ? $bulan->copy()->endOfMonth() : Carbon::parse($isian['jatuh_tempo']);
            DaftarUlang::periksaSatuan($jenis, $murid, $jatuhTempo);

            $tagihan = Tagihan::query()->create([
                'murid_id' => $murid->id,
                'jenis_tagihan_id' => $jenis->id,
                'nama' => $nama,
                'bulan' => $bulan?->toDateString(),
                'nominal' => (int) $isian['nominal'],
                'jatuh_tempo' => $jatuhTempo->toDateString(),
                'keterangan' => filled($isian['keterangan'] ?? null) ? trim((string) $isian['keterangan']) : null,
                'dibuat_oleh_id' => $pelaku->id,
            ]);

            $this->catat->handle(
                AksiLog::Tambah,
                "menambah tagihan {$tagihan->nama} untuk {$murid->nama_lengkap}",
                $tagihan,
                nilaiBaru: ['nama' => $tagihan->nama, 'nominal' => $tagihan->nominal, 'jatuh_tempo' => $tagihan->jatuh_tempo->toDateString()],
                pelaku: $pelaku,
            );

            $this->kabari->handle([$tagihan]);

            return $tagihan;
        });
    }

    /**
     * Nama tagihan jenis bulanan, misalnya "SPP Januari 2027".
     */
    public static function namaBulanan(JenisTagihan $jenis, CarbonInterface $bulan): string
    {
        return $jenis->nama.' '.$bulan->copy()->locale('id')->translatedFormat('F Y');
    }
}
