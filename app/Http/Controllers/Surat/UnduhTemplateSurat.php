<?php

namespace App\Http\Controllers\Surat;

use App\Enums\Surat\SumberDataSurat;
use App\Http\Controllers\Controller;
use App\Models\Surat\JenisSurat;
use App\Support\Surat\BerkasWord;
use App\Support\Surat\ContohTemplateSurat;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Unduhan template Word satu jenis surat dan contoh template per sumber data (alur 11). Untuk pengatur jenis surat
 * (`surat.atur`) dan pembuat surat (`surat.kelola`).
 */
class UnduhTemplateSurat extends Controller
{
    private const JENIS_WORD = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

    /**
     * Mengirim template jenis surat.
     */
    public function template(JenisSurat $jenisSurat, BerkasWord $word): Response
    {
        $this->izinkan();
        abort_if(blank($jenisSurat->template) || ! Storage::disk('local')->exists((string) $jenisSurat->template), 404);

        return response($word->baca((string) $jenisSurat->template), 200, $this->kepala('template-'.Str::slug($jenisSurat->kode).'.docx'));
    }

    /**
     * Mengirim contoh template untuk satu sumber data.
     */
    public function contoh(string $sumber, ContohTemplateSurat $contoh): Response
    {
        $this->izinkan();
        $sumberData = SumberDataSurat::tryFrom($sumber) ?? abort(404);

        return response($contoh->buat($sumberData), 200, $this->kepala('contoh-template-surat-'.$sumberData->value.'.docx'));
    }

    /**
     * Hanya pengatur jenis surat atau pembuat surat.
     */
    private function izinkan(): void
    {
        abort_unless(Gate::any(['surat.atur', 'surat.kelola']), 403);
    }

    /**
     * Kepala jawaban unduhan Word.
     *
     * @return array<string, string>
     */
    private function kepala(string $nama): array
    {
        return [
            'Content-Type' => self::JENIS_WORD,
            'Content-Disposition' => 'attachment; filename="'.$nama.'"',
            'X-Content-Type-Options' => 'nosniff',
        ];
    }
}
