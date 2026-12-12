<?php

namespace App\Actions\Ppdb;

use App\Actions\Sistem\AturanIsianAkun;
use App\Actions\Sistem\CatatLog;
use App\Actions\Sistem\KirimTautanAktivasi;
use App\Actions\Sistem\KirimTautanAktivasiUlang;
use App\Actions\Sistem\UsernameAkun;
use App\Enums\Ppdb\JenisPendaftaran;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use App\Notifications\Ppdb\PendaftaranDibuatSekolah;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Operator membuat pendaftaran dari panel staf (alur 5; spec 4.4): PPDB atas nama orang tua yang datang ke sekolah,
 * murid pindahan, atau pendaftaran peralihan. Akun pendaftar disiapkan dari email orang tua, satu email satu akun.
 * Formulirnya lalu diisi Operator atau dilengkapi wali sendiri.
 */
class BuatPendaftaranSekolah
{
    public function __construct(
        private CatatLog $catat,
        private BuatTagihanPendaftaran $biayaPendaftaran,
        private KirimTautanAktivasi $kirimAktivasi,
        private KirimTautanAktivasiUlang $aktivasiUlang,
    ) {}

    /**
     * Membuat pendaftaran Draf dari isian: `jenis`, `nama_wali`, `email`, `no_hp`, `nama_lengkap`, `tanggal_lahir`,
     * `periode_ppdb_id` (peralihan), `tingkat_id` dan `jatuh_tempo_penerimaan` (pindahan). Pindahan dan peralihan hanya
     * jika kuota belum penuh (periode dikunci). Peralihan langsung menahan kursi dan ditagih biaya pendaftaran tanpa
     * kabar tagihan baru (Keputusan 2).
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, array $data): Pendaftaran
    {
        Gate::forUser($pelaku)->authorize('ppdb.daftarkan');

        $isian = $this->periksaIsian($data);
        $jenis = JenisPendaftaran::from($isian['jenis']);

        return DB::transaction(function () use ($pelaku, $isian, $jenis): Pendaftaran {
            $periode = PeriodePpdb::query()->with('tahunAjaran')->lockForUpdate()->findOrFail($this->periode($jenis, $isian)->id);
            $lahir = filled($isian['tanggal_lahir'] ?? null) ? Carbon::parse($isian['tanggal_lahir'])->startOfDay() : null;
            $tingkat = $this->tingkat($jenis, $isian, $periode->tahunAjaran, $lahir);

            if ($jenis !== JenisPendaftaran::Ppdb && $periode->kuotaPenuh()) {
                throw ValidationException::withMessages(['jenis' => "Kuota {$periode->nama()} sudah penuh. Naikkan kuota periode lebih dulu; {$jenis->label()} tidak punya daftar tunggu."]);
            }

            [$akun, $baru] = $this->siapkanAkun($pelaku, $isian['nama_wali'], $isian['email'], $isian['no_hp']);

            $pendaftaran = Pendaftaran::query()->create([
                'periode_ppdb_id' => $periode->id,
                'akun_id' => $akun->id,
                'diisi_oleh_id' => $pelaku->id,
                'jenis' => $jenis,
                'tingkat_id' => $tingkat->id,
                'status' => StatusPendaftaran::Draf,
                'nama_lengkap' => trim($isian['nama_lengkap']),
                'tanggal_lahir' => $lahir?->toDateString(),
                'data_formulir' => array_diff_key(AturanFormulirPpdb::isianAwalDariKakak($akun), array_flip(AturanFormulirPpdb::KOLOM_INTI)),
                'jatuh_tempo_penerimaan' => $jenis === JenisPendaftaran::Pindahan ? $isian['jatuh_tempo_penerimaan'] : null,
            ]);
            $pendaftaran->setRelation('periode', $periode);

            $this->catat->handle(
                AksiLog::PpdbBuat,
                "membuat pendaftaran {$jenis->label()} {$pendaftaran->nama_lengkap} untuk {$akun->nama} ({$akun->email})",
                $pendaftaran,
                nilaiBaru: array_filter([
                    'jenis' => $jenis->value,
                    'periode' => $periode->nama(),
                    'tingkat' => $tingkat->nama,
                    'tanggal_lahir' => $pendaftaran->tanggal_lahir?->toDateString(),
                    'jatuh_tempo_penerimaan' => $pendaftaran->jatuh_tempo_penerimaan?->toDateString(),
                    'akun' => $akun->email,
                ], fn (mixed $nilai): bool => $nilai !== null),
                pelaku: $pelaku,
            );

            if ($jenis === JenisPendaftaran::Peralihan) {
                $this->biayaPendaftaran->handle($pendaftaran, $pelaku, kabari: false);
            }

            $this->kabari($pelaku, $akun, $baru, $pendaftaran, $periode);

            return $pendaftaran;
        });
    }

    /**
     * Status periode yang boleh dipakai pindahan dan peralihan.
     *
     * @return list<StatusPeriodePpdb>
     */
    public static function statusPeriodeSekolah(): array
    {
        return [StatusPeriodePpdb::Dibuka, StatusPeriodePpdb::Ditutup];
    }

