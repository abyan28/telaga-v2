<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Tindakan melanggar aturan bisnis/keamanan (mis. menaikkan role sendiri). Pesan aman ditampilkan ke pengguna.
 */
class AturanDilanggar extends RuntimeException {}
