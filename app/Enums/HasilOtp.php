<?php

namespace App\Enums;

enum HasilOtp: string
{
    case Valid = 'valid';
    case Salah = 'salah';
    case Kedaluwarsa = 'kedaluwarsa';
    case TerlaluBanyakPercobaan = 'terlalu_banyak_percobaan';
    case TidakAda = 'tidak_ada';
}