    /**
     * Periode pindahan: milik tahun ajaran yang sedang Aktif, berstatus Dibuka atau Ditutup. Null jika belum ada.
     */
    public static function periodePindahan(): ?PeriodePpdb
    {
        $periode = TahunAjaran::aktif()?->periodePpdb()->with('tahunAjaran')->first();

        return $periode !== null && in_array($periode->status, self::statusPeriodeSekolah(), true) ? $periode : null;
    }

    /**
     * Memeriksa format isian. Tanggal lahir, tingkat, dan jatuh tempo wajib untuk pindahan, periode wajib untuk
     * peralihan.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function periksaIsian(array $data): array
    {
        $data['email'] = mb_strtolower(trim((string) ($data['email'] ?? '')));

        return Validator::make($data, [
            'jenis' => ['required', Rule::enum(JenisPendaftaran::class)],
            'nama_wali' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'no_hp' => AturanIsianAkun::noHpWajib(),
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'required_if:jenis,'.JenisPendaftaran::Pindahan->value, 'date', 'before:today'],
            'periode_ppdb_id' => ['nullable', 'required_if:jenis,'.JenisPendaftaran::Peralihan->value, 'integer'],
            'tingkat_id' => ['nullable', 'required_if:jenis,'.JenisPendaftaran::Pindahan->value, 'integer'],
            'jatuh_tempo_penerimaan' => ['nullable', 'required_if:jenis,'.JenisPendaftaran::Pindahan->value, 'date', 'after_or_equal:today'],
        ], [
            'required_if' => ':attribute wajib diisi untuk pendaftaran ini.',
            'jatuh_tempo_penerimaan.after_or_equal' => 'Jatuh tempo biaya penerimaan paling awal hari ini.',
            'tanggal_lahir.before' => 'Tanggal lahir harus sebelum hari ini.',
        ] + AturanIsianAkun::pesanNoHp(), [
            'jenis' => 'Jenis', 'nama_wali' => 'Nama Orang Tua', 'email' => 'Email Orang Tua', 'no_hp' => 'Nomor HP Orang Tua', 'nama_lengkap' => 'Nama Lengkap Anak',
            'tanggal_lahir' => 'Tanggal Lahir', 'periode_ppdb_id' => 'Periode', 'tingkat_id' => 'Tingkat Tujuan',
            'jatuh_tempo_penerimaan' => 'Jatuh Tempo Biaya Penerimaan',
        ])->validate();
    }

    /**
     * Periode tujuan menurut jenis: PPDB memakai periode yang Dibuka, pindahan memakai periode tahun ajaran Aktif, dan
     * peralihan memakai periode yang dipilih (Dibuka atau Ditutup).
     *
     * @param  array<string, mixed>  $isian
     *
     * @throws ValidationException
     */
    private function periode(JenisPendaftaran $jenis, array $isian): PeriodePpdb
    {
        $periode = match ($jenis) {
            JenisPendaftaran::Ppdb => PeriodePpdb::dibuka(),
            JenisPendaftaran::Pindahan => self::periodePindahan(),
            JenisPendaftaran::Peralihan => PeriodePpdb::query()->find((int) $isian['periode_ppdb_id']),
        };

        return match (true) {
            $jenis === JenisPendaftaran::Ppdb && $periode === null => throw ValidationException::withMessages(['jenis' => 'Tidak ada periode PPDB yang Dibuka. Pendaftaran atas nama orang tua hanya saat periode Dibuka.']),
            $jenis === JenisPendaftaran::Pindahan && $periode === null => throw ValidationException::withMessages(['jenis' => 'Tahun ajaran Aktif belum punya periode PPDB yang Dibuka atau Ditutup. Buat periode berstatus Ditutup untuk mengisi kuota pindahan.']),
            $periode === null || ! in_array($periode->status, self::statusPeriodeSekolah(), true) => throw ValidationException::withMessages(['periode_ppdb_id' => 'Pilih periode yang Dibuka atau Ditutup.']),
            default => $periode,
        };
    }

