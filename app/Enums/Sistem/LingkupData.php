<?php

namespace App\Enums\Sistem;

/**
 * Jangkauan data yang boleh disentuh akun untuk satu tindakan (alur 1, Batas data).
 */
enum LingkupData: string
{
    /** Semua murid, dari izin semua kelas. */
    case Semua = 'semua';

    /** Hanya murid di kelas yang ditugaskan ke akun itu. */
    case Kelas = 'kelas';
}
