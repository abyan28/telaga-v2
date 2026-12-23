<?php

namespace App\Http\Controllers\Surat;

use App\Enums\Surat\StatusSurat;
use App\Http\Controllers\Controller;
use App\Models\Surat\Surat;
use App\Support\Surat\BerkasWord;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Unduhan berkas Word satu surat (alur 11, Unduhan dan arsip): Draf dari berkas Draf, surat Terbit dan Dibatalkan dari
 * berkas terbitnya.
 */
class UnduhSurat extends Controller
{
    /**
     * Mengirim berkas Word surat.
     */
    public function word(Surat $surat, BerkasWord $word): Response
    {
        Gate::authorize('view', $surat);

        $lokasi = $surat->status === StatusSurat::Draf ? $surat->berkas : ($surat->berkas_terbit ?? $surat->berkas);
        abort_unless(Storage::disk('local')->exists($lokasi), 404);

        return response($word->baca($lokasi), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => 'attachment; filename="'.$this->namaBerkas($surat).'.docx"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Nama berkas tanpa garis miring, karena nomor surat memakainya.
     */
    private function namaBerkas(Surat $surat): string
    {
        return $surat->nomor === null ? 'draf-surat-'.$surat->id : 'surat-'.Str::of($surat->nomor)->replace(['/', '\\', '"'], '-')->value();
    }
}
