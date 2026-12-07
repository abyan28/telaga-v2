<?php

namespace App\Actions\Rapor;

use App\Actions\Sistem\CatatLog;
use App\Enums\Rapor\StatusRapor;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Rapor\Rapor;
use App\Models\Sistem\Akun;
use App\Support\Pengaturan;
use App\Support\Rapor\AturanRapor;
use App\Support\Rapor\KelengkapanRapor;
use App\Support\Rapor\SusunIsiRapor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Kepala RA menyetujui rapor satu kelas sekaligus, dan rapor yang disetujui langsung Terbit (alur 9, Persetujuan dan
 * penerbitan; spec 7.4). Saat terbit, seluruh isi rapor disalin ke `isi_terbit`, sehingga perubahan data sumber
 * sesudahnya tidak mengubah rapor itu.
 *
 * Jika tanggal pembagian sudah tiba, wali langsung dikabari (KabariRaporTerbit, spec 7.7).
 *
 * Syarat (keputusan pemilik projek, 2026-12-07): hari ini sudah mencapai tanggal akhir hitung, tanggal pembagian rapor
 * dan penanda tangan Kepala RA sudah diatur, dan setiap rapor masih lengkap saat diperiksa ulang.
 */
class SetujuiRapor
{
    public function __construct(private CatatLog $catat, private Pengaturan $pengaturan, private SusunIsiRapor $susun, private KabariRaporTerbit $kabari) {}

    /**
     * Menyetujui dan menerbitkan rapor-rapor itu, lalu mengembalikan jumlahnya.
     *
     * @param  iterable<Rapor>  $daftar  rapor Diajukan dari satu kelas dan satu semester
     *
     * @throws AuthorizationException jika pelaku tidak memegang `rapor.setujui`
     * @throws ValidationException jika syarat penerbitan belum terpenuhi
     */
    public function handle(Akun $pelaku, iterable $daftar): int
    {
        $id = collect($daftar)->map(fn (Rapor $r): int => $r->id)->unique()->values()->all();

        if ($id === []) {
            throw ValidationException::withMessages(['rapor' => 'Tidak ada rapor yang dipilih untuk disetujui.']);
        }

        $jumlah = DB::transaction(function () use ($pelaku, $id): int {
            $rapor = Rapor::query()->with(['kelas.tahunAjaran', 'semester', 'murid'])->whereKey($id)->lockForUpdate()->get();
            $pertama = $rapor->first();

            if ($pertama === null || $rapor->pluck('kelas_id')->unique()->count() > 1 || $rapor->pluck('semester_id')->unique()->count() > 1 || $rapor->pluck('jenis')->unique()->count() > 1) {
                throw ValidationException::withMessages(['rapor' => 'Rapor yang disetujui sekaligus harus dari satu kelas dan satu semester.']);
            }

            AturanRapor::periksaMenyetujui($pelaku, $pertama->kelas);

            $bukanDiajukan = $rapor->reject(fn (Rapor $r): bool => $r->status === StatusRapor::Diajukan);

            if ($bukanDiajukan->isNotEmpty()) {
                throw ValidationException::withMessages(['rapor' => 'Hanya rapor berstatus Diajukan yang dapat disetujui: '.$bukanDiajukan->map(fn (Rapor $r): string => $r->murid->nama_lengkap)->implode(', ').'.']);
            }

            $this->periksaSyaratWaktu($pertama);

            $belumLengkap = $rapor->filter(fn (Rapor $r): bool => KelengkapanRapor::kekurangan($r) !== []);
            $pengaju = $pertama->jenis->pengaju();

            if ($belumLengkap->isNotEmpty()) {
                throw ValidationException::withMessages(['rapor' => "Rapor ini menjadi belum lengkap sejak diajukan, kembalikan ke {$pengaju}: ".$belumLengkap->map(fn (Rapor $r): string => $r->murid->nama_lengkap)->implode(', ').'.']);
            }

            $kelompok = (string) Str::uuid();

            foreach ($rapor as $r) {
                $r->update([
                    'status' => StatusRapor::Terbit,
                    'disetujui_oleh_id' => $pelaku->id,
                    'terbit_pada' => now(),
                    'isi_terbit' => $this->susun->dari($r),
                ]);
                $this->catat->handle(AksiLog::RaporTerbitkan, "menyetujui dan menerbitkan {$r->jenis->sebutan()} {$r->murid->nama_lengkap} kelas {$r->kelas->nama} semester {$r->semester->jenis->label()}", $r, nilaiLama: ['status' => StatusRapor::Diajukan->value], nilaiBaru: ['status' => StatusRapor::Terbit->value, 'versi' => $r->versi], pelaku: $pelaku, kodeKelompok: $kelompok);
            }

            return $rapor->count();
        });

        // Terbit sesudah tanggal pembagian langsung dikabarkan. Kegagalannya tidak membatalkan penerbitan (alur 9),
        // dan tugas harian mencoba lagi.
        try {
            $this->kabari->handle($id);
        } catch (Throwable $galat) {
            report($galat);
        }

        return $jumlah;
    }

    /**
     * Tanggal akhir hitung sudah tercapai, tanggal pembagian rapor sudah diatur, dan penanda tangan Kepala RA ada.
     *
     * @throws ValidationException
     */
    private function periksaSyaratWaktu(Rapor $rapor): void
    {
        $semester = $rapor->semester;
        $akhirHitung = AturanRapor::akhirHitung($semester);

        if (today()->lt($akhirHitung)) {
            throw ValidationException::withMessages(['rapor' => 'Rapor semester ini baru dapat disetujui mulai '.$akhirHitung->format('d/m/Y').' (tanggal akhir hitung), agar kehadirannya sudah lengkap.']);
        }

        if ($semester->tanggal_pembagian_rapor === null) {
            throw ValidationException::withMessages(['rapor' => 'Tanggal pembagian rapor semester ini belum diatur di halaman Jadwal Rapor.']);
        }

        $penandaTangan = $this->pengaturan->ambil(KunciPengaturan::AkunPenandaTanganId);

        if (! is_numeric($penandaTangan) || ! Akun::query()->whereKey((int) $penandaTangan)->exists()) {
            throw ValidationException::withMessages(['rapor' => 'Penanda tangan Kepala RA belum diatur di Pengaturan.']);
        }
    }
}
