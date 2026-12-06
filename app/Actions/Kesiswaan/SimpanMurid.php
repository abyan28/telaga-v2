<?php

namespace App\Actions\Kesiswaan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Support\Kesiswaan\KelengkapanDataTambahan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Menambah atau mengubah biodata murid (alur 4). Murid yang ditambah dari sini adalah murid lama, jadi
 * langsung Aktif dengan tanggal aktif. Calon dibuat oleh PPDB. Status diubah lewat UbahStatusMurid.
 */
class SimpanMurid
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menyimpan murid dari isian biodata. Saat menambah, `tanggal_aktif` wajib. NIS yang sudah terisi tidak dapat
     * diubah (NIS yang sudah terbit tidak berubah, alur 5), dan isian status diabaikan.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, array $data, ?Murid $murid = null): Murid
    {
        Gate::forUser($pelaku)->authorize('murid.ubah');

        // Saat mengubah, isian yang tidak dikirim tetap memakai nilai yang tersimpan.
        $isian = AturanIsianMurid::bersihkanWali(array_merge($murid?->ringkasan() ?? [], AturanIsianMurid::bakukan($data)));
        $nis = array_key_exists('nis', $data) ? $this->bersihkan($data['nis']) : $murid?->nis;

        if ($murid !== null && filled($murid->nis) && $nis !== null && $nis !== $murid->nis) {
            throw ValidationException::withMessages(['nis' => 'NIS yang sudah terbit tidak dapat diubah.']);
        }

        // NIS yang sudah terbit tetap, juga jika isiannya dikosongkan pada formulir ubah.
        $isian['nis'] = filled($murid?->nis) ? $murid->nis : $nis;

        $aturan = AturanIsianMurid::aturan($murid, $isian);

        if ($murid === null) {
            $aturan['tanggal_aktif'] = ['required', 'date'];
            $isian['tanggal_aktif'] = $this->bersihkan($data['tanggal_aktif'] ?? null);
        }

        $sah = Validator::make($isian, $aturan, AturanIsianMurid::pesan() + ['tanggal_aktif.required' => 'Tanggal aktif wajib diisi.'], AturanIsianMurid::namaIsian() + ['tanggal_aktif' => 'tanggal aktif'])->validate();

        // "Belum mengaji" pada formulir sama artinya dengan kosong, jadi data lama yang kosong tidak berubah menjadi tidak.
        if ($murid !== null && $murid->sudah_mengaji === null && ($sah['sudah_mengaji'] ?? null) === false) {
            $sah['sudah_mengaji'] = null;
        }

        return DB::transaction(function () use ($pelaku, $sah, $murid) {
            if ($murid === null) {
                return $this->buat($pelaku, $sah);
            }

            $lama = $murid->ringkasan();
            $murid->fill($sah)->save();
            KelengkapanDataTambahan::perbarui($murid);
            [$nilaiLama, $nilaiBaru] = $this->catat->bandingkan($this->tanpaKoordinat($lama), $this->tanpaKoordinat($murid->ringkasan()));

            if ($nilaiLama !== [] || $nilaiBaru !== []) {
                $this->catat->handle(AksiLog::Ubah, "mengubah biodata murid {$murid->nama_lengkap}", $murid, $nilaiLama, $nilaiBaru, pelaku: $pelaku);
            }

            return $murid;
        });
    }

    /**
     * Membuat murid Aktif dari isian yang sudah diperiksa dan mencatatnya di log. Dipakai juga impor Excel
     * (ImporMurid), yang memeriksa izin dan isiannya sendiri, dan memberi `$kodeKelompok` yang sama untuk semua log impor.
     *
     * @param  array<string, mixed>  $sah  isian biodata yang lolos validasi, termasuk tanggal_aktif
     */
    public function buat(Akun $pelaku, array $sah, ?string $kodeKelompok = null): Murid
    {
        $murid = Murid::query()->create($sah + ['status' => StatusMurid::Aktif]);
        KelengkapanDataTambahan::perbarui($murid);

        $this->catat->handle(
            AksiLog::Tambah,
            "menambah murid {$murid->nama_lengkap}",
            $murid,
            nilaiBaru: array_filter($this->tanpaKoordinat($murid->ringkasan()) + ['tanggal_aktif' => $murid->tanggal_aktif?->toDateString()], fn ($nilai) => $nilai !== null),
            pelaku: $pelaku,
            kodeKelompok: $kodeKelompok,
        );

        return $murid;
    }

    /**
     * Koordinat rumah adalah data sensitif (alur 5): log hanya mencatat bahwa koordinat terisi, tanpa nilainya.
     *
     * @param  array<string, mixed>  $ringkasan
     * @return array<string, mixed>
     */
    private function tanpaKoordinat(array $ringkasan): array
    {
        foreach (['lintang', 'bujur'] as $kolom) {
            if (filled($ringkasan[$kolom] ?? null)) {
                $ringkasan[$kolom] = '[tersimpan]';
            }
        }

        return $ringkasan;
    }

    /**
     * Teks dipangkas, dan teks kosong menjadi null.
     */
    private function bersihkan(mixed $nilai): mixed
    {
        $nilai = is_string($nilai) ? trim($nilai) : $nilai;

        return $nilai === '' ? null : $nilai;
    }
}
