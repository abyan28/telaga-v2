<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Sistem\AksiLog;
use App\Models\Keuangan\KeringananTagihan;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use App\Support\Rupiah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Keringanan satu tagihan (alur 6): mengubah nominal tagihan Belum dibayar atau Sebagian menjadi lebih kecil, tidak di
 * bawah yang sudah dibayar (spec 3.1 Keputusan 2, spec 11.14). Jika sama dengan yang sudah dibayar, tagihan Lunas.
 * Alasan wajib, nilai lama serta nilai baru dicatat di log, dan tindakannya dicatat di `keringanan_tagihan` untuk Rekap
 * Keringanan.
 */
class BeriKeringanan
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menurunkan nominal tagihan ke `$nominalBaru` (minimal Rp1, lebih kecil dari nominal sekarang).
     */
    public function handle(Akun $pelaku, Tagihan $tagihan, mixed $nominalBaru, ?string $alasan): Tagihan
    {
        Gate::forUser($pelaku)->authorize('tagihan.keringanan');

        $isian = Validator::make(['nominal' => $nominalBaru, 'alasan' => $alasan], [
            'nominal' => ['required', 'integer', 'min:1'],
            'alasan' => ['required', 'string', 'max:255'],
        ], [
            'nominal.min' => 'Nominal baru minimal Rp1. Untuk menghapus tagihan, batalkan tagihannya.',
            'alasan.required' => 'Alasan keringanan wajib diisi.',
        ], ['nominal' => 'Nominal baru', 'alasan' => 'Alasan'])->validate();

        $baru = (int) $isian['nominal'];

        return DB::transaction(function () use ($pelaku, $tagihan, $isian, $baru) {
            $tagihan = Tagihan::query()->with(['murid', 'pendaftaran'])->lockForUpdate()->findOrFail($tagihan->id);

            if (! in_array($tagihan->status, StatusTagihan::belumLunas(), true)) {
                throw ValidationException::withMessages(['nominal' => "Tagihan {$tagihan->nama} berstatus {$tagihan->status->label()}. Keringanan hanya untuk tagihan yang belum lunas."]);
            }

            if ($tagihan->punyaBuktiMenunggu()) {
                throw ValidationException::withMessages(['nominal' => "Tagihan {$tagihan->nama} masih punya bukti transfer yang menunggu verifikasi. Periksa buktinya lebih dulu."]);
            }

            if ($baru >= $tagihan->nominal) {
                throw ValidationException::withMessages(['nominal' => 'Nominal baru harus lebih kecil dari '.Rupiah::format($tagihan->nominal).'.']);
            }

            if ($baru < $tagihan->terbayar) {
                throw ValidationException::withMessages(['nominal' => 'Nominal baru tidak boleh lebih kecil dari yang sudah dibayar, '.Rupiah::format($tagihan->terbayar).'.']);
            }

            $kodeKelompok = (string) Str::uuid();
            $lama = $tagihan->nominal;
            $this->ubahNominal($pelaku, $tagihan, $baru, trim((string) $isian['alasan']), $kodeKelompok);

            KeringananTagihan::query()->create([
                'murid_id' => $tagihan->murid_id,
                'jenis' => KeringananTagihan::SATU_TAGIHAN,
                'sisa_sebelum' => $lama - $tagihan->terbayar,
                'sisa_sesudah' => $baru - $tagihan->terbayar,
                'alasan' => trim((string) $isian['alasan']),
                'dibuat_oleh_id' => $pelaku->id,
            ]);

            return $tagihan;
        });
    }

    /**
     * Menurunkan nominal satu tagihan yang sudah dikunci dan diperiksa pemanggil, menghitung ulang statusnya, dan
     * mencatat log. Dipakai juga RingankanTunggakan. `nominal_penuh` diisi jika belum pernah diringankan.
     */
    public function ubahNominal(Akun $pelaku, Tagihan $tagihan, int $baru, string $alasan, string $kodeKelompok): void
    {
        $lama = $tagihan->nominal;
        $tagihan->nominal_penuh ??= $lama;
        $tagihan->nominal = $baru;
        $tagihan->perbaruiStatus();
        $tagihan->save();

        $this->catat->handle(
            AksiLog::TagihanKeringanan,
            "mengubah nominal tagihan {$tagihan->nama} {$tagihan->namaAnak()} dari ".Rupiah::format($lama).' menjadi '.Rupiah::format($baru),
            $tagihan,
            nilaiLama: ['nominal' => $lama],
            nilaiBaru: ['nominal' => $baru, 'status' => $tagihan->status->value],
            dataTambahan: ['alasan' => $alasan],
            pelaku: $pelaku,
            kodeKelompok: $kodeKelompok,
        );
    }
}