    /**
     * Tingkat tujuan: pindahan memakai tingkat pilihan Operator dengan syarat usia dan batas Kelompok B (Keputusan 3),
     * jenis lain diusulkan dari usia.
     *
     * @param  array<string, mixed>  $isian
     *
     * @throws ValidationException
     */
    private function tingkat(JenisPendaftaran $jenis, array $isian, TahunAjaran $tahun, ?Carbon $lahir): Tingkat
    {
        if ($jenis !== JenisPendaftaran::Pindahan) {
            return SyaratUsiaPpdb::usulanTingkat($lahir, $tahun);
        }

        $tingkat = Tingkat::query()->find((int) $isian['tingkat_id']) ?? throw ValidationException::withMessages(['tingkat_id' => 'Pilih tingkat dari daftar.']);

        if ($lahir !== null && ! SyaratUsiaPpdb::memenuhi($lahir, $tahun)) {
            throw ValidationException::withMessages(['tanggal_lahir' => SyaratUsiaPpdb::kalimat($tahun)]);
        }

        AturanPindahan::periksaTingkat($tingkat, $tahun);

        return $tingkat;
    }

    /**
     * Akun pendaftar dari email: akun lama dipakai tanpa mengubah namanya (nomor HP hanya diisi bila masih kosong),
     * kecuali yang dinonaktifkan manual. Email baru membuat akun Belum aktif tanpa peran. Hasilnya akun dan penanda akun baru.
     *
     * @return array{0: Akun, 1: bool}
     *
     * @throws ValidationException
     */
    private function siapkanAkun(Akun $pelaku, string $nama, string $email, string $noHp): array
    {
        $akun = Akun::query()->where('email', $email)->lockForUpdate()->first();

        if ($akun !== null) {
            if ($akun->status === Akun::STATUS_NONAKTIF && $akun->nonaktif_karena === Akun::NONAKTIF_MANUAL) {
                throw ValidationException::withMessages(['email' => 'Akun dengan email ini dinonaktifkan oleh sekolah. Aktifkan kembali akunnya lebih dulu.']);
            }

            if (blank($akun->no_hp)) {
                $akun->fill(['no_hp' => $noHp])->save();
                $this->catat->handle(AksiLog::Ubah, "melengkapi nomor HP akun {$akun->nama}", $akun, nilaiLama: ['no_hp' => null], nilaiBaru: ['no_hp' => $noHp], pelaku: $pelaku);
            }

            return [$akun, false];
        }

        $akun = Akun::query()->create([
            'nama' => trim($nama),
            'email' => $email,
            'username' => app(UsernameAkun::class)->saran($email),
            'no_hp' => $noHp,
            'status' => Akun::STATUS_BELUM_AKTIF,
        ]);

        $this->catat->handle(
            AksiLog::Tambah,
            "menambah akun calon wali {$akun->nama} untuk pendaftaran yang dibuat sekolah",
            $akun,
            nilaiBaru: ['nama' => $akun->nama, 'email' => $akun->email, 'username' => $akun->username, 'no_hp' => $akun->no_hp],
            pelaku: $pelaku,
        );

        return [$akun, true];
    }

    /**
     * Kabar ke pemilik email (Keputusan 1): akun baru dan Belum aktif mendapat tautan aktivasi, nonaktif otomatis
     * tautan aktivasi ulang, dan akun Aktif email dan notifikasi pendaftaran yang dibuat sekolah.
     */
    private function kabari(Akun $pelaku, Akun $akun, bool $baru, Pendaftaran $pendaftaran, PeriodePpdb $periode): void
    {
        match (true) {
            $baru, $akun->status === Akun::STATUS_BELUM_AKTIF => $this->kirimAktivasi->handle($akun, $pelaku),
            $akun->nonaktifOtomatis() => $this->aktivasiUlang->handle($akun),
            default => $akun->notify(new PendaftaranDibuatSekolah($pendaftaran->id, $pendaftaran->nama_lengkap, $periode->nama(), $pendaftaran->jenis->label())),
        };
    }
}
