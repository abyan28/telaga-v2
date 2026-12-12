<?php

namespace App\Actions\Ppdb;

use App\Actions\Sistem\CatatLog;
use App\Actions\Wali\TautkanWali;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Ppdb\KodeJenisDokumen;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisBerkas;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\Tagihan;
use App\Models\Ppdb\DokumenPendaftaran;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;
use App\Notifications\Ppdb\NikSudahDipakai;
use App\Notifications\Ppdb\StatusPendaftaranBerubah;
use App\Support\Kesiswaan\KelengkapanDataTambahan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Penerimaan pendaftaran (alur 5, Pemeriksaan dan penerimaan, Saat diterima; spec 4.3). Berjalan otomatis setelah
 * dokumen terakhir Diterima, dan lewat tombol Proses Penerimaan untuk mencoba ulang. Aman dijalankan ulang.
 */
class TerimaPendaftaran
{
    public function __construct(
        private CatatLog $catat,
        private TautkanWali $tautkan,
        private BuatTagihanPenerimaan $tagihanPenerimaan,
        private UbahStatusPendaftaran $ubahStatus,
        private KabariPendaftaran $kabari,
    ) {}

    /**
     * Tombol Proses Penerimaan: menerima jika semua syarat terpenuhi, kalau tidak menolak dengan alasannya.
     *
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, Pendaftaran $pendaftaran): Pendaftaran
    {
        Gate::forUser($pelaku)->authorize('ppdb.terima');

        return DB::transaction(function () use ($pelaku, $pendaftaran): Pendaftaran {
            $pendaftaran = Pendaftaran::query()->with('periode.tahunAjaran')->lockForUpdate()->findOrFail($pendaftaran->id);
            $this->terima($pelaku, $pendaftaran, otomatis: false);

            return $pendaftaran;
        });
    }

    /**
     * Mencoba menerima setelah dokumen diperiksa. Tidak menolak apa pun: jika syarat belum lengkap, tidak terjadi
     * apa-apa, dan jika NIK dipakai murid Calon atau Aktif, pemegang izin pemeriksaan dikabari. Dipanggil di dalam
     * transaksi pemanggil setelah baris pendaftaran dikunci. Hasilnya true jika pendaftaran kini Diterima.
     */
    public function coba(Akun $pelaku, Pendaftaran $pendaftaran): bool
    {
        if ($this->alasanBelumSiap($pendaftaran) !== null) {
            return false;
        }

        return $this->terima($pelaku, $pendaftaran, otomatis: true);
    }

    /**
     * Alasan pendaftaran belum dapat diterima: status, biaya pendaftaran, atau dokumen. Null jika siap.
     */
    public function alasanBelumSiap(Pendaftaran $pendaftaran): ?string
    {
        return match (true) {
            $pendaftaran->status !== StatusPendaftaran::Dikirim => "Pendaftaran berstatus {$pendaftaran->status->label()}, sehingga tidak dapat diterima.",
            ! $pendaftaran->biayaPendaftaranLunas() => 'Biaya pendaftaran belum Lunas.',
            ! $pendaftaran->semuaDokumenDiterima() => 'Belum semua dokumen wajib Diterima.',
            default => null,
        };
    }

    /**
     * Murid Calon atau Aktif yang NIK-nya sama dengan anak di pendaftaran ini, selain murid pendaftaran itu sendiri.
     */
    public static function muridBerNikSama(Pendaftaran $pendaftaran): ?Murid
    {
        if (blank($pendaftaran->nik)) {
            return null;
        }

        return Murid::query()
            ->where('nik', $pendaftaran->nik)
            ->whereIn('status', [StatusMurid::Calon, StatusMurid::Aktif])
            ->when($pendaftaran->murid_id !== null && $pendaftaran->status === StatusPendaftaran::Diterima, fn ($q) => $q->whereKeyNot($pendaftaran->murid_id))
            ->first();
    }

