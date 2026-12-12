<?php

namespace App\Actions\Sistem;

use App\Enums\Kesiswaan\JenisKelamin;
use App\Enums\Kesiswaan\PendidikanOrangTua;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\FungsiPegawai;
use App\Enums\Sistem\StatusKepegawaian;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pegawai;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Menambah atau mengubah pegawai (alur 10, db pegawai). Pegawai boleh tanpa akun. Nama pegawai
 * yang terhubung ke akun juga menjadi nama akunnya, dan sakelar Wajib Absen (alur 10) ikut disimpan ke tabel `akun`.
 */
class SimpanPegawai
{
    /**
     * Isian yang wajib selain nama (Task 12.6). Pegawai tanpa akun juga wajib punya nomor HP dan Fungsi; pegawai berakun
     * memakai nomor HP akunnya.
     */
    private const WAJIB = ['jenis_kelamin', 'nik', 'tempat_lahir', 'tanggal_lahir', 'alamat', 'jabatan', 'status_kepegawaian', 'pendidikan_terakhir'];

    public function __construct(private CatatLog $catat, private AturWajibAbsen $wajibAbsen) {}

    /**
     * Menyimpan pegawai dari isian. `$sasaran` menentukan pekerjaannya:
     * - `Pegawai`: mengubah pegawai itu.
     * - `Akun`: melengkapi pegawai milik akun guru atau staf itu, dan membuatnya (dengan nama akun) bila belum ada.
     * - `null`: menambah pegawai baru tanpa akun.
     * Isian yang tidak dikirim tetap memakai nilai yang tersimpan, dan teks kosong menjadi null. Perubahan dicatat di
     * log hanya jika ada yang berubah.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, Pegawai|Akun|null $sasaran, array $data): Pegawai
    {
        $pegawai = $this->cari($pelaku, $sasaran);
        $akun = $sasaran instanceof Akun ? $sasaran : $pegawai?->akun;

        $baku = $this->bakukan($data, $akun !== null);

        // Fungsi akun Guru atau Kepala RA dibaca dari perannya, jadi yang tersimpan tidak ditimpa.
        if (Pegawai::akunSelaluGuru($akun)) {
            unset($baku['fungsi']);
        }
        $isian = array_merge($pegawai?->ringkasan() ?? ['nama' => $akun?->nama], $baku);

        $sah = Validator::make($isian, $this->aturan($pegawai, $akun !== null, $baku), $this->pesan(), $this->namaIsian())->validate();

        // Kolom fungsi tidak boleh null. Isian kosong berarti memakai yang tersimpan atau bawaan.
        if (($sah['fungsi'] ?? null) === null) {
            unset($sah['fungsi']);
        }

        return DB::transaction(function () use ($pelaku, $pegawai, $akun, $sah, $data) {
            // Akun tanpa peran staf (wali atau calon wali) tidak punya menu Absen Saya, jadi tidak pernah wajib absen.
            if ($akun !== null && array_key_exists('wajib_absen', $data) && $akun->loadMissing('peran')->punyaPeranStaf()) {
                $this->wajibAbsen->handle($akun, (bool) $data['wajib_absen'], $pelaku);
            }

            if ($pegawai === null) {
                return $this->tambah($pelaku, $akun, $sah);
            }

            return $this->ubah($pelaku, $pegawai, $sah);
        });
    }

    /**
     * Pegawai yang dikerjakan (null bila baru dibuat), sambil memeriksa izin pelaku dan akun yang boleh dihubungkan.
     */
    private function cari(Akun $pelaku, Pegawai|Akun|null $sasaran): ?Pegawai
    {
        $gerbang = Gate::forUser($pelaku);

        if ($sasaran instanceof Pegawai) {
            $gerbang->authorize('update', $sasaran);

            return $sasaran->loadMissing('akun');
        }

        if ($sasaran instanceof Akun) {
            $gerbang->authorize('lengkapiProfil', [Pegawai::class, $sasaran]);

            return Pegawai::query()->where('akun_id', $sasaran->id)->first();
        }

        $gerbang->authorize('create', Pegawai::class);

        return null;
    }

    /**
     * Membuat pegawai baru dan mencatatnya.
     *
     * @param  array<string, mixed>  $sah
     */
    private function tambah(Akun $pelaku, ?Akun $akun, array $sah): Pegawai
    {
        $pegawai = Pegawai::query()->create(['akun_id' => $akun?->id] + $sah);

        if ($akun !== null && $akun->nama !== $pegawai->nama) {
            $akun->forceFill(['nama' => $pegawai->nama])->save();
        }

        $this->catat->handle(
            AksiLog::Tambah,
            "menambah pegawai {$pegawai->nama}",
            $pegawai,
            nilaiBaru: array_filter($pegawai->ringkasan(), fn ($nilai) => $nilai !== null),
            pelaku: $pelaku,
        );

        return $pegawai;
    }

