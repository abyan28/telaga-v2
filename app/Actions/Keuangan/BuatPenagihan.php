<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\SifatTagihan;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Keuangan\Penagihan;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Membuat tagihan secara massal (alur 6, Pembuatan tagihan): biaya kegiatan, biaya lain, atau Daftar ulang,
 * untuk murid Aktif per kelas, per tingkat, atau daftar murid. Daftar ulang memakai sasaran otomatis
 * (lihat DaftarUlang). Satu penagihan dicatat sebagai satu baris log.
 */
class BuatPenagihan
{
    public const SASARAN_KELAS = 'kelas';

    public const SASARAN_TINGKAT = 'tingkat';

    public const SASARAN_MURID = 'murid';

    public const SASARAN_DAFTAR_ULANG = 'daftar_ulang';

    public function __construct(private CatatLog $catat, private KabariTagihanBaru $kabari) {}

    /**
     * Membuat penagihan dari isian (kunci: jenis_tagihan_id, nama, nominal, jatuh_tempo, sasaran, kelas_id,
     * tingkat_id, murid_id). `sasaran` diabaikan untuk Daftar ulang.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, array $data): Penagihan
    {
        Gate::forUser($pelaku)->authorize('tagihan.kelola');

        $jenis = JenisTagihan::query()->find($data['jenis_tagihan_id'] ?? null);

        if ($jenis === null || ! $jenis->dapatDitagih()) {
            throw ValidationException::withMessages(['jenis_tagihan_id' => 'Pilih jenis tagihan yang aktif. Biaya pendaftaran dan biaya penerimaan dibuat lewat PPDB.']);
        }

        if ($jenis->sifat === SifatTagihan::Bulanan) {
            throw ValidationException::withMessages(['jenis_tagihan_id' => "Jenis bulanan seperti {$jenis->nama} tidak ditagih lewat tagihan massal. SPP dibuat otomatis setiap bulan."]);
        }

        $daftarUlang = $jenis->kode === KodeJenisTagihan::DaftarUlang;

        $isian = Validator::make($data, [
            'nama' => ['required', 'string', 'max:150'],
            'nominal' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'jatuh_tempo' => ['required', 'date'],
            'sasaran' => [$daftarUlang ? 'nullable' : 'required', Rule::in([self::SASARAN_KELAS, self::SASARAN_TINGKAT, self::SASARAN_MURID])],
            'kelas_id' => ['nullable', 'array'],
            'kelas_id.*' => ['integer'],
            'tingkat_id' => ['nullable', 'integer'],
            'murid_id' => ['nullable', 'array'],
            'murid_id.*' => ['integer'],
        ], [
            'nominal.min' => 'Nominal minimal Rp1.',
            'sasaran.required' => 'Pilih ditagihkan kepada siapa: kelas, tingkat, atau daftar murid.',
        ], [
            'nama' => 'Nama tagihan massal',
            'nominal' => 'Nominal',
            'jatuh_tempo' => 'Jatuh tempo',
            'sasaran' => 'Ditagihkan Kepada',
        ])->validate();

        $jatuhTempo = Carbon::parse($isian['jatuh_tempo']);

        return DB::transaction(function () use ($pelaku, $jenis, $isian, $jatuhTempo, $daftarUlang) {
            if ($daftarUlang) {
                [$aktif, $berikutnya] = DaftarUlang::periode();
                DaftarUlang::periksaJatuhTempo($jatuhTempo, $berikutnya);
                $murid = DaftarUlang::muridSasaran($aktif, $berikutnya);
                $sasaran = ['jenis' => self::SASARAN_DAFTAR_ULANG, 'tahun_ajaran_id' => $berikutnya->id, 'label' => "Kelompok A dan Kelompok B tinggal kelas ke {$berikutnya->nama}"];

                if ($murid->isEmpty()) {
                    throw ValidationException::withMessages(['jenis_tagihan_id' => "Tidak ada murid yang perlu ditagih Daftar ulang untuk {$berikutnya->nama}. Semua murid Kelompok A dan Kelompok B tinggal kelas sudah ditagih."]);
                }
            } else {
                [$murid, $sasaran] = $this->sasaran($isian);

                if ($murid->isEmpty()) {
                    throw ValidationException::withMessages(['sasaran' => 'Tidak ada murid Aktif di sasaran itu.']);
                }
            }

            // Murid dikunci agar status tidak berubah sebelum tagihannya selesai dibuat.
            $murid = Murid::query()->whereKey($murid->modelKeys())->lockForUpdate()->orderBy('nama_lengkap')->get();
            $nonAktif = $murid->reject(fn (Murid $m): bool => $m->status === StatusMurid::Aktif);

            if ($nonAktif->isNotEmpty()) {
                throw ValidationException::withMessages(['murid_id' => 'Hanya murid Aktif yang dapat ditagih: '.$nonAktif->pluck('nama_lengkap')->implode(', ').'.']);
            }

            $penagihan = Penagihan::query()->create([
                'jenis_tagihan_id' => $jenis->id,
                'nama' => trim((string) $isian['nama']),
                'nominal' => (int) $isian['nominal'],
                'jatuh_tempo' => $jatuhTempo->toDateString(),
                'sasaran' => $sasaran,
                'dibuat_oleh_id' => $pelaku->id,
            ]);

            $tagihan = $murid->map(fn (Murid $m): Tagihan => Tagihan::query()->create([
                'murid_id' => $m->id,
                'jenis_tagihan_id' => $jenis->id,
                'penagihan_id' => $penagihan->id,
                'nama' => $penagihan->nama,
                'nominal' => $penagihan->nominal,
                'jatuh_tempo' => $penagihan->jatuh_tempo->toDateString(),
                'dibuat_oleh_id' => $pelaku->id,
            ])->setRelation('murid', $m));

            $this->catat->handle(
                AksiLog::TagihanPenagihan,
                "membuat tagihan massal {$penagihan->nama} untuk {$tagihan->count()} murid",
                $penagihan,
                nilaiBaru: ['nama' => $penagihan->nama, 'nominal' => $penagihan->nominal, 'jatuh_tempo' => $penagihan->jatuh_tempo->toDateString(), 'sasaran' => $sasaran['label']],
                dataTambahan: ['murid' => $murid->pluck('nama_lengkap', 'id')->all()],
                pelaku: $pelaku,
            );

            $this->kabari->handle($tagihan);

            return $penagihan;
        });
    }

    /**
     * Murid Aktif menurut sasaran yang dipilih, beserta isi kolom `sasaran`. Kelas dan tingkat dibaca dari
     * kelas tahun Aktif dan penempatan hari ini.
     *
     * @param  array<string, mixed>  $isian
     * @return array{0: Collection<int, Murid>, 1: array<string, mixed>}
     */
    private function sasaran(array $isian): array
    {
        $tahun = TahunAjaran::aktif();

        if ($isian['sasaran'] === self::SASARAN_MURID) {
            $id = array_values(array_unique(array_map('intval', $isian['murid_id'] ?? [])));

            if ($id === []) {
                throw ValidationException::withMessages(['murid_id' => 'Pilih minimal satu murid.']);
            }

            $murid = Murid::query()->whereKey($id)->get();

            return [$murid, ['jenis' => self::SASARAN_MURID, 'murid_id' => $id, 'label' => $murid->count().' murid dipilih']];
        }

        if ($tahun === null) {
            throw ValidationException::withMessages(['sasaran' => 'Belum ada tahun ajaran Aktif, jadi kelas dan tingkat belum dapat dipilih. Pilih daftar murid.']);
        }

        if ($isian['sasaran'] === self::SASARAN_TINGKAT) {
            $tingkat = Tingkat::query()->find($isian['tingkat_id'] ?? null);

            if ($tingkat === null) {
                throw ValidationException::withMessages(['tingkat_id' => 'Pilih tingkat.']);
            }

            $kelas = Kelas::query()->where('tahun_ajaran_id', $tahun->id)->where('tingkat_id', $tingkat->id)->get();
            $sasaran = ['jenis' => self::SASARAN_TINGKAT, 'tingkat_id' => $tingkat->id, 'label' => "{$tingkat->nama} ({$tahun->nama})"];
        } else {
            $id = array_values(array_unique(array_map('intval', $isian['kelas_id'] ?? [])));
            $kelas = Kelas::query()->whereKey($id)->orderBy('nama')->get();

            if ($id === [] || $kelas->count() !== count($id)) {
                throw ValidationException::withMessages(['kelas_id' => 'Pilih minimal satu kelas.']);
            }

            if ($kelas->contains(fn (Kelas $k): bool => $k->tahun_ajaran_id !== $tahun->id)) {
                throw ValidationException::withMessages(['kelas_id' => "Kelas harus dari tahun ajaran Aktif {$tahun->nama}."]);
            }

            $sasaran = ['jenis' => self::SASARAN_KELAS, 'kelas_id' => $kelas->modelKeys(), 'label' => 'Kelas '.$kelas->pluck('nama')->implode(', ')];
        }

        $murid = Murid::query()
            ->where('status', StatusMurid::Aktif)
            ->whereHas('penempatanHariIni', fn (Builder $p) => $p->whereIn('kelas_id', $kelas->modelKeys()))
            ->get();

        return [$murid, $sasaran];
    }
}
