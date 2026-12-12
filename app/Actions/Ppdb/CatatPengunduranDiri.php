<?php

namespace App\Actions\Ppdb;

use App\Actions\Sistem\CatatLog;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Keuangan\Tagihan;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;
use App\Notifications\Ppdb\StatusPendaftaranBerubah;
use App\Support\Pengaturan;
use App\Support\Ppdb\BiayaPenerimaan;
use App\Support\Rupiah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Pengunduran diri setelah diterima, selama murid masih Calon (alur 5 Pengunduran diri; spec 4.5). Pendaftaran
 * Dibatalkan, murid Keluar, dan tagihan biaya penerimaan disesuaikan sehingga jumlah akhirnya sama dengan potongan:
 * biaya pendaftaran tetap, sisa potongan menempel pada uang pangkal, baju seragam, mutu pendidikan, lalu SPP.
 * Kelebihan bayar dikembalikan Bendahara lewat `KembalikanKelebihanPengunduran`.
 */
class CatatPengunduranDiri
{
    public const ALASAN_BATAL = 'potongan pengunduran diri';

    public function __construct(
        private CatatLog $catat,
        private UbahStatusPendaftaran $ubahStatus,
        private KabariPendaftaran $kabari,
        private SesuaikanTagihanPenerimaan $sesuaikan,
        private Pengaturan $pengaturan,
    ) {}

    /**
     * Mencatat pengunduran diri atas permintaan wali, dengan alasan wajib.
     *
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, Pendaftaran $pendaftaran, ?string $alasan): Pendaftaran
    {
        Gate::forUser($pelaku)->authorize('ppdb.pengunduran_diri');

        $isian = Validator::make(['alasan' => $alasan], ['alasan' => ['required', 'string', 'max:255']], [
            'alasan.required' => 'Alasan pengunduran diri wajib diisi karena dikirim ke wali lewat email dan notifikasi portal.',
        ], ['alasan' => 'Alasan'])->validate();

        return DB::transaction(fn (): Pendaftaran => $this->mundurkan($pelaku, $pendaftaran, trim((string) $isian['alasan'])));
    }

    /**
     * Langkah pengunduran diri tanpa memeriksa izin, juga dipakai pembatalan otomatis saat tahun ajaran tujuan
     * diaktifkan. Dipanggil di dalam transaksi.
     *
     * @throws ValidationException
     */
    public function mundurkan(?Akun $pelaku, Pendaftaran $pendaftaran, string $alasan, ?string $kodeKelompok = null): Pendaftaran
    {
        $pendaftaran = Pendaftaran::query()->with('periode.tahunAjaran')->lockForUpdate()->findOrFail($pendaftaran->id);
        $murid = $pendaftaran->murid_id === null ? null : Murid::query()->lockForUpdate()->find($pendaftaran->murid_id);

        if ($pendaftaran->status !== StatusPendaftaran::Diterima || $murid?->status !== StatusMurid::Calon) {
            throw ValidationException::withMessages(['alasan' => 'Pengunduran diri ini hanya untuk anak yang sudah diterima dan masih berstatus Calon.']);
        }

        Tagihan::query()->where('pendaftaran_id', $pendaftaran->id)->lockForUpdate()->get();
        $biaya = BiayaPenerimaan::untuk($pendaftaran);

        if ($biaya->tagihan->contains(fn (Tagihan $t): bool => $t->status !== StatusTagihan::Dibatalkan && $t->punyaBuktiMenunggu())) {
            throw ValidationException::withMessages(['alasan' => 'Masih ada bukti transfer biaya penerimaan yang Menunggu verifikasi. Periksa bukti itu lebih dulu.']);
        }

        $persen = (int) $this->pengaturan->ambil(KunciPengaturan::PersenPotonganPengunduranDiri);
        $potongan = intdiv($persen * $biaya->dasar() + 50, 100);
        $keterangan = "potongan pengunduran diri {$persen}%";
        $lama = $biaya->tagihanPenerimaan()->mapWithKeys(fn (Tagihan $t): array => [$t->nama => $t->nominal])->all();

        foreach (self::rencana($biaya, $potongan) as $id => $nominal) {
            $tagihan = $biaya->tagihan->firstWhere('id', $id);
            assert($tagihan instanceof Tagihan);

            $nominal === 0
                ? $this->sesuaikan->batalkan($pelaku, $tagihan, self::ALASAN_BATAL, $kodeKelompok)
                : $this->sesuaikan->ubahNominal($pelaku, $tagihan, $nominal, $keterangan, $kodeKelompok);
        }

        $murid->forceFill([
            'status' => StatusMurid::Keluar,
            'tanggal_keluar' => today()->toDateString(),
            'keterangan_keluar' => "Mengundurkan diri sebelum mulai bersekolah: {$alasan}",
        ])->save();
        $penempatan = $this->tutupPenempatan($murid);

        $this->ubahStatus->handle($pendaftaran, StatusPendaftaran::Dibatalkan, $pelaku, $alasan, [
            'persen_potongan' => $persen,
            'nominal_potongan' => $potongan,
        ]);

        $akhir = BiayaPenerimaan::untuk($pendaftaran->refresh());
        $kekurangan = (int) $akhir->tagihan->sum(fn (Tagihan $t): int => $t->sisa());

        $this->catat->handle(
            AksiLog::PpdbPengunduranDiri,
            "mencatat pengunduran diri {$pendaftaran->label()} dengan potongan ".Rupiah::format($potongan),
            $pendaftaran,
            nilaiLama: ['status' => StatusPendaftaran::Diterima->value, 'tagihan' => $lama],
            nilaiBaru: [
                'status' => StatusPendaftaran::Dibatalkan->value,
                'alasan' => $alasan,
                'persen_potongan' => $persen,
                'nominal_potongan' => $potongan,
                'tagihan' => $akhir->tagihanPenerimaan()->mapWithKeys(fn (Tagihan $t): array => [$t->nama => $t->nominal])->all(),
            ],
            dataTambahan: ['terbayar' => $akhir->terbayar(), 'kekurangan' => $kekurangan, 'kelebihan' => $akhir->kelebihan(), 'penempatan_ditutup' => $penempatan],
            pelaku: $pelaku,
            kodeKelompok: $kodeKelompok,
        );

        $this->kabari->wali($pendaftaran, StatusPendaftaranBerubah::DIBATALKAN, $alasan, self::rincianKabar($akhir, $kekurangan));

        return $pendaftaran;
    }

