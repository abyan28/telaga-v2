<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Kesiswaan\HasilKenaikan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Keuangan\Penagihan;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\HitungKeringanan;
use App\Support\Pengaturan;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Membuat SPP satu bulan untuk semua murid yang wajib membayar bulan itu (alur 6, spec 3.2), oleh sistem
 * lewat tugas terjadwal atau oleh Bendahara lewat tombol cadangan. Aman dijalankan ulang: murid yang sudah
 * punya SPP bulan itu dilewati. Murid dengan keringanan SPP yang berlaku bulan itu ditagih setelah potongan (spec 11.14).
 */
class BuatSppBulanan
{
    public function __construct(
        private CatatLog $catat,
        private KabariTagihanBaru $kabari,
        private Pengaturan $pengaturan,
    ) {}

    /**
     * Membuat SPP bulan tertentu dan mengembalikan jumlah tagihan baru. Pelaku kosong berarti sistem.
     *
     * @throws ValidationException jika bulan tidak sah, setelah bulan ini, atau nominal SPP kosong
     */
    public function handle(?Akun $pelaku, mixed $bulan): int
    {
        if ($pelaku !== null) {
            Gate::forUser($pelaku)->authorize('tagihan.kelola');
        }

        $awal = $this->awalBulan($bulan);

        if ($awal->greaterThan(CarbonImmutable::today()->startOfMonth())) {
            throw ValidationException::withMessages(['bulan' => 'SPP bulan yang belum tiba tidak dapat dibuat.']);
        }

        return DB::transaction(function () use ($pelaku, $awal): int {
            // Baris jenis SPP dikunci agar proses terjadwal dan tombol tidak membuat SPP bersamaan.
            $jenis = JenisTagihan::query()->where('kode', KodeJenisTagihan::Spp)->lockForUpdate()->firstOrFail();

            if ($jenis->nominal_bawaan === null) {
                throw ValidationException::withMessages(['bulan' => "Nominal bawaan {$jenis->nama} belum diisi. Isi dulu di halaman Jenis Tagihan."]);
            }

            $akhir = $awal->endOfMonth()->startOfDay();
            $murid = $this->muridWajib($jenis, $awal, $akhir)->orderBy('nama_lengkap')->lockForUpdate()->get();

            if ($murid->isEmpty()) {
                return 0;
            }

            $nama = BuatTagihan::namaBulanan($jenis, $awal);
            $keringanan = HitungKeringanan::sppBerlaku($murid->modelKeys(), $awal);
            $penagihan = Penagihan::query()
                ->where('jenis_tagihan_id', $jenis->id)
                ->whereDate('jatuh_tempo', $akhir->toDateString())
                ->first()
                ?? Penagihan::query()->create([
                    'jenis_tagihan_id' => $jenis->id,
                    'nama' => $nama,
                    'nominal' => $jenis->nominal_bawaan,
                    'jatuh_tempo' => $akhir->toDateString(),
                    'sasaran' => ['jenis' => 'spp_bulanan', 'bulan' => $awal->format('Y-m'), 'label' => "Murid wajib {$nama}"],
                    'dibuat_oleh_id' => $pelaku?->id,
                ]);

            $tagihan = $murid->map(fn (Murid $m): Tagihan => Tagihan::query()->create([
                'murid_id' => $m->id,
                'jenis_tagihan_id' => $jenis->id,
                'penagihan_id' => $penagihan->id,
                'nama' => $penagihan->nama,
                'bulan' => $awal->toDateString(),
                ...HitungKeringanan::kolomTagihan($penagihan->nominal, $keringanan[$m->id] ?? null),
                'jatuh_tempo' => $akhir->toDateString(),
                'dibuat_oleh_id' => $pelaku?->id,
            ])->setRelation('murid', $m));

            $this->catat->handle(
                AksiLog::TagihanSpp,
                "membuat {$penagihan->nama} untuk {$tagihan->count()} murid",
                $penagihan,
                nilaiBaru: ['nama' => $penagihan->nama, 'nominal' => $penagihan->nominal, 'jumlah' => $tagihan->count(), 'dengan_keringanan' => $tagihan->whereNotNull('keringanan_murid_id')->count()],
                dataTambahan: ['murid' => $murid->pluck('nama_lengkap', 'id')->all()],
                pelaku: $pelaku,
            );

            $this->kabari->handle($tagihan);

            return $tagihan->count();
        });
    }

    /**
     * Proses terjadwal: membuat SPP bulan yang sudah waktunya dan belum dibuat, termasuk bulan yang terlewat
     * saat server mati. Mengembalikan jumlah tagihan baru per bulan (kunci `Y-m`).
     *
     * @return array<string, int>
     */
    public function terjadwal(): array
    {
        $hasil = [];

        foreach ($this->bulanTerjadwal() as $bulan) {
            $hasil[$bulan->format('Y-m')] = $this->handle(null, $bulan);
        }

        return $hasil;
    }

    /**
     * Daftar awal bulan yang perlu dibuat proses terjadwal. Bulan ini ikut jika tanggal pengaturan sudah tiba.
     * Tanpa penagihan SPP sebelumnya, hanya bulan ini. Selain itu, semua bulan setelah penagihan SPP terakhir.
     *
     * @return list<CarbonImmutable>
     */
    public function bulanTerjadwal(): array
    {
        $hariIni = CarbonImmutable::today();
        $tanggal = (int) $this->pengaturan->ambil(KunciPengaturan::TanggalBuatSpp);
        $bulanIni = $hariIni->startOfMonth();
        $sampai = $hariIni->day >= $tanggal ? $bulanIni : $bulanIni->subMonthNoOverflow();

        $terakhir = Penagihan::query()
            ->whereHas('jenis', fn (Builder $jenis) => $jenis->where('kode', KodeJenisTagihan::Spp))
            ->max('jatuh_tempo');

        $mulai = $terakhir === null ? $bulanIni : CarbonImmutable::parse($terakhir)->startOfMonth()->addMonthNoOverflow();
        $daftar = [];

        for ($bulan = $mulai; $bulan->lessThanOrEqualTo($sampai); $bulan = $bulan->addMonthNoOverflow()) {
            $daftar[] = $bulan;
        }

        return $daftar;
    }

