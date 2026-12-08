<?php

namespace App\Actions\Sistem;

use App\Enums\Kesiswaan\JenisKelamin;
use App\Enums\Kesiswaan\PendidikanOrangTua;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\StatusKepegawaian;
use App\Models\Sistem\Akun;
use App\Models\Sistem\ProfilPegawai;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Membuat atau mengubah profil pegawai satu akun guru atau staf (alur 10, db profil_pegawai). Semua isian tidak wajib.
 * Profil dibuat saat pertama kali disimpan, dan akun yang hanya berperan Wali ditolak. Sakelar Wajib Absen (alur 10)
 * ikut disimpan di sini, ke tabel `akun`.
 */
class SimpanProfilPegawai
{
    public function __construct(private CatatLog $catat, private AturWajibAbsen $wajibAbsen) {}

    /**
     * Menyimpan profil dari isian. Isian yang tidak dikirim tetap memakai nilai yang tersimpan, dan teks kosong
     * menjadi null. Perubahan dicatat di log hanya jika ada yang berubah.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, Akun $pemilik, array $data): ProfilPegawai
    {
        Gate::forUser($pelaku)->authorize('simpan', [ProfilPegawai::class, $pemilik]);

        $profil = ProfilPegawai::query()->where('akun_id', $pemilik->id)->first();
        $isian = array_merge($profil?->ringkasan() ?? [], $this->bakukan($data));

        $sah = Validator::make($isian, $this->aturan($profil), $this->pesan(), $this->namaIsian())->validate();

        return DB::transaction(function () use ($pelaku, $pemilik, $profil, $sah, $data) {
            if (array_key_exists('wajib_absen', $data)) {
                $this->wajibAbsen->handle($pemilik, (bool) $data['wajib_absen'], $pelaku);
            }

            if ($profil === null) {
                $profil = ProfilPegawai::query()->create(['akun_id' => $pemilik->id] + $sah);
                $this->catat->handle(
                    AksiLog::Tambah,
                    "membuat profil pegawai {$pemilik->nama}",
                    $profil,
                    nilaiBaru: array_filter($profil->ringkasan(), fn ($nilai) => $nilai !== null),
                    pelaku: $pelaku,
                );

                return $profil;
            }

            $lama = $profil->ringkasan();
            $profil->fill($sah)->save();
            [$nilaiLama, $nilaiBaru] = $this->catat->bandingkan($lama, $profil->ringkasan());

            if ($nilaiLama !== [] || $nilaiBaru !== []) {
                $this->catat->handle(AksiLog::Ubah, "mengubah profil pegawai {$pemilik->nama}", $profil, $nilaiLama, $nilaiBaru, pelaku: $pelaku);
            }

            return $profil;
        });
    }

    /**
     * Aturan isian. NIK harus 16 angka dan belum dipakai profil lain. NUPTK hanya angka. Format NIK dan NUPTK
     * hanya diperiksa jika diisi.
     *
     * @return array<string, list<mixed>>
     */
    private function aturan(?ProfilPegawai $profil): array
    {
        return [
            'nip' => ['nullable', 'string', 'max:30'],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'gelar' => ['nullable', 'string', 'max:50'],
            'nik' => ['nullable', 'string', 'regex:/^[0-9]{16}$/', Rule::unique('profil_pegawai', 'nik')->ignore($profil?->id)],
            'nuptk' => ['nullable', 'string', 'regex:/^[0-9]{1,20}$/'],
            'jenis_kelamin' => ['nullable', Rule::enum(JenisKelamin::class)],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date', 'before_or_equal:today'],
            'pendidikan_terakhir' => ['nullable', Rule::enum(PendidikanOrangTua::class)],
            'jurusan' => ['nullable', 'string', 'max:100'],
            'status_kepegawaian' => ['nullable', Rule::enum(StatusKepegawaian::class)],
            'mulai_mengajar' => ['nullable', 'date'],
            'sertifikasi_pendidik' => ['nullable', 'boolean'],
            'alamat' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Pesan khusus.
     *
     * @return array<string, string>
     */
    private function pesan(): array
    {
        return [
            'nik.regex' => 'NIK harus 16 angka.',
            'nik.unique' => 'NIK ini sudah dipakai pegawai lain.',
            'nuptk.regex' => 'NUPTK hanya boleh berisi angka.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh di masa depan.',
        ];
    }

    /**
     * Nama isian di pesan kesalahan.
     *
     * @return array<string, string>
     */
    private function namaIsian(): array
    {
        return [
            'nip' => 'NIP',
            'jabatan' => 'jabatan',
            'gelar' => 'gelar',
            'nik' => 'NIK',
            'nuptk' => 'NUPTK',
            'jenis_kelamin' => 'jenis kelamin',
            'tempat_lahir' => 'tempat lahir',
            'tanggal_lahir' => 'tanggal lahir',
            'pendidikan_terakhir' => 'pendidikan terakhir',
            'jurusan' => 'jurusan',
            'status_kepegawaian' => 'status kepegawaian',
            'mulai_mengajar' => 'mulai mengajar',
            'sertifikasi_pendidik' => 'sertifikasi pendidik',
            'alamat' => 'alamat',
        ];
    }

    /**
     * Membakukan isian mentah: hanya kolom profil, teks dipangkas, dan teks kosong menjadi null.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function bakukan(array $data): array
    {
        $hasil = [];

        foreach (ProfilPegawai::KOLOM_ISIAN as $kolom) {
            if (! array_key_exists($kolom, $data)) {
                continue;
            }

            $nilai = is_string($data[$kolom]) ? trim($data[$kolom]) : $data[$kolom];
            $hasil[$kolom] = $nilai === '' ? null : $nilai;
        }

        return $hasil;
    }
}