    /**
     * Nominal akhir setiap tagihan biaya penerimaan selain biaya pendaftaran (id => nominal, 0 berarti dibatalkan).
     * Setiap tagihan menanggung potongan sebesar uang yang sudah dibayar padanya, urut uang pangkal sampai SPP. Jika
     * terbayar kurang dari potongan, kekurangannya ditambahkan ke tagihan pertama yang belum lunas, tanpa melebihi
     * nominal lamanya. Nominal tidak pernah di bawah terbayarnya, sehingga kelebihan bayar tetap terlihat.
     *
     * @return array<int, int>
     */
    public static function rencana(BiayaPenerimaan $biaya, int $potongan): array
    {
        $sisa = max(0, $potongan - ($biaya->biayaPendaftaran()->nominal ?? 0));
        $daftar = $biaya->tagihanPenerimaan();
        $bagian = [];

        foreach ($daftar as $tagihan) {
            $bagian[$tagihan->id] = min($tagihan->terbayar, $sisa);
            $sisa -= $bagian[$tagihan->id];
        }

        foreach ($daftar as $tagihan) {
            $tambah = min($sisa, $tagihan->nominal - $bagian[$tagihan->id]);
            $bagian[$tagihan->id] += $tambah;
            $sisa -= $tambah;
        }

        return $daftar->mapWithKeys(fn (Tagihan $t): array => [$t->id => max($bagian[$t->id], $t->terbayar)])->all();
    }

    /**
     * Kalimat email pembatalan: potongan, lalu kekurangan yang masih ditagih atau kelebihan yang akan dikembalikan.
     *
     * @return list<string>
     */
    public static function rincianKabar(BiayaPenerimaan $biaya, int $kekurangan): array
    {
        $pendaftaran = $biaya->pendaftaran;
        $rincian = ["Potongan pengunduran diri {$pendaftaran->persen_potongan}% dari biaya penerimaan ".Rupiah::format($biaya->dasar()).': '.Rupiah::format((int) $pendaftaran->nominal_potongan).'.'];

        if ($kekurangan > 0) {
            $tagihan = $biaya->tagihan->filter(fn (Tagihan $t): bool => $t->sisa() > 0)
                ->map(fn (Tagihan $t): string => "{$t->nama} ".Rupiah::format($t->sisa()))->implode(', ');
            $rincian[] = 'Kekurangan yang masih ditagih '.Rupiah::format($kekurangan).": {$tagihan}.";
        }

        if ($biaya->kelebihan() > 0) {
            $rincian[] = 'Kelebihan bayar '.Rupiah::format($biaya->kelebihan()).' akan dikembalikan sekolah.';
        }

        return $rincian;
    }

    /**
     * Menutup penempatan kelas Calon yang mundur: yang belum mulai dihapus, yang sudah mulai diakhiri hari ini.
     * Mengembalikan nama kelasnya, atau null jika tidak ada.
     */
    private function tutupPenempatan(Murid $murid): ?string
    {
        $penempatan = PenempatanKelas::query()->with('kelas')->where('murid_id', $murid->id)->whereNull('tanggal_selesai')->lockForUpdate()->first();

        if ($penempatan === null) {
            return null;
        }

        $penempatan->tanggal_mulai->isAfter(today())
            ? $penempatan->delete()
            : $penempatan->update(['tanggal_selesai' => today()->toDateString()]);

        return $penempatan->kelas->nama;
    }
}
