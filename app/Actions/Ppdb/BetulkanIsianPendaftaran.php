<?php

namespace App\Actions\Ppdb;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Operator membetulkan isian formulir pendaftaran langsung, tanpa lewat wali (alur 5, Operator membetulkan isian
 * pendaftaran; keputusan pemilik projek 2026-12-07). Hanya saat Dikirim atau Perlu perbaikan. Dokumen dan status tidak
 * berubah. Log dan notifikasi wali hanya memuat nama isian dan alasan, tanpa nilainya.
 */
class BetulkanIsianPendaftaran
{
    public function __construct(
        private CatatLog $catat,
        private IsiNomorHpAkun $nomorHp,
        private KabariPendaftaran $kabari,
        private SimpanFormulirPendaftaran $simpan,
    ) {}

    /**
     * Menyimpan isian baru. Isian diperiksa sama ketatnya dengan saat formulir dikirim (isian wajib dan syarat usia),
     * karena formulir ini sudah pernah lengkap. Alasan wajib diisi, dan tanpa isian yang berubah tidak ada yang disimpan.
     *
     * @param  array<string, mixed>  $data  isian dengan nama kolom `murid`
     * @return list<string> nama isian yang berubah
     *
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, Pendaftaran $pendaftaran, array $data, ?string $alasan): array
    {
        Gate::forUser($pelaku)->authorize('betulkan', $pendaftaran);

        $alasan = trim((string) Validator::make(['alasan' => $alasan], ['alasan' => ['required', 'string', 'max:255']], [
            'alasan.required' => 'Tulis alasan pembetulan.',
            'alasan.max' => 'Alasan paling banyak 255 karakter.',
        ], ['alasan' => 'Alasan'])->validate()['alasan']);

        $isian = AturanFormulirPpdb::bakukan(Validator::make(
            $data,
            AturanFormulirPpdb::aturanBetulkan($data, AturanFormulirPpdb::isianDari($pendaftaran)),
            AturanFormulirPpdb::pesan(),
            AturanFormulirPpdb::namaIsian(),
        )->validate());

        return DB::transaction(function () use ($pelaku, $pendaftaran, $isian, $alasan): array {
            $pendaftaran = Pendaftaran::query()->with('periode.tahunAjaran')->lockForUpdate()->findOrFail($pendaftaran->id);
            Gate::forUser($pelaku)->authorize('betulkan', $pendaftaran);

            $galat = $this->galatUsia($pendaftaran, $isian);

            if ($galat !== null) {
                throw ValidationException::withMessages(['tanggal_lahir' => $galat]);
            }

            $lama = AturanFormulirPpdb::isianDari($pendaftaran);
            $this->simpan->isi($pendaftaran, $isian);
            $pendaftaran->save();
            $this->nomorHp->handle($pelaku, $pendaftaran);

            // Isian kosong yang hanya berganti dari null ke teks kosong tidak dihitung sebagai perubahan.
            [, $nilaiBaru] = $this->catat->bandingkan(self::tanpaKosong($lama), self::tanpaKosong(AturanFormulirPpdb::isianDari($pendaftaran)));
            $kolom = array_keys($nilaiBaru);

            if ($kolom === []) {
                throw ValidationException::withMessages(['formulir' => 'Tidak ada isian yang berubah.']);
            }

            $this->catat->handle(
                AksiLog::PpdbBetulkanIsian,
                "membetulkan isian formulir PPDB {$pendaftaran->label()}",
                $pendaftaran,
                dataTambahan: ['alasan' => $alasan, 'isian' => $kolom],
                pelaku: $pelaku,
            );

            $nama = $this->namaIsian($kolom);
            $this->kabari->isianDibetulkan($pendaftaran, $alasan, $nama);

            return $nama;
        });
    }

    /**
     * Isian tanpa nilai yang kosong (null atau teks kosong), agar keduanya dianggap sama saat dibandingkan.
     *
     * @param  array<string, mixed>  $isian
     * @return array<string, mixed>
     */
    private static function tanpaKosong(array $isian): array
    {
        return array_filter($isian, fn (mixed $nilai): bool => $nilai !== null && $nilai !== '');
    }

    /**
     * Pesan jika tanggal lahir baru di luar batas usia periode tujuan, atau null jika memenuhi.
     *
     * @param  array<string, mixed>  $isian
     */
    private function galatUsia(Pendaftaran $pendaftaran, array $isian): ?string
    {
        $tahun = $pendaftaran->periode->tahunAjaran;
        $lahir = $isian['tanggal_lahir'] ?? null;

        if (! is_string($lahir) || SyaratUsiaPpdb::memenuhi(Carbon::parse($lahir), $tahun)) {
            return null;
        }

        return SyaratUsiaPpdb::kalimat($tahun);
    }

    /**
     * Nama isian yang mudah dibaca untuk notifikasi, tanpa nilainya.
     *
     * @param  list<string>  $kolom
     * @return list<string>
     */
    private function namaIsian(array $kolom): array
    {
        $nama = AturanFormulirPpdb::namaIsian();

        return array_map(fn (string $satu): string => (string) ($nama[$satu] ?? str_replace('_', ' ', $satu)), $kolom);
    }
}
