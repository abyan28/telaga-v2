<?php

namespace App\Actions\Kesiswaan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\PenugasanGuru;
use App\Models\Sistem\Akun;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Menambah atau mengubah penugasan guru di satu kelas (alur 4): wali kelas (satu orang pada satu tanggal)
 * atau guru pendamping (boleh lebih dari satu). Kelas tidak dapat diganti setelah penugasan dibuat. Satu guru pendamping
 * per kelas dapat ditandai Guru Qiraati, dan ia tidak bertugas di kelas lain pada tahun ajaran itu (alur 9).
 */
class SimpanPenugasanGuru
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menyimpan penugasan dari isian (kunci: kelas_id, akun_id, jenis, guru_qiraati, tanggal_mulai, tanggal_selesai).
     * Pada perubahan, `kelas_id` diabaikan. Tanggal selesai boleh kosong (masih berlaku).
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, array $data, ?PenugasanGuru $penugasan = null): PenugasanGuru
    {
        Gate::forUser($pelaku)->authorize('akademik.kelola');

        $isian = Validator::make($data, [
            'kelas_id' => [$penugasan === null ? 'required' : 'nullable', 'integer', Rule::exists('kelas', 'id')],
            'akun_id' => ['required', 'integer', Rule::exists('akun', 'id')],
            'jenis' => ['required', Rule::enum(JenisPenugasan::class)],
            'guru_qiraati' => ['nullable', 'boolean'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
        ], [
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ], [
            'kelas_id' => 'Kelas',
            'akun_id' => 'Guru',
            'jenis' => 'Jenis penugasan',
            'tanggal_mulai' => 'Tanggal mulai',
            'tanggal_selesai' => 'Tanggal selesai',
        ])->validate();

        return DB::transaction(function () use ($pelaku, $isian, $penugasan) {
            // Baris kelas dikunci agar dua penugasan yang dibuat bersamaan tidak sama-sama lolos pemeriksaan tumpang tindih.
            $kelas = Kelas::query()->with('tahunAjaran')->lockForUpdate()->findOrFail($penugasan->kelas_id ?? $isian['kelas_id']);

            if ($kelas->tahunAjaran->terkunci()) {
                throw ValidationException::withMessages(['kelas_id' => "Tahun ajaran {$kelas->tahunAjaran->nama} sudah Selesai dan datanya dikunci."]);
            }

            $guru = Akun::query()->findOrFail($isian['akun_id']);
            $jenis = JenisPenugasan::from($isian['jenis']);
            $mulai = Carbon::parse($isian['tanggal_mulai'])->startOfDay();
            $selesai = empty($isian['tanggal_selesai']) ? null : Carbon::parse($isian['tanggal_selesai'])->startOfDay();

            $this->periksaGuru($guru);
            $this->periksaTumpangTindih($kelas, $guru, $jenis, $mulai, $selesai, $penugasan);

            // Tanda yang tidak dikirim tidak berubah, tetapi gugur sendiri jika penugasannya bukan guru pendamping.
            $qiraati = array_key_exists('guru_qiraati', $isian)
                ? (bool) $isian['guru_qiraati']
                : $jenis === JenisPenugasan::GuruPendamping && (bool) $penugasan?->guru_qiraati;
            $this->periksaQiraati($kelas, $guru, $jenis, $qiraati, $mulai, $selesai, $penugasan);

            $nilai = [
                'akun_id' => $guru->id,
                'jenis' => $jenis,
                'guru_qiraati' => $qiraati,
                'tanggal_mulai' => $mulai,
                'tanggal_selesai' => $selesai,
            ];

            if ($penugasan === null) {
                $penugasan = PenugasanGuru::query()->create(['kelas_id' => $kelas->id, ...$nilai]);

                $this->catat->handle(
                    AksiLog::Tambah,
                    "menugaskan {$guru->nama} sebagai {$jenis->label()} kelas {$kelas->nama} ({$kelas->tahunAjaran->nama})",
                    $penugasan,
                    nilaiBaru: $this->rangkum($penugasan),
                    pelaku: $pelaku,
                );

                return $penugasan;
            }

            $lama = $this->rangkum($penugasan);
            $penugasan->update($nilai);
            [$nilaiLama, $nilaiBaru] = $this->catat->bandingkan($lama, $this->rangkum($penugasan));

            if ($nilaiLama !== [] || $nilaiBaru !== []) {
                $this->catat->handle(
                    AksiLog::Ubah,
                    "mengubah penugasan {$guru->nama} di kelas {$kelas->nama} ({$kelas->tahunAjaran->nama})",
                    $penugasan,
                    $nilaiLama,
                    $nilaiBaru,
                    pelaku: $pelaku,
                );
            }

            return $penugasan;
        });
    }

    /**
     * Penugasan hanya untuk akun guru yang aktif.
     */
    private function periksaGuru(Akun $guru): void
    {
        $adalahGuru = $guru->peran()->where('kode', PeranBawaan::Guru->value)->exists();

        if ($guru->status !== Akun::STATUS_AKTIF || ! $adalahGuru) {
            throw ValidationException::withMessages(['akun_id' => 'Pilih akun yang aktif dan berperan Guru.']);
        }
    }

    /**
     * Menolak wali kelas yang bertumpuk pada satu kelas, dan guru yang sama yang bertumpuk dua kali di kelas yang sama.
     * Tanggal selesai kosong berarti tanpa batas.
     */
    private function periksaTumpangTindih(Kelas $kelas, Akun $guru, JenisPenugasan $jenis, Carbon $mulai, ?Carbon $selesai, ?PenugasanGuru $diubah): void
    {
        $bertumpuk = fn (): Builder => PenugasanGuru::query()
            ->where('kelas_id', $kelas->id)
            ->when($diubah !== null, fn (Builder $q) => $q->whereKeyNot($diubah?->id))
            ->when($selesai !== null, fn (Builder $q) => $q->whereDate('tanggal_mulai', '<=', $selesai?->toDateString()))
            ->where(fn (Builder $q) => $q->whereNull('tanggal_selesai')->orWhereDate('tanggal_selesai', '>=', $mulai->toDateString()));

        if ($jenis === JenisPenugasan::WaliKelas && $bertumpuk()->where('jenis', JenisPenugasan::WaliKelas)->exists()) {
            throw ValidationException::withMessages(['jenis' => "Kelas {$kelas->nama} sudah punya wali kelas pada tanggal tersebut. Akhiri dulu penugasan wali kelas yang lama."]);
        }

        if ($bertumpuk()->where('akun_id', $guru->id)->exists()) {
            throw ValidationException::withMessages(['akun_id' => "{$guru->nama} sudah bertugas di kelas {$kelas->nama} pada tanggal tersebut."]);
        }
    }

    /**
     * Aturan Guru Qiraati (alur 9): hanya guru pendamping, satu per kelas pada satu tanggal, dan guru itu tidak
     * bertugas di kelas lain pada tahun ajaran yang sama. Berlaku juga saat guru yang sudah menjadi Guru Qiraati
     * hendak diberi penugasan di kelas lain.
     */
    private function periksaQiraati(Kelas $kelas, Akun $guru, JenisPenugasan $jenis, bool $qiraati, Carbon $mulai, ?Carbon $selesai, ?PenugasanGuru $diubah): void
    {
        $bertumpuk = fn (): Builder => PenugasanGuru::query()
            ->when($diubah !== null, fn (Builder $q) => $q->whereKeyNot($diubah?->id))
            ->when($selesai !== null, fn (Builder $q) => $q->whereDate('tanggal_mulai', '<=', $selesai?->toDateString()))
            ->where(fn (Builder $q) => $q->whereNull('tanggal_selesai')->orWhereDate('tanggal_selesai', '>=', $mulai->toDateString()));

        $kelasLain = fn (): Builder => $bertumpuk()->where('akun_id', $guru->id)->where('kelas_id', '!=', $kelas->id)
            ->whereHas('kelas', fn (Builder $q) => $q->where('tahun_ajaran_id', $kelas->tahun_ajaran_id));

        if ($qiraati) {
            if ($jenis !== JenisPenugasan::GuruPendamping) {
                throw ValidationException::withMessages(['guru_qiraati' => 'Guru Qiraati harus guru pendamping kelas.']);
            }

            if ($bertumpuk()->where('kelas_id', $kelas->id)->where('guru_qiraati', true)->exists()) {
                throw ValidationException::withMessages(['guru_qiraati' => "Kelas {$kelas->nama} sudah punya Guru Qiraati pada tanggal tersebut."]);
            }

            if ($kelasLain()->exists()) {
                throw ValidationException::withMessages(['guru_qiraati' => "{$guru->nama} bertugas di kelas lain pada tanggal tersebut. Guru Qiraati hanya mengajar di satu kelas."]);
            }

            return;
        }

        if ($kelasLain()->where('guru_qiraati', true)->exists()) {
            throw ValidationException::withMessages(['akun_id' => "{$guru->nama} adalah Guru Qiraati di kelas lain, jadi tidak dapat ditugaskan di kelas ini."]);
        }
    }

    /**
     * Isi penugasan sebagai kolom datar untuk log.
     *
     * @return array<string, string|int|bool|null>
     */
    private function rangkum(PenugasanGuru $penugasan): array
    {
        return [
            'akun_id' => $penugasan->akun_id,
            'jenis' => $penugasan->jenis->value,
            'guru_qiraati' => $penugasan->guru_qiraati,
            'tanggal_mulai' => $penugasan->tanggal_mulai->toDateString(),
            'tanggal_selesai' => $penugasan->tanggal_selesai?->toDateString(),
        ];
    }
}
