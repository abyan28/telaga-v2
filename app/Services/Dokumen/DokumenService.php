<?php

namespace App\Services\Dokumen;

use App\Exceptions\AturanDilanggar;
use App\Models\Dokumen;
use App\Models\JenisDokumen;
use App\Models\Pengguna;
use App\Models\VerifikasiDokumen;
use App\Models\VersiDokumen;
use App\Services\Audit\AuditLogger;
use App\Services\Pengaturan\PengaturanService;
use ErrorException;
use finfo;
use Illuminate\Http\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Penyimpanan berkas privat: dokumen (metadata) -> versi (berkas fisik + status) -> verifikasi per versi
 * (BR-DOK-001..003, 007, 008). Versi lama tidak pernah ditimpa. Nama objek dibuat sistem, bukan dari nama berkas asli.
 */
class DokumenService
{
    public const DISK = 'privat';

    /** Allowlist per kategori: ekstensi => MIME hasil deteksi isi berkas. */
    private const ALLOWLIST = [
        'dokumen' => ['pdf' => ['application/pdf'], 'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png']],
        'gambar' => ['jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'], 'webp' => ['image/webp']],
    ];

    public function __construct(
        private readonly PengaturanService $pengaturan,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Unggah berkas. Tanpa `$dokumen` membuat dokumen baru (versi 1); dengan `$dokumen` menambah versi baru.
     *
     * @throws AturanDilanggar
     */
    public function unggah(Pengguna $pengunggah, JenisDokumen $jenis, UploadedFile $berkas, ?Dokumen $dokumen = null, ?string $judul = null): VersiDokumen
    {
        if (! $jenis->aktif) {
            throw new AturanDilanggar('Jenis dokumen ini tidak aktif.');
        }

        [$ekstensi, $mime] = $this->validasi($berkas, $jenis);

        $kunci = null;

        try {
            return DB::transaction(function () use ($pengunggah, $jenis, $berkas, $dokumen, $judul, $ekstensi, $mime, &$kunci): VersiDokumen {
                if ($dokumen === null) {
                    $dokumen = Dokumen::query()->create([
                        'id_jenis_dokumen' => $jenis->getKey(),
                        'judul' => $judul ?: $jenis->nama,
                        'id_pengguna_pemilik' => $pengunggah->getKey(),
                    ]);
                    $nomor = 1;
                } else {
                    if ($dokumen->id_jenis_dokumen !== $jenis->getKey()) {
                        throw new AturanDilanggar('Jenis dokumen tidak sesuai dengan dokumen yang diperbarui.');
                    }
                    // kunci dokumen agar dua unggahan bersamaan tidak memakai nomor versi yang sama
                    Dokumen::query()->whereKey($dokumen->getKey())->lockForUpdate()->first();
                    $nomor = ((int) VersiDokumen::query()->where('id_dokumen', $dokumen->getKey())->max('nomor_versi')) + 1;
                }

                $kunci = sprintf('dokumen/%s/%d/v%d-%s.%s', Carbon::now()->format('Y'), $dokumen->getKey(), $nomor, Str::random(24), $ekstensi);
                Storage::disk(self::DISK)->putFileAs(dirname($kunci), new File((string) $berkas->getRealPath()), basename($kunci));

                $versi = VersiDokumen::query()->create([
                    'id_dokumen' => $dokumen->getKey(),
                    'nomor_versi' => $nomor,
                    'status' => 'menunggu_verifikasi',
                    'disk' => self::DISK,
                    'kunci_penyimpanan' => $kunci,
                    'nama_asli' => Str::limit(basename($berkas->getClientOriginalName()), 250, ''),
                    'mime_terdeteksi' => $mime,
                    'ukuran_byte' => (int) $berkas->getSize(),
                    'hash_sha256' => hash_file('sha256', $berkas->getRealPath()) ?: null,
                    'id_pengguna_pengunggah' => $pengunggah->getKey(),
                ]);

                $this->audit->catat('dokumen.unggah', 'versi_dokumen', $versi->getKey(), AuditLogger::BERHASIL, [
                    'id_dokumen' => $dokumen->getKey(),
                    'jenis' => $jenis->kode,
                    'nomor_versi' => $nomor,
                    'ukuran_byte' => $versi->ukuran_byte,
                ], $pengunggah);

                return $versi;
            });
        } catch (Throwable $e) {
            // metadata gagal tersimpan -> jangan tinggalkan berkas yatim
            if ($kunci !== null) {
                Storage::disk(self::DISK)->delete($kunci);
            }
            throw $e;
        }
    }

    /**
     * @throws AturanDilanggar
     */
    public function verifikasi(Pengguna $pemeriksa, VersiDokumen $versi, string $status, ?string $catatan = null): VerifikasiDokumen
    {
        if (! in_array($status, ['disetujui', 'ditolak'], true)) {
            throw new AturanDilanggar('Status verifikasi tidak valid.');
        }

        if ($status === 'ditolak' && blank($catatan)) {
            throw new AturanDilanggar('Alasan penolakan wajib diisi.');
        }

        return DB::transaction(function () use ($pemeriksa, $versi, $status, $catatan): VerifikasiDokumen {
            $versi = VersiDokumen::query()->whereKey($versi->getKey())->lockForUpdate()->firstOrFail();

            if ($versi->status !== 'menunggu_verifikasi') {
                throw new AturanDilanggar('Versi ini sudah diperiksa atau tidak menunggu verifikasi.');
            }

            $versi->forceFill(['status' => $status])->save();

            $verifikasi = VerifikasiDokumen::query()->create([
                'id_versi_dokumen' => $versi->getKey(),
                'id_pengguna_pemeriksa' => $pemeriksa->getKey(),
                'status' => $status,
                'catatan' => $catatan,
                'waktu' => Carbon::now(),
            ]);

            $this->audit->catat('dokumen.verifikasi', 'versi_dokumen', $versi->getKey(), AuditLogger::BERHASIL, [
                'status' => $status,
                'id_dokumen' => $versi->id_dokumen,
            ], $pemeriksa);

            return $verifikasi;
        });
    }

    /**
     * Validasi ekstensi, MIME hasil deteksi isi berkas, dan ukuran (BR-DOK-007).
     *
     * @return array{0: string, 1: string} [ekstensi, mime terdeteksi]
     *
     * @throws AturanDilanggar
     */
    private function validasi(UploadedFile $berkas, JenisDokumen $jenis): array
    {
        if (! $berkas->isValid() || $berkas->getRealPath() === false) {
            throw new AturanDilanggar('Berkas gagal diunggah. Coba lagi.');
        }

        $daftar = $jenis->kategori_berkas === 'gambar' ? self::ALLOWLIST['gambar'] : self::ALLOWLIST['dokumen'];
        $ekstensi = strtolower($berkas->getClientOriginalExtension());
        try {
            $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($berkas->getRealPath());
        } catch (ErrorException) {
            // berkas tidak dapat dibaca/diperiksa (mis. dikunci pemindai antivirus): perlakukan sebagai ditolak
            throw new AturanDilanggar('Berkas tidak dapat diperiksa. Pastikan berkas aman dan coba lagi.');
        }

        if (! isset($daftar[$ekstensi]) || ! in_array($mime, $daftar[$ekstensi], true)) {
            $boleh = strtoupper(implode(', ', array_unique(array_map(fn ($e) => $e === 'jpeg' ? 'jpg' : $e, array_keys($daftar)))));
            throw new AturanDilanggar("Tipe berkas tidak diizinkan. Format yang diterima: {$boleh}.");
        }

        $maksKb = $jenis->maks_ukuran_kb
            ?? ((int) $this->pengaturan->ambil($jenis->kategori_berkas === 'gambar' ? 'unggah_maks_gambar_mb' : 'unggah_maks_dokumen_mb', 5)) * 1024;

        if ($berkas->getSize() > $maksKb * 1024) {
            throw new AturanDilanggar('Ukuran berkas melebihi batas '.round($maksKb / 1024, 1).' MB.');
        }

        return [$ekstensi === 'jpeg' ? 'jpg' : $ekstensi, $mime];
    }
}
