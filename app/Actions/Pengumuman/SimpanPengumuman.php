<?php

namespace App\Actions\Pengumuman;

use App\Actions\Sistem\CatatLog;
use App\Actions\Sistem\SimpanBerkas;
use App\Enums\Pengumuman\SasaranPengumuman;
use App\Enums\Pengumuman\StatusPengumuman;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisBerkas;
use App\Models\Pengumuman\Pengumuman;
use App\Models\Sistem\Akun;
use App\Support\Berkas\BerkasTersimpan;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Membuat atau mengubah pengumuman (alur 8). Pengumuman baru berstatus Draf. Yang sudah Terbit boleh diubah isi dan
 * lampirannya oleh pembuat, tetapi sasarannya dikunci karena penerimanya sudah ditetapkan; perubahan memberi tanda
 * Diperbarui tanpa email ulang.
 */
class SimpanPengumuman
{
    public function __construct(private CatatLog $catat, private SimpanBerkas $simpan) {}

    /**
     * Menyimpan dari isian: `judul`, `isi`, `sasaran`, `sasaran_rincian`, `kirim_email`. Lampiran baru berupa berkas
     * unggahan, dan `$hapusLampiran` berisi id lampiran lama yang dibuang.
     *
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $lampiranBaru
     * @param  list<int>  $hapusLampiran
     */
    public function handle(Akun $pelaku, array $data, array $lampiranBaru = [], ?Pengumuman $pengumuman = null, array $hapusLampiran = []): Pengumuman
    {
        AturanPengumuman::periksaPembuat($pelaku);

        $isian = Validator::make($data, [
            'judul' => ['required', 'string', 'max:150'],
            'isi' => ['required', 'string', 'max:10000'],
            'sasaran' => ['required', Rule::enum(SasaranPengumuman::class)],
            'sasaran_rincian' => ['nullable', 'array'],
            'sasaran_rincian.*' => ['integer'],
            'kirim_email' => ['boolean'],
        ], [
            'judul.required' => 'Judul wajib diisi.',
            'judul.max' => 'Judul paling banyak 150 huruf.',
            'isi.required' => 'Isi pengumuman wajib diisi.',
            'isi.max' => 'Isi pengumuman paling banyak 10.000 huruf.',
            'sasaran.required' => 'Pilih penerima pengumuman.',
        ], ['judul' => 'Judul', 'isi' => 'Isi', 'sasaran' => 'Penerima'])->validate();

        return DB::transaction(function () use ($pelaku, $isian, $lampiranBaru, $pengumuman, $hapusLampiran): Pengumuman {
            if ($pengumuman !== null) {
                $pengumuman = Pengumuman::query()->lockForUpdate()->findOrFail($pengumuman->id);

                if ($pengumuman->dibuat_oleh_id !== $pelaku->id) {
                    throw new AuthorizationException('Hanya pembuat yang dapat mengubah pengumuman ini.');
                }

                if ($pengumuman->status === StatusPengumuman::Ditarik) {
                    throw ValidationException::withMessages(['judul' => 'Pengumuman yang sudah ditarik tidak dapat diubah.']);
                }
            }

            $terbit = $pengumuman?->status === StatusPengumuman::Terbit;
            $sasaran = $terbit ? $pengumuman->sasaran : SasaranPengumuman::from($isian['sasaran']);
            $rincian = $terbit ? ($pengumuman->sasaran_rincian ?? []) : array_values(array_unique(array_map('intval', (array) ($isian['sasaran_rincian'] ?? []))));
            $rincian = $sasaran === SasaranPengumuman::Semua ? [] : $rincian;

            if (! $terbit) {
                AturanPengumuman::periksaSasaran($pelaku, $sasaran, $rincian);
            }

            $kolom = ['judul' => trim((string) $isian['judul']), 'isi' => trim((string) $isian['isi'])];

            if ($pengumuman === null) {
                $pengumuman = Pengumuman::query()->create($kolom + [
                    'sasaran' => $sasaran,
                    'sasaran_rincian' => $rincian === [] ? null : $rincian,
                    'kirim_email' => (bool) ($isian['kirim_email'] ?? false),
                    'status' => StatusPengumuman::Draf,
                    'dibuat_oleh_id' => $pelaku->id,
                ]);
                $this->tambahLampiran($pengumuman, $lampiranBaru);
                $this->catat->handle(AksiLog::PengumumanSimpan, "membuat draf pengumuman {$pengumuman->judul}", $pengumuman, nilaiBaru: ['judul' => $pengumuman->judul, 'sasaran' => $sasaran->value], pelaku: $pelaku);

                return $pengumuman;
            }

            $lama = ['judul' => $pengumuman->judul, 'isi' => $pengumuman->isi, 'sasaran' => $pengumuman->sasaran->value, 'kirim_email' => $pengumuman->kirim_email];
            $ubah = $kolom;

            if (! $terbit) {
                $ubah += ['sasaran' => $sasaran, 'sasaran_rincian' => $rincian === [] ? null : $rincian, 'kirim_email' => (bool) ($isian['kirim_email'] ?? false)];
            }

            $pengumuman->update($ubah);
            $dihapus = $this->hapusLampiran($pengumuman, $hapusLampiran);
            $this->tambahLampiran($pengumuman, $lampiranBaru);
            $pengumuman->refresh();

            [$nilaiLama, $nilaiBaru] = $this->catat->bandingkan($lama, ['judul' => $pengumuman->judul, 'isi' => $pengumuman->isi, 'sasaran' => $pengumuman->sasaran->value, 'kirim_email' => $pengumuman->kirim_email]);
            $berubah = $nilaiLama !== [] || $nilaiBaru !== [] || $dihapus > 0 || $lampiranBaru !== [];

            if ($terbit && $berubah) {
                $pengumuman->update(['diperbarui_pada' => now()]);
            }

            if ($berubah) {
                $this->catat->handle(AksiLog::PengumumanSimpan, "mengubah pengumuman {$pengumuman->judul}", $pengumuman, array_diff_key($nilaiLama, ['isi' => 1]), array_diff_key($nilaiBaru, ['isi' => 1]), ['isi_diubah' => array_key_exists('isi', $nilaiBaru), 'lampiran_dihapus' => $dihapus, 'lampiran_ditambah' => count($lampiranBaru)], $pelaku);
            }

            return $pengumuman;
        });
    }