    /**
     * Mengubah pegawai yang ada. Nama baru ikut ke akun yang terhubung.
     *
     * @param  array<string, mixed>  $sah
     */
    private function ubah(Akun $pelaku, Pegawai $pegawai, array $sah): Pegawai
    {
        $lama = $pegawai->ringkasan();
        $pegawai->fill($sah)->save();

        if ($pegawai->akun !== null && $pegawai->akun->nama !== $pegawai->nama) {
            $pegawai->akun->forceFill(['nama' => $pegawai->nama])->save();
        }

        [$nilaiLama, $nilaiBaru] = $this->catat->bandingkan($lama, $pegawai->ringkasan());

        if ($nilaiLama !== [] || $nilaiBaru !== []) {
            $this->catat->handle(AksiLog::Ubah, "mengubah pegawai {$pegawai->nama}", $pegawai, $nilaiLama, $nilaiBaru, pelaku: $pelaku);
        }

        return $pegawai;
    }

    /**
     * Aturan isian. Nama selalu wajib, begitu juga Fungsi untuk pegawai tanpa akun. Isian wajib lain diperiksa saat
     * pegawai dibuat, dan saat diubah hanya untuk isian yang dikirim, sehingga tidak dapat dikosongkan. NIK harus
     * 16 angka dan belum dipakai pegawai lain. NUPTK harus 16 angka jika diisi.
     *
     * @param  array<string, mixed>  $dikirim  isian baru yang sudah dibakukan
     * @return array<string, list<mixed>>
     */
    private function aturan(?Pegawai $pegawai, bool $punyaAkun, array $dikirim): array
    {
        $aturan = [
            'nama' => ['required', 'string', 'max:100'],
            'no_hp' => AturanIsianAkun::noHp(),
            'jabatan' => ['nullable', 'string', 'max:100'],
            'fungsi' => [Rule::requiredIf(! $punyaAkun), 'nullable', Rule::enum(FungsiPegawai::class)],
            'gelar' => ['nullable', 'string', 'max:50'],
            'nik' => ['nullable', 'string', 'regex:/^[0-9]{16}$/', Rule::unique('pegawai', 'nik')->ignore($pegawai?->id)],
            'nuptk' => ['nullable', 'string', 'regex:/^[0-9]{16}$/'],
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

        foreach ([...self::WAJIB, ...($punyaAkun ? [] : ['no_hp'])] as $kolom) {
            if ($pegawai === null || array_key_exists($kolom, $dikirim)) {
                $aturan[$kolom] = ['required', ...array_values(array_filter($aturan[$kolom], fn (mixed $satu): bool => $satu !== 'nullable'))];
            }
        }

        return $aturan;
    }

    /**
     * Pesan khusus.
     *
     * @return array<string, string>
     */
    private function pesan(): array
    {
        return [
            'nama.required' => 'Nama pegawai wajib diisi.',
            'nik.regex' => 'NIK harus 16 angka.',
            'nik.unique' => 'NIK ini sudah dipakai pegawai lain.',
            'nuptk.regex' => 'NUPTK harus 16 angka.',
            'fungsi.required' => 'Pilih fungsi pegawai.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh di masa depan.',
        ] + AturanIsianAkun::pesanNoHp();
    }

    /**
     * Nama isian di pesan kesalahan.
     *
     * @return array<string, string>
     */
    private function namaIsian(): array
    {
        return [
            'nama' => 'nama',
            'no_hp' => 'nomor HP',
            'jabatan' => 'jabatan',
            'fungsi' => 'fungsi',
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
     * Membakukan isian mentah: hanya kolom pegawai, teks dipangkas, dan teks kosong menjadi null. Pegawai yang punya
     * akun tidak menyimpan nomor HP sendiri, karena nomor HP-nya diubah di Manajemen Akun.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function bakukan(array $data, bool $punyaAkun): array
    {
        $hasil = [];

        foreach (Pegawai::KOLOM_ISIAN as $kolom) {
            if (! array_key_exists($kolom, $data) || ($punyaAkun && $kolom === 'no_hp')) {
                continue;
            }

            $nilai = is_string($data[$kolom]) ? trim($data[$kolom]) : $data[$kolom];
            $hasil[$kolom] = $nilai === '' ? null : $nilai;
        }

        return $hasil;
    }
}
