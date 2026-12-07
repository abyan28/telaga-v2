<?php

namespace App\Actions\Rapor;

use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Semester;
use App\Models\Rapor\KokurikulerKelas;
use App\Models\Sistem\Akun;
use App\Support\Rapor\AturanRapor;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Menyalin uraian kokurikuler dari kelas atau semester lain ke kelas dan semester tujuan (alur 9, Penyusunan). Yang
 * menyalin harus mengampu kelas tujuan, dan boleh membaca uraian sumber yang kelasnya pernah atau sedang diampunya atau
 * yang boleh dilihatnya lewat `rapor.lihat`.
 */
class SalinKokurikulerKelas
{
    public function __construct(private SimpanKokurikulerKelas $simpan) {}

    /**
     * Menyalin uraian sumber ke tujuan, menimpa uraian tujuan yang sudah ada.
     */
    public function handle(Akun $pelaku, KokurikulerKelas $sumber, Kelas $kelasTujuan, Semester $semesterTujuan): KokurikulerKelas
    {
        $sumber->loadMissing('kelas');

        if (! AturanRapor::bolehMelihat($pelaku, $sumber->kelas)) {
            throw new AuthorizationException('Anda tidak boleh membaca uraian kokurikuler kelas itu.');
        }

        return $this->simpan->handle($pelaku, $kelasTujuan, $semesterTujuan, $sumber->uraian);
    }
}
