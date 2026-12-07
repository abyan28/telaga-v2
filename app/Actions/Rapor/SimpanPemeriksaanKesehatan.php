<?php

namespace App\Actions\Rapor;

use App\Actions\Sistem\CatatLog;
use App\Enums\Kesiswaan\GolonganDarah;
use App\Enums\Rapor\KondisiKesehatan;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\Izin;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Kesiswaan\Semester;
use App\Models\Rapor\PemeriksaanKesehatan;
use App\Models\Sistem\Akun;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Wali kelas mengisi pemeriksaan kesehatan satu anak pada satu semester (alur 9, Buku induk; spec 7.9): satu catatan per
 * anak per semester, jadi menyimpan lagi berarti mengubahnya. Golongan darah anak boleh sekalian diisi di sini; itu
 * satu-satunya data murid yang boleh diubah wali kelas, dan mengosongkannya tidak menghapus yang sudah tercatat.
 */
class SimpanPemeriksaanKesehatan
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Apakah akun adalah wali kelas yang boleh mengisi pemeriksaan kelas itu: wali kelas saat ini, berizin mencatat
     * pengukuran, dan tahun ajarannya belum Selesai.
     */
    public static function boleh(Akun $akun, Kelas $kelas): bool
    {
        $kelas->loadMissing('tahunAjaran');

        return $akun->punyaIzin(Izin::PengukuranCatatKelas)
            && ! $kelas->tahunAjaran->terkunci()
            && $kelas->waliKelasPada()?->is($akun) === true;
    }

    /**
     * @param  array<string, mixed>  $data  tujuh bagian badan, `catatan`, dan `golongan_darah` (opsional)
     *
     * @throws AuthorizationException jika pelaku bukan wali kelas kelas itu atau tahun ajarannya sudah Selesai
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, Murid $murid, Kelas $kelas, Semester $semester, array $data): PemeriksaanKesehatan
    {
        if (! self::boleh($pelaku, $kelas)) {
            throw new AuthorizationException('Pemeriksaan kesehatan diisi wali kelas, selama tahun ajarannya belum Selesai.');
        }

        $aturan = ['catatan' => ['nullable', 'string', 'max:255'], 'golongan_darah' => ['nullable', Rule::enum(GolonganDarah::class)]];
        $nama = ['catatan' => 'catatan', 'golongan_darah' => 'golongan darah'];

        foreach (PemeriksaanKesehatan::BAGIAN as $kolom => $label) {
            $aturan[$kolom] = ['required', Rule::enum(KondisiKesehatan::class)];
            $nama[$kolom] = mb_strtolower($label);
        }

        $sah = Validator::make($data, $aturan, ['required' => 'Pilih keadaan :attribute.'], $nama)->validate();

        $ditempatkan = $semester->tahun_ajaran_id === $kelas->tahun_ajaran_id
            && PenempatanKelas::query()->where('murid_id', $murid->id)->where('kelas_id', $kelas->id)
                ->bertumpuk($semester->tanggal_mulai, $semester->tanggal_selesai)->exists();

        if (! $ditempatkan) {
            throw ValidationException::withMessages(['murid_id' => "{$murid->nama_lengkap} tidak berada di kelas {$kelas->nama} pada semester itu."]);
        }

        return DB::transaction(function () use ($pelaku, $murid, $kelas, $semester, $sah): PemeriksaanKesehatan {
            $catatan = PemeriksaanKesehatan::query()->updateOrCreate(
                ['murid_id' => $murid->id, 'semester_id' => $semester->id],
                [
                    ...array_intersect_key($sah, PemeriksaanKesehatan::BAGIAN),
                    'catatan' => filled($sah['catatan'] ?? null) ? trim((string) $sah['catatan']) : null,
                    'kelas_id' => $kelas->id,
                    'diperiksa_oleh' => $pelaku->id,
                ],
            );

            if (filled($sah['golongan_darah'] ?? null)) {
                $murid->fill(['golongan_darah' => $sah['golongan_darah']])->save();
            }

            $this->catat->handle(AksiLog::Ubah, "mengisi pemeriksaan kesehatan {$murid->nama_lengkap} semester {$semester->jenis->label()}", $catatan, pelaku: $pelaku);

            return $catatan;
        });
    }
}
