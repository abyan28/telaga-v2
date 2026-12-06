<?php

namespace App\Actions\Kesiswaan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Sistem\Akun;
use App\Support\Ekspor\BukuEmisMurid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Ekspor EMIS murid (alur 4 dan 5, arsi 6; spec 5.4): berkas Excel dua lembar berisi murid menurut status dan kelas
 * yang dipilih, untuk membantu pengisian EMIS. Hanya pemegang `murid.ekspor`. Setiap ekspor dicatat di log beserta
 * saringannya, karena berkas memuat NIK dan data keluarga.
 */
class EksporEmisMurid
{
    /** Pilihan cakupan: murid Aktif saja, Aktif dan Calon, atau semua status. */
    public const CAKUPAN_AKTIF = 'aktif';

    public const CAKUPAN_AKTIF_CALON = 'aktif_calon';

    public const CAKUPAN_SEMUA = 'semua';

    /**
     * Nama cakupan untuk pilihan di jendela ekspor.
     *
     * @return array<string, string>
     */
    public static function pilihanCakupan(): array
    {
        return [
            self::CAKUPAN_AKTIF => 'Murid Aktif',
            self::CAKUPAN_AKTIF_CALON => 'Murid Aktif dan Calon',
            self::CAKUPAN_SEMUA => 'Semua murid (termasuk Lulus, Pindah, Keluar)',
        ];
    }

    /**
     * Membuat berkas dari isian `cakupan` (bawaan Aktif) dan `kelas_id` (kosong berarti semua kelas). Mengembalikan nama
     * berkas, isi .xlsx, dan jumlah murid. Ditolak jika tidak ada murid yang cocok.
     *
     * @param  array<string, mixed>  $data
     * @return array{berkas: string, isi: string, jumlah: int}
     */
    public function handle(Akun $pelaku, array $data = []): array
    {
        Gate::forUser($pelaku)->authorize('murid.ekspor');

        $isian = Validator::make($data, [
            'cakupan' => ['nullable', 'in:'.implode(',', array_keys(self::pilihanCakupan()))],
            'kelas_id' => ['nullable', 'integer'],
        ], [], ['cakupan' => 'Cakupan', 'kelas_id' => 'Kelas'])->validate();

        $cakupan = $isian['cakupan'] ?? self::CAKUPAN_AKTIF;
        $kelasId = filled($isian['kelas_id'] ?? null) ? (int) $isian['kelas_id'] : null;

        $murid = Murid::query()
            ->with(['penempatanHariIni.kelas.tingkat'])
            ->when($cakupan === self::CAKUPAN_AKTIF, fn (Builder $q) => $q->where('status', StatusMurid::Aktif))
            ->when($cakupan === self::CAKUPAN_AKTIF_CALON, fn (Builder $q) => $q->whereIn('status', [StatusMurid::Aktif, StatusMurid::Calon]))
            ->when($kelasId !== null, fn (Builder $q) => $q->whereIn('id', PenempatanKelas::query()->berlakuPada(now())->where('kelas_id', $kelasId)->select('murid_id')))
            ->orderBy('nama_lengkap')
            ->get();

        if ($murid->isEmpty()) {
            throw ValidationException::withMessages(['cakupan' => 'Tidak ada murid yang cocok dengan pilihan ini.']);
        }

        // Urut menurut kelas lalu nama, agar mudah dikerjakan per rombel seperti di EMIS.
        $murid = $murid->sortBy(fn (Murid $m): string => mb_strtolower(($m->penempatanHariIni->kelas->nama ?? '~').'|'.$m->nama_lengkap))->values();

        $buku = (new BukuEmisMurid)->susun($murid);
        $jalur = tempnam(sys_get_temp_dir(), 'emismurid');
        (new Xlsx($buku))->save($jalur);
        $isiBerkas = (string) file_get_contents($jalur);
        @unlink($jalur);
        $buku->disconnectWorksheets();

        app(CatatLog::class)->handle(
            AksiLog::Ekspor,
            "mengekspor data murid untuk EMIS ({$murid->count()} murid)",
            null,
            null,
            null,
            ['cakupan' => $cakupan, 'kelas_id' => $kelasId, 'jumlah' => $murid->count()],
            $pelaku,
        );

        return ['berkas' => 'ekspor-emis-murid-'.now()->format('Y-m-d').'.xlsx', 'isi' => $isiBerkas, 'jumlah' => $murid->count()];
    }
}
