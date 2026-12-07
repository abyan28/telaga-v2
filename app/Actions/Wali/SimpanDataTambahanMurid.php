<?php

namespace App\Actions\Wali;

use App\Actions\Kesiswaan\AturanIsianMurid;
use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Support\Kesiswaan\KelengkapanDataTambahan;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Wali mengisi data tambahan EMIS anaknya dari portal (alur 5, spec 4A.3). Hanya kolom data tambahan, kewarganegaraan
 * dan domisili orang tua, dan wali yang dapat diubah, kolom lain di isian diabaikan. Boleh disimpan sebagian: isian wajib
 * yang kosong tidak menolak simpan, hanya membuat penanda kelengkapan tetap kosong. Aturan nilainya sama dengan formulir
 * murid di panel staf (AturanIsianMurid).
 */
class SimpanDataTambahanMurid
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menyimpan isian lalu memperbarui kelengkapannya. Hasilnya nama isian wajib yang masih kosong, atau daftar kosong
     * jika sudah lengkap.
     *
     * @param  array<string, mixed>  $data
     * @return list<string>
     *
     * @throws AuthorizationException jika `$pelaku` bukan wali anak ini, atau anak sudah bukan Calon atau Aktif
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, Murid $murid, array $data): array
    {
        Gate::forUser($pelaku)->authorize('isiDataTambahan', $murid);

        $kolom = [...Murid::KOLOM_DATA_TAMBAHAN, ...Murid::KOLOM_ORANG_TUA_TAMBAHAN, ...Murid::KOLOM_WALI, ...Murid::KOLOM_BUKU_INDUK_WALI];
        $diubah = AturanIsianMurid::bakukan(Arr::only($data, $kolom));

        // Keadaan ayah dan ibu dibaca dari data murid dan tidak dapat diubah dari halaman ini.
        $isian = AturanIsianMurid::bersihkanWali(array_merge($murid->ringkasan(), $diubah));
        $isian = Arr::only($isian, $kolom);

        $aturan = array_filter(
            AturanIsianMurid::aturan($murid, $isian),
            fn (string $nama): bool => in_array(explode('.', $nama)[0], $kolom, true),
            ARRAY_FILTER_USE_KEY,
        );
        $sah = Validator::make($isian, $aturan, AturanIsianMurid::pesan(), AturanIsianMurid::namaIsian())->validate();

        DB::transaction(function () use ($pelaku, $murid, $sah): void {
            $lama = KelengkapanDataTambahan::tanpaKoordinat($murid->ringkasan());
            $murid->fill($sah)->save();
            KelengkapanDataTambahan::perbarui($murid);
            [$nilaiLama, $nilaiBaru] = $this->catat->bandingkan($lama, KelengkapanDataTambahan::tanpaKoordinat($murid->ringkasan()));

            if ($nilaiLama !== [] || $nilaiBaru !== []) {
                $this->catat->handle(AksiLog::Ubah, "mengisi data tambahan murid {$murid->nama_lengkap} dari portal wali", $murid, $nilaiLama, $nilaiBaru, pelaku: $pelaku);
            }
        });

        return KelengkapanDataTambahan::yangKosong($murid);
    }
}
