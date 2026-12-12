<?php

namespace App\Actions\Ppdb;

use App\Actions\Sistem\AmbilNomorUrut;
use App\Actions\Sistem\CatatLog;
use App\Enums\Ppdb\JenisPendaftaran;
use App\Enums\Ppdb\StatusDokumen;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Enums\Sistem\AksiLog;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Ppdb\RiwayatPendaftaran;
use App\Models\Sistem\Akun;
use App\Notifications\Ppdb\PendaftaranDikirim;
use App\Notifications\Ppdb\StatusPendaftaranBerubah;
use App\Support\Ppdb\TunggakanPendaftar;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Mengirim formulir PPDB, pertama kali atau setelah perbaikan (alur 5, Pendaftaran dan Kuota dan daftar tunggu).
 */
class KirimPendaftaran
{
    public function __construct(
        private CatatLog $catat,
        private IsiNomorHpAkun $nomorHp,
        private AmbilNomorUrut $nomorUrut,
        private BuatTagihanPendaftaran $biayaPendaftaran,
        private KabariPendaftaran $kabari,
    ) {}

    /**
     * Memeriksa isian wajib, syarat usia, dan dokumen wajib. Pengiriman pertama mendapat nomor pendaftaran, dan jenis PPDB
     * hanya diterima saat periode Dibuka: jika kuota penuh masuk Daftar tunggu, selain itu Dikirim. Peralihan selalu
     * Dikirim karena kursinya sudah tertahan sejak Draf, sedangkan pindahan ditolak jika kuota penuh. Kirim ulang setelah
     * perbaikan kembali Dikirim walau periode sudah Ditutup. Baris periode dikunci agar hitungan kursi tidak bertabrakan.
     * Kiriman pertama yang Dikirim ditagih biaya pendaftaran, kecuali peralihan yang ditagih saat dibuat (spec 4.3).
     * Tingkat diusulkan dari usia saat kiriman pertama, kecuali pindahan yang tingkatnya dipilih Operator (spec 4.4).
     * Kiriman pertama jenis PPDB ditolak jika akun pendaftar menunggak, kecuali dibebaskan (spec 11.14 bagian C).
     *
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, Pendaftaran $pendaftaran): Pendaftaran
    {
        Gate::forUser($pelaku)->authorize('update', $pendaftaran);

        return DB::transaction(function () use ($pelaku, $pendaftaran): Pendaftaran {
            $periode = PeriodePpdb::query()->with('tahunAjaran')->lockForUpdate()->findOrFail($pendaftaran->periode_ppdb_id);
            $pendaftaran = Pendaftaran::query()->lockForUpdate()->findOrFail($pendaftaran->id);
            $pendaftaran->setRelation('periode', $periode);
            Gate::forUser($pelaku)->authorize('update', $pendaftaran);

            $statusLama = $pendaftaran->status;
            $pertama = $pendaftaran->dikirim_pada === null;
            $statusBaru = $pertama ? $this->statusPertama($pendaftaran, $periode) : StatusPendaftaran::Dikirim;

            // Galat isian dan dokumen ditampilkan bersamaan agar wali dapat memperbaiki semuanya sekali jalan.
            $galat = $this->galatIsian($pendaftaran) + $this->galatDokumen($pendaftaran);

            if ($galat !== []) {
                throw ValidationException::withMessages($galat);
            }

            if ($pertama && $pendaftaran->jenis === JenisPendaftaran::Ppdb) {
                $tunggakan = TunggakanPendaftar::pesan($pendaftaran->akun()->firstOrFail(), $periode);

                if ($tunggakan !== null) {
                    throw ValidationException::withMessages(['formulir' => $tunggakan]);
                }
            }

            if ($pertama) {
                $tahun = $periode->tahunAjaran->tanggal_mulai->year;
                $pendaftaran->nomor ??= sprintf('%d-%04d', $tahun, $this->nomorUrut->handle("pendaftaran:{$tahun}"));
                $pendaftaran->dikirim_pada = now();

                if ($pendaftaran->jenis !== JenisPendaftaran::Pindahan) {
                    $pendaftaran->tingkat_id = SyaratUsiaPpdb::usulanTingkat($pendaftaran->tanggal_lahir, $periode->tahunAjaran)->id;
                }
            }

            $pendaftaran->status = $statusBaru;
            $pendaftaran->save();
            $this->nomorHp->handle($pelaku, $pendaftaran);

            RiwayatPendaftaran::query()->create([
                'pendaftaran_id' => $pendaftaran->id,
                'status_lama' => $statusLama,
                'status_baru' => $statusBaru,
                'oleh_id' => $pelaku->id,
            ]);

            $this->catat->handle(
                AksiLog::PpdbKirim,
                ($pertama ? 'mengirim' : 'mengirim ulang')." formulir PPDB {$pendaftaran->nama_lengkap} ({$pendaftaran->nomor})",
                $pendaftaran,
                ['status' => $statusLama->value],
                ['status' => $statusBaru->value, 'nomor' => $pendaftaran->nomor],
                pelaku: $pelaku,
            );

            if ($pertama && $statusBaru === StatusPendaftaran::Dikirim && $pendaftaran->jenis !== JenisPendaftaran::Peralihan) {
                $this->biayaPendaftaran->handle($pendaftaran, $pelaku);
            }

            if ($statusBaru === StatusPendaftaran::DaftarTunggu) {
                $this->kabari->wali($pendaftaran, StatusPendaftaranBerubah::DAFTAR_TUNGGU);
            }

            $this->kabari->staf(new PendaftaranDikirim(
                $pendaftaran->id,
                $pendaftaran->nama_lengkap,
                (string) $pendaftaran->nomor,
                kirimUlang: ! $pertama,
                daftarTunggu: $statusBaru === StatusPendaftaran::DaftarTunggu,
            ));

            return $pendaftaran;
        });
    }

    /**
     * Galat isian wajib dan syarat usia, dengan nama isiannya. Usia hanya diperiksa jika tanggal lahirnya sah.
     *
     * @return array<string, list<string>>
     */
    private function galatIsian(Pendaftaran $pendaftaran): array
    {
        $isian = AturanFormulirPpdb::isianDari($pendaftaran);
        $galat = Validator::make($isian, AturanFormulirPpdb::aturanKirim($isian), AturanFormulirPpdb::pesan(), AturanFormulirPpdb::namaIsian())
            ->errors()
            ->toArray();

        $tahun = $pendaftaran->periode->tahunAjaran;

        if (! isset($galat['tanggal_lahir']) && $pendaftaran->tanggal_lahir !== null && ! SyaratUsiaPpdb::memenuhi($pendaftaran->tanggal_lahir, $tahun)) {
            $galat['tanggal_lahir'] = [SyaratUsiaPpdb::kalimat($tahun)];
        }

        return $galat;
    }