    /**
     * Bulan yang diperiksa untuk peringatan "SPP belum ditagih": bulan ini jika tanggal pembuatan SPP di Pengaturan
     * sudah tiba, selain itu bulan lalu (Task 14.10, catatan 175).
     */
    public function bulanDiperiksa(): CarbonImmutable
    {
        $hariIni = CarbonImmutable::today();
        $tanggal = (int) $this->pengaturan->ambil(KunciPengaturan::TanggalBuatSpp);

        return $hariIni->day >= $tanggal ? $hariIni->startOfMonth() : $hariIni->startOfMonth()->subMonthNoOverflow();
    }

    /**
     * Ringkasan SPP yang akan dibuat untuk satu bulan, untuk jendela Buat SPP dan butir Beranda Bendahara: nama
     * tagihan, murid yang belum punya SPP bulan itu (urut nama, beserta kelasnya), nominal, dan jatuh tempo. Hanya
     * dua kueri, berapa pun muridnya. Bulan yang tidak sah memberi daftar kosong dan nama kosong.
     *
     * @return array{nama: string, murid: Collection<int, array{nama: string, kelas: string|null}>, nominal: int|null, jatuh_tempo: CarbonImmutable|null}
     */
    public function ringkasan(mixed $bulan): array
    {
        try {
            $awal = $this->awalBulan($bulan);
        } catch (ValidationException) {
            return ['nama' => '', 'murid' => collect(), 'nominal' => null, 'jatuh_tempo' => null];
        }

        $jenis = JenisTagihan::query()->where('kode', KodeJenisTagihan::Spp)->firstOrFail();
        $akhir = $awal->endOfMonth()->startOfDay();
        $murid = $this->muridWajib($jenis, $awal, $akhir)->orderBy('nama_lengkap')->get(['murid.id', 'murid.nama_lengkap']);
        $kelas = PenempatanKelas::query()
            ->berlakuPada(now())
            ->whereIn('murid_id', $murid->modelKeys())
            ->with('kelas')
            ->get()
            ->keyBy('murid_id');

        return [
            'nama' => BuatTagihan::namaBulanan($jenis, $awal),
            'murid' => $murid->map(fn (Murid $m): array => ['nama' => $m->nama_lengkap, 'kelas' => $kelas->get($m->id)?->kelas?->nama]),
            'nominal' => $jenis->nominal_bawaan,
            'jatuh_tempo' => $akhir,
        ];
    }

    /**
     * Murid yang wajib SPP bulan itu dan belum punya SPP bulan itu (termasuk yang Dibatalkan).
     *
     * @return Builder<Murid>
     */
    public function muridWajib(JenisTagihan $jenis, CarbonImmutable $awal, CarbonImmutable $akhir): Builder
    {
        $akhirBulan = $akhir->toDateString();

        return Murid::query()
            ->where(fn (Builder $q) => $q->whereNull('tanggal_aktif')->orWhereDate('tanggal_aktif', '<=', $akhirBulan))
            ->where(fn (Builder $q) => $q
                // Aktif, kecuali yang direncanakan Lulus ke tahun ajaran yang sudah mulai di bulan itu (Keputusan 1).
                ->where(fn (Builder $aktif) => $aktif
                    ->where('status', StatusMurid::Aktif)
                    ->whereDoesntHave('rencanaKenaikan', fn (Builder $rencana) => $rencana
                        ->where('hasil', HasilKenaikan::Lulus)
                        ->whereNull('diterapkan_pada')
                        ->whereHas('tahunAjaran', fn (Builder $tahun) => $tahun->whereDate('tanggal_mulai', '<=', $akhirBulan))))
                // Sudah keluar, tetapi keluarnya di bulan itu atau sesudahnya: SPP bulan keluar tetap ditagih penuh.
                // Tanggal aktif kosong berarti Calon yang mengundurkan diri sebelum mulai bersekolah: tidak ditagih.
                ->orWhere(fn (Builder $keluar) => $keluar
                    ->whereNotNull('tanggal_aktif')
                    ->whereIn('status', [StatusMurid::Lulus, StatusMurid::Pindah, StatusMurid::Keluar])
                    ->whereDate('tanggal_keluar', '>=', $awal->toDateString())))
            ->whereDoesntHave('tagihan', fn (Builder $tagihan) => $tagihan
                ->where('jenis_tagihan_id', $jenis->id)
                ->whereDate('bulan', $awal->toDateString()));
    }

    /**
     * Awal bulan dari isian bulan (misalnya "2027-07" atau tanggal apa pun di bulan itu).
     */
    private function awalBulan(mixed $bulan): CarbonImmutable
    {
        if ($bulan instanceof CarbonInterface) {
            return CarbonImmutable::parse($bulan)->startOfMonth()->startOfDay();
        }

        if (! is_string($bulan) || trim($bulan) === '') {
            throw ValidationException::withMessages(['bulan' => 'Bulan wajib diisi.']);
        }

        try {
            $teks = trim($bulan);

            return CarbonImmutable::parse(preg_match('/^\d{4}-\d{2}$/', $teks) === 1 ? "{$teks}-01" : $teks)->startOfMonth()->startOfDay();
        } catch (Throwable) {
            throw ValidationException::withMessages(['bulan' => 'Bulan tidak dikenali.']);
        }
    }
}
