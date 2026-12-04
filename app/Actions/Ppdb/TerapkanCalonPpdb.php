<?php

namespace App\Actions\Ppdb;

use App\Enums\Keuangan\StatusTagihan;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Keuangan\Tagihan;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;
use App\Support\Ppdb\BiayaPenerimaan;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Calon PPDB saat tahun ajaran tujuannya diaktifkan (alur 5; spec 4.5), dipanggil `AktifkanTahunAjaran` dengan kode
 * kelompok log yang sama. Yang memenuhi syarat atau dikecualikan menjadi Aktif mulai tanggal mulai tahun ajaran. Yang
 * belum membayar empat tagihan biaya penerimaan sama sekali dibatalkan lewat jalur pengunduran diri. Yang sudah membayar
 * sebagian tetap Calon, begitu pula yang masih punya bukti transfer Menunggu verifikasi.
 */
class TerapkanCalonPpdb
{
    public const ALASAN_BATAL = 'Belum membayar biaya penerimaan sampai tahun ajaran dimulai';

    public function __construct(private JadikanAktif $aktif, private CatatPengunduranDiri $pengunduran) {}

    /**
     * Menerapkan hasil pemilahan. Mengembalikan nama anak per kelompok untuk log aktivasi.
     *
     * @return array{aktif: list<string>, dibatalkan: list<string>, tetap: list<string>}
     */
    public function handle(Akun $pelaku, TahunAjaran $tahun, string $kodeKelompok): array
    {
        $pilah = $this->pilah($tahun);
        $mulai = CarbonImmutable::parse($tahun->tanggal_mulai);

        foreach ($pilah['aktif'] as $pendaftaran) {
            $this->aktif->aktifkan($pelaku, $pendaftaran, $mulai, $kodeKelompok);
        }

        foreach ($pilah['dibatalkan'] as $pendaftaran) {
            $this->pengunduran->mundurkan($pelaku, $pendaftaran, self::ALASAN_BATAL, $kodeKelompok);
        }

        return array_map(fn (Collection $daftar): array => $daftar->map(fn (Pendaftaran $p): string => $p->nama_lengkap)->values()->all(), $pilah);
    }

    /**
     * Memilah Calon dari pendaftaran Diterima ke tahun itu: akan Aktif, akan dibatalkan, atau tetap Calon. Urut nama.
     *
     * @return array{aktif: Collection<int, Pendaftaran>, dibatalkan: Collection<int, Pendaftaran>, tetap: Collection<int, Pendaftaran>}
     */
    public function pilah(TahunAjaran $tahun): array
    {
        $hasil = ['aktif' => collect(), 'dibatalkan' => collect(), 'tetap' => collect()];
        $persen = BiayaPenerimaan::persenSyaratAktif();

        $calon = BeriPengecualian::kueriCalon()
            ->with(['periode.tahunAjaran', 'murid'])
            ->whereHas('periode', fn (Builder $periode) => $periode->where('tahun_ajaran_id', $tahun->id))
            ->orderBy('nama_lengkap')
            ->get();

        foreach ($calon as $pendaftaran) {
            $biaya = BiayaPenerimaan::untuk($pendaftaran, $persen);
            $menunggu = $biaya->tagihan->contains(fn (Tagihan $t): bool => $t->status !== StatusTagihan::Dibatalkan && $t->punyaBuktiMenunggu());

            $kelompok = match (true) {
                $biaya->bolehAktif() => 'aktif',
                ! $biaya->sudahMembayarPenerimaan() && ! $menunggu => 'dibatalkan',
                default => 'tetap',
            };

            $hasil[$kelompok]->push($pendaftaran);
        }

        return $hasil;
    }
}