    /**
     * Galat dokumen: semua dokumen wajib periode harus sudah diunggah, dan dokumen yang ditolak harus sudah diganti.
     *
     * @return array<string, list<string>>
     */
    private function galatDokumen(Pendaftaran $pendaftaran): array
    {
        $terunggah = $pendaftaran->dokumen()->get()->keyBy('jenis_dokumen_id');
        $kurang = [];
        $ditolak = [];

        foreach ($pendaftaran->periode->dokumenWajib as $jenis) {
            $dokumen = $terunggah->get($jenis->id);

            if ($dokumen === null) {
                $kurang[] = $jenis->nama;
            } elseif ($dokumen->status === StatusDokumen::Ditolak) {
                $ditolak[] = $jenis->nama;
            }
        }

        $pesan = [];

        if ($kurang !== []) {
            $pesan[] = 'Dokumen belum diunggah: '.implode(', ', $kurang).'.';
        }

        if ($ditolak !== []) {
            $pesan[] = 'Dokumen yang ditolak sekolah belum diganti: '.implode(', ', $ditolak).'.';
        }

        return $pesan === [] ? [] : ['dokumen' => $pesan];
    }

    /**
     * Status setelah pengiriman pertama menurut jenis pendaftaran dan kuota.
     *
     * @throws ValidationException
     */
    private function statusPertama(Pendaftaran $pendaftaran, PeriodePpdb $periode): StatusPendaftaran
    {
        return match ($pendaftaran->jenis) {
            JenisPendaftaran::Peralihan => StatusPendaftaran::Dikirim,
            JenisPendaftaran::Pindahan => $periode->kuotaPenuh()
                ? throw ValidationException::withMessages(['formulir' => 'Kuota periode ini sudah penuh, sehingga murid pindahan tidak dapat didaftarkan.'])
                : StatusPendaftaran::Dikirim,
            JenisPendaftaran::Ppdb => match (true) {
                $periode->status !== StatusPeriodePpdb::Dibuka => throw ValidationException::withMessages(['formulir' => 'Pendaftaran PPDB sudah ditutup, sehingga formulir tidak dapat dikirim.']),
                $periode->kuotaPenuh() => StatusPendaftaran::DaftarTunggu,
                default => StatusPendaftaran::Dikirim,
            },
        };
    }
}
