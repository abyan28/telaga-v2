<?php

namespace App\Actions\Rapor;

use App\Actions\Sistem\CatatLog;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Rapor\JenisRapor;
use App\Enums\Rapor\StatusRapor;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Kesiswaan\Semester;
use App\Models\Rapor\Rapor;
use App\Models\Sistem\Akun;
use App\Support\Pengaturan;
use App\Support\Rapor\AturanRapor;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Membuat draf rapor satu semester untuk murid sebuah kelas (alur 9, Penyusunan; Murid pindah kelas, pindah sekolah,
 * atau keluar). Kelas murid ditentukan oleh penempatannya pada tanggal akhir hitung: murid yang pindah kelas mengikuti
 * kelas pada tanggal itu, dan murid yang sudah pindah sekolah atau keluar sebelum tanggal itu tidak dibuatkan rapor.
 * Aman dipanggil berulang. Rapor hafalan dibuat dengan cara yang sama oleh Guru Qiraati kelas itu.
 */
class BuatDrafRapor
{
    public function __construct(private CatatLog $catat, private Pengaturan $pengaturan) {}

    /**
     * Membuat draf yang belum ada. Draf (atau rapor Dikembalikan) murid yang kini berada di kelas ini pada tanggal akhir
     * hitung, tetapi tercatat di kelas lain, dipindahkan ke kelas ini beserta isinya. Mengembalikan jumlah draf baru.
     */
    public function handle(Akun $pelaku, Kelas $kelas, Semester $semester, JenisRapor $jenis = JenisRapor::Utama): int
    {
        AturanRapor::periksaMengisi($pelaku, $kelas, $semester, $jenis);

        return DB::transaction(function () use ($pelaku, $kelas, $semester, $jenis): int {
            $dibuat = 0;
            $dipindah = 0;
            $refleksi = $jenis === JenisRapor::Utama ? $this->pengaturan->ambil(KunciPengaturan::RefleksiGuruBawaan) : null;

            $daftarMurid = self::muridKelas($kelas, $semester);
            // Versi terbaru setiap murid, dikunci sekaligus dalam satu kueri.
            $terbaru = Rapor::query()->jenis($jenis)->whereIn('murid_id', $daftarMurid->modelKeys())->where('semester_id', $semester->id)
                ->orderByDesc('versi')->lockForUpdate()->get()->unique('murid_id')->keyBy('murid_id');

            foreach ($daftarMurid as $murid) {
                $ada = $terbaru->get($murid->id);

                if ($ada === null) {
                    Rapor::query()->create([
                        'murid_id' => $murid->id,
                        'semester_id' => $semester->id,
                        'kelas_id' => $kelas->id,
                        'jenis' => $jenis,
                        'versi' => 1,
                        'status' => StatusRapor::Draf,
                        'refleksi_guru' => is_string($refleksi) && $refleksi !== '' ? $refleksi : null,
                    ]);
                    $dibuat++;
                } elseif ($ada->kelas_id !== $kelas->id && $ada->dapatDiubah()) {
                    $ada->update(['kelas_id' => $kelas->id]);
                    $dipindah++;
                }
            }

            if ($dibuat > 0 || $dipindah > 0) {
                $this->catat->handle(
                    AksiLog::RaporBuatDraf,
                    "membuat {$dibuat} draf {$jenis->sebutan()} kelas {$kelas->nama} semester {$semester->jenis->label()}".($dipindah > 0 ? " dan memindahkan {$dipindah} draf ke kelas ini" : ''),
                    $kelas,
                    nilaiBaru: ['semester_id' => $semester->id, 'jenis' => $jenis->value, 'dibuat' => $dibuat, 'dipindah' => $dipindah],
                    pelaku: $pelaku,
                );
            }

            return $dibuat;
        });
    }

    /**
     * Murid yang ditempatkan di kelas pada tanggal akhir hitung semester, urut nama. Murid yang masih Calon tidak ikut.
     *
     * @return Collection<int, Murid>
     */
    public static function muridKelas(Kelas $kelas, Semester $semester): Collection
    {
        $ids = PenempatanKelas::query()
            ->where('kelas_id', $kelas->id)
            ->berlakuPada(AturanRapor::akhirHitung($semester))
            ->pluck('murid_id');

        return Murid::query()->whereIn('id', $ids)->where('status', '!=', StatusMurid::Calon)->orderBy('nama_lengkap')->get();
    }
}
