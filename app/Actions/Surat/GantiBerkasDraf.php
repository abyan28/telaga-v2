<?php

namespace App\Actions\Surat;

use App\Enums\Surat\StatusSurat;
use App\Models\Sistem\Akun;
use App\Models\Surat\Surat;
use App\Support\Surat\BerkasWord;
use App\Support\Surat\DataIsianSurat;
use App\Support\Surat\PenandaSurat;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Mengganti berkas Word surat Draf dengan hasil suntingan Operator (alur 11, Pembuatan). Izin `surat.kelola`. Berkas baru
 * diperiksa seperti template, lalu penanda datanya diisi lagi.
 */
class GantiBerkasDraf
{
    public function __construct(private BerkasWord $word, private DataIsianSurat $isian) {}

    /**
     * Mengganti berkas Draf. Berkas lama dihapus setelah berkas baru pasti tercatat.
     */
    public function handle(Akun $pelaku, Surat $surat, UploadedFile $berkas): Surat
    {
        Gate::forUser($pelaku)->authorize('surat.kelola');

        $surat->loadMissing(['jenis', 'murid', 'pegawai']);
        $isi = $this->word->bacaUnggahan($berkas);
        $penanda = $this->word->penanda($isi);
        if (($pesan = PenandaSurat::salah($penanda, $surat->jenis->sumber_data)) !== null) {
            throw ValidationException::withMessages(['berkas' => $pesan]);
        }
        $lokasi = $this->word->simpan($this->word->isi($isi, $this->isian->saatDraf($surat->murid, $surat->pegawai)), 'draf');

        try {
            return DB::transaction(function () use ($surat, $lokasi, $penanda): Surat {
                $surat = Surat::query()->lockForUpdate()->findOrFail($surat->id);
                if ($surat->status !== StatusSurat::Draf) {
                    throw ValidationException::withMessages(['berkas' => 'Berkas hanya dapat diganti selama surat masih Draf.']);
                }
                $lama = $surat->berkas;
                $surat->update(['berkas' => $lokasi, 'penanda' => $penanda]);
                DB::afterCommit(fn () => $this->word->hapus($lama));

                return $surat;
            });
        } catch (Throwable $e) {
            $this->word->hapus($lokasi);

            throw $e;
        }
    }
}