    /**
     * Menjalankan Saat diterima dalam transaksi pemanggil. `$otomatis` menentukan apakah NIK ganda dikabarkan
     * (otomatis) atau ditolak dengan pesan (tombol).
     *
     * @throws ValidationException
     */
    private function terima(Akun $pelaku, Pendaftaran $pendaftaran, bool $otomatis): bool
    {
        $alasan = $this->alasanBelumSiap($pendaftaran);

        if ($alasan !== null) {
            throw ValidationException::withMessages(['pendaftaran' => $alasan]);
        }

        $bentrok = self::muridBerNikSama($pendaftaran);

        if ($bentrok !== null) {
            if (! $otomatis) {
                throw ValidationException::withMessages(['pendaftaran' => "NIK anak ini sudah dipakai murid {$bentrok->nama_lengkap} ({$bentrok->status->label()}). Periksa NIK-nya lebih dulu."]);
            }

            $this->kabari->staf(new NikSudahDipakai($pendaftaran->id, $pendaftaran->nama_lengkap, $bentrok->nama_lengkap, $bentrok->status->label()));

            return false;
        }

        // Penerimaan yang dibuka kembali memakai murid yang sama: ajakan data tambahan tidak dikirim ulang.
        $sudahPunyaMurid = $pendaftaran->murid_id !== null;
        [$murid, $nilaiLama] = $this->simpanMurid($pendaftaran);

        Tagihan::query()->where('pendaftaran_id', $pendaftaran->id)->whereNull('murid_id')->update(['murid_id' => $murid->id]);

        $this->tautkan->tautkan($pelaku, $pendaftaran->akun()->firstOrFail(), $murid);

        $penerimaan = $this->tagihanPenerimaan->handle($pendaftaran, $murid, $pelaku);
        $biayaPendaftaran = $pendaftaran->tagihanBiayaPendaftaran();
        $total = (int) $penerimaan->sum('nominal') + (int) $biayaPendaftaran?->nominal;

        $this->ubahStatus->handle($pendaftaran, StatusPendaftaran::Diterima, $pelaku, kolomLain: [
            'murid_id' => $murid->id,
            'total_biaya_penerimaan' => $total,
        ]);

        $this->catat->handle(
            AksiLog::PpdbTerima,
            "menerima pendaftaran {$pendaftaran->label()}".($nilaiLama === null ? '' : ' memakai data murid lama'),
            $pendaftaran,
            nilaiLama: $nilaiLama,
            nilaiBaru: ['status' => StatusPendaftaran::Diterima->value, 'murid_id' => $murid->id, 'total_biaya_penerimaan' => $total],
            dataTambahan: ['otomatis' => $otomatis],
            pelaku: $pelaku,
        );

        $this->kabari->wali($pendaftaran, StatusPendaftaranBerubah::DITERIMA, rincian: KabariPendaftaran::rincianTagihan(
            $penerimaan->filter(fn (Tagihan $t): bool => $t->status !== StatusTagihan::Dibatalkan),
        ));

        if (! $sudahPunyaMurid && ! KelengkapanDataTambahan::lengkap($murid)) {
            $this->kabari->dataTambahan($pendaftaran, $murid);
        }

        return true;
    }

    /**
     * Membuat murid Calon dari isian formulir, atau memakai murid Lulus, Pindah, atau Keluar dengan NIK yang sama atau
     * murid dari penerimaan yang dibuka kembali
     * (biodata diperbarui, NIS lama tetap). Foto anak disalin menjadi berkas foto murid tersendiri. Hasilnya murid dan
     * nilai lama murid untuk log jika murid lama dipakai.
     *
     * @return array{0: Murid, 1: array<string, mixed>|null}
     */
    private function simpanMurid(Pendaftaran $pendaftaran): array
    {
        $isian = AturanFormulirPpdb::isianDari($pendaftaran);
        $biodata = array_intersect_key($isian, array_flip([...array_diff(Murid::KOLOM_BIODATA, ['nis', 'foto']), ...AturanFormulirPpdb::KOLOM_WALI]));

        // Penerimaan yang pernah dibuka kembali memakai murid yang sama, selain itu murid lama dicari dari NIK.
        $murid = match (true) {
            $pendaftaran->murid_id !== null => Murid::query()->lockForUpdate()->find($pendaftaran->murid_id),
            filled($pendaftaran->nik) => Murid::query()->where('nik', $pendaftaran->nik)->lockForUpdate()->first(),
            default => null,
        };
        $nilaiLama = $murid === null ? null : ['murid_id' => $murid->id, 'status' => $murid->status->value, 'nis' => $murid->nis];
        $murid ??= new Murid;

        $foto = $this->salinFoto($pendaftaran);
        $fotoLama = $murid->foto;

        if ($foto !== null && filled($fotoLama)) {
            DB::afterCommit(fn () => Storage::disk(JenisBerkas::FotoAnak->disk())->delete($fotoLama));
        }

        $murid->forceFill([
            ...$biodata,
            'status' => StatusMurid::Calon,
            'tanggal_aktif' => null,
            'tanggal_keluar' => null,
            'sekolah_tujuan' => null,
            'alasan_keluar' => null,
            'keterangan_keluar' => null,
            ...($foto !== null ? ['foto' => $foto] : []),
        ])->save();

        return [$murid, $nilaiLama];
    }

    /**
     * Menyalin berkas dokumen foto anak menjadi berkas foto murid baru, agar mengganti foto murid tidak menghapus
     * dokumen pendaftaran. Salinan dihapus lagi jika transaksi gagal. Null jika tidak ada foto anak.
     */
    private function salinFoto(Pendaftaran $pendaftaran): ?string
    {
        $dokumen = DokumenPendaftaran::query()
            ->where('pendaftaran_id', $pendaftaran->id)
            ->whereHas('jenisDokumen', fn ($q) => $q->where('kode', KodeJenisDokumen::FotoAnak->value))
            ->first();

        $disk = Storage::disk(JenisBerkas::FotoAnak->disk());

        if ($dokumen === null || ! $disk->exists($dokumen->berkas)) {
            return null;
        }

        $ekstensi = pathinfo($dokumen->berkas, PATHINFO_EXTENSION) ?: 'jpg';
        $lokasi = JenisBerkas::FotoAnak->folder().'/'.now()->format('Y/m').'/'.Str::random(40).'.'.$ekstensi;
        $disk->copy($dokumen->berkas, $lokasi);
        DB::afterRollBack(fn () => $disk->delete($lokasi));

        return $lokasi;
    }
}
