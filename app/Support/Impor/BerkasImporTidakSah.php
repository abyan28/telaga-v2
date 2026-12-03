<?php

namespace App\Support\Impor;

use RuntimeException;

/**
 * Berkas impor tidak dapat dipakai sama sekali (bukan .xlsx, rusak, terlalu besar, atau bukan template).
 * Pesannya ditampilkan apa adanya kepada pengguna.
 */
class BerkasImporTidakSah extends RuntimeException {}