    /**
     * Menambah lampiran, paling banyak MAKS_LAMPIRAN berkas per pengumuman.
     *
     * @param  list<UploadedFile>  $berkas
     */
    private function tambahLampiran(Pengumuman $pengumuman, array $berkas): void
    {
        if ($berkas === []) {
            return;
        }

        $sudah = $pengumuman->lampiran()->count();

        if ($sudah + count($berkas) > Pengumuman::MAKS_LAMPIRAN) {
            throw ValidationException::withMessages(['lampiran' => 'Lampiran paling banyak '.Pengumuman::MAKS_LAMPIRAN.' berkas per pengumuman.']);
        }

        foreach ($berkas as $i => $file) {
            $this->simpan->handle($file, JenisBerkas::LampiranPengumuman, fn (BerkasTersimpan $b) => $pengumuman->lampiran()->create([
                'berkas' => $b->lokasi,
                'nama_berkas_asli' => $b->namaAsli,
                'jenis_berkas' => $b->jenisIsi,
                'ukuran' => $b->ukuran,
                'urutan' => $sudah + $i + 1,
            ]));
        }
    }

    /**
     * Menghapus lampiran yang dipilih beserta berkasnya (setelah transaksi berhasil). Mengembalikan jumlah yang dihapus.
     *
     * @param  list<int>  $id
     */
    private function hapusLampiran(Pengumuman $pengumuman, array $id): int
    {
        if ($id === []) {
            return 0;
        }

        $lampiran = $pengumuman->lampiran()->whereIn('id', $id)->get();

        foreach ($lampiran as $baris) {
            $lokasi = $baris->berkas;
            $baris->delete();
            DB::afterCommit(fn () => Storage::disk('local')->delete($lokasi));
        }

        return $lampiran->count();
    }
}
