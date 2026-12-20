<?php

namespace App\Actions\Sistem;

use App\Models\Absensi\AbsensiPegawai;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\Semester;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Rapor\Rapor;
use App\Models\Sistem\Akun;
use App\Notifications\Absensi\LupaAbsenPulang;
use App\Notifications\Rapor\RaporTerbit;
use App\Support\Absensi\KalenderSekolah;
use App\Support\Ekspor\PengikatNilaiAman;
use App\Support\Impor\PilihanMuridImpor;
use App\Support\Impor\TemplateSaldoTabungan;
use App\Support\Impor\TemplateTunggakan;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;

/**
 * Menyiapkan keadaan data yang bergantung pada waktu untuk pengujian manual (bagian N `docs/skenario-uji.md`),
 * misalnya pegawai yang tidak absen kemarin atau tanggal pembagian rapor yang belum tiba. Hanya boleh berjalan di
 * komputer pengembang: menolak lingkungan produksi dan basis data selain `telaga` dan `telaga_test`.
 */
class SiapkanDataUji
{
    /** Butir yang tersedia beserta penjelasan singkatnya. */
    public const BUTIR = [
        'N1' => 'Pegawai `gurub1` tidak punya catatan absen pada hari kerja terakhir (Tanpa keterangan)',
        'N2' => 'Pegawai `gurua2` sudah absen Masuk, belum Pulang, jam pulang resminya 30 menit lagi (pengingat belum waktunya)',
        'N3' => 'Pegawai `gurua2` sudah absen Masuk, belum Pulang, jam pulang resminya 90 menit lalu (pengingat sudah waktunya)',
        'N4' => 'Tanggal pembagian rapor semester berjalan diundur menjadi besok, rapor Terbit belum dikabarkan',
        'N5' => 'Tanggal pembagian rapor semester berjalan dimajukan menjadi hari ini, lalu wali dikabari',
        'N6' => 'Tahun ajaran berikutnya mulai 14 hari lagi, lalu pengingat aktivasi dikirim',
        'N7' => 'Tahun ajaran berikutnya sudah lewat tanggal mulainya 3 hari, lalu pengingat aktivasi dikirim',
        'N8' => 'Periode PPDB yang Dibuka sudah lewat tanggal tutup kemarin, lalu penutupan otomatis dijalankan',
        'N9' => 'Membuat berkas impor tunggakan dan saldo awal tabungan untuk murid Impor Satu (setelah C21) di pengujian/berkas-impor',
    ];

    /** Basis data yang boleh disentuh. */
    private const BASIS_DATA_BOLEH = ['telaga', 'telaga_test'];

    /** Kunci cache tempat nilai asli disimpan agar dapat dipulihkan. */
    private const KUNCI_PULIH = 'siapkan-uji.pulih.';

    /**
     * Menjalankan satu butir (atau memulihkannya) dan mengembalikan baris laporan untuk ditampilkan.
     *
     * @return list<string>
     */
    public function handle(string $butir, bool $pulihkan = false): array
    {
        $this->pastikanAman();

        if (! array_key_exists($butir, self::BUTIR)) {
            throw new InvalidArgumentException('Butir tidak dikenal. Pilihan: '.implode(', ', array_keys(self::BUTIR)).'.');
        }

        if ($pulihkan) {
            return $this->pulihkan($butir);
        }

        return DB::transaction(fn (): array => match ($butir) {
            'N1' => $this->tanpaKeterangan(),
            'N2' => $this->pengingatPulang(30),
            'N3' => $this->pengingatPulang(-90),
            'N4' => $this->tanggalPembagian(1),
            'N5' => $this->tanggalPembagian(0),
            'N6' => $this->mulaiTahunBerikutnya(14),
            'N7' => $this->mulaiTahunBerikutnya(-3),
            'N9' => $this->berkasImporKeuangan(),
            default => $this->tutupPeriode(),
        });
    }

    /**
     * Menolak lingkungan produksi dan basis data yang bukan milik pengembang.
     */
    private function pastikanAman(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('Perintah ini tidak boleh dijalankan di produksi.');
        }

        $basis = DB::connection()->getDatabaseName();

        if (! in_array($basis, self::BASIS_DATA_BOLEH, true)) {
            throw new RuntimeException("Basis data \"{$basis}\" bukan basis data pengembang. Perintah dihentikan.");
        }
    }

    /**
     * Mengambil akun berdasarkan username atau menghentikan perintah dengan pesan yang jelas.
     */
    private function akun(string $username): Akun
    {
        return Akun::query()->where('username', $username)->first()
            ?? throw new RuntimeException("Akun {$username} tidak ada. Jalankan data uji lebih dulu.");
    }

    /**
     * N1: menghapus catatan absen hari kerja terakhir sebelum hari ini milik `gurub1`, dan memastikan pegawai itu
     * sudah wajib absen pada hari itu.
     *
     * @return list<string>
     */
    private function tanpaKeterangan(): array
    {
        $akun = $this->akun('gurub1');
        $kalender = app(KalenderSekolah::class);
        $hari = today()->subDay();

        for ($i = 0; $i < 60 && ! $kalender->hariKerja($hari); $i++) {
            $hari->subDay();
        }

        if (! $kalender->hariKerja($hari)) {
            throw new RuntimeException('Tidak ditemukan hari kerja dalam 60 hari terakhir.');
        }

        AbsensiPegawai::query()->where('akun_id', $akun->id)->whereDate('tanggal', $hari)->delete();
        $akun->forceFill(['wajib_absen' => true, 'wajib_absen_sejak' => $hari->toDateString()])->save();

        return ["Catatan absen {$akun->nama} (gurub1) pada {$hari->format('d/m/Y')} dihapus. Hari itu harus tampil Tanpa keterangan."];
    }

    /**
     * N2 dan N3: membuat catatan hari ini untuk `gurua2` yang sudah Masuk dan belum Pulang, lalu menjalankan pengingat.
     *
     * @return list<string>
     */
    private function pengingatPulang(int $menitKePulang): array
    {
        $akun = $this->akun('gurua2');
        $resmi = now()->addMinutes($menitKePulang);

        $akun->notifications()->where('type', LupaAbsenPulang::class)->where('created_at', '>=', today())->delete();
        $akun->forceFill(['wajib_absen' => true, 'wajib_absen_sejak' => $akun->wajib_absen_sejak ?? today()->toDateString()])->save();

        AbsensiPegawai::query()->updateOrCreate(
            ['akun_id' => $akun->id, 'tanggal' => today()->toDateString()],
            [
                'jam_masuk' => '06:55:00',
                'jam_pulang' => null,
                'jenis_ketidakhadiran_id' => null,
                'jam_masuk_resmi' => '07:00:00',
                'jam_pulang_resmi' => $resmi->format('H:i:s'),
                'keterangan' => null,
            ],
        );

        return [
            "{$akun->nama} (gurua2): Masuk 06:55, belum Pulang, jam pulang resmi {$resmi->format('H:i')}.",
            ...$this->jalankan('telaga:ingatkan-absen-pulang'),
        ];
    }

    /**
     * N4 dan N5: mengubah tanggal pembagian rapor semester yang sedang berjalan. Notifikasi rapor lama dihapus dan
     * tanda sudah dikabarkan dikosongkan agar hasilnya terlihat jelas. Hari ini langsung menjalankan pengabaran.
     *
     * @return list<string>
     */
    private function tanggalPembagian(int $hariDariSekarang): array
    {
        $semester = Semester::query()
            ->whereDate('tanggal_mulai', '<=', today())
            ->whereDate('tanggal_selesai', '>=', today())
            ->first() ?? throw new RuntimeException('Tidak ada semester yang sedang berjalan hari ini.');

        $tanggal = today()->addDays($hariDariSekarang);
        $semester->forceFill(['tanggal_pembagian_rapor' => $tanggal->toDateString()])->save();

        $rapor = Rapor::query()->where('semester_id', $semester->id)->where('status', 'terbit')->with('murid.wali')->get();

        Rapor::query()->whereIn('id', $rapor->pluck('id'))->update(['email_dikirim_pada' => null]);

        foreach ($rapor->flatMap(fn (Rapor $r) => $r->murid->wali)->unique('id') as $wali) {
            $wali->notifications()->where('type', RaporTerbit::class)->delete();
        }

        $laporan = ["Tanggal pembagian rapor {$semester->jenis->label()} diubah menjadi {$tanggal->format('d/m/Y')}. Rapor Terbit di semester ini: {$rapor->count()}."];

        if ($rapor->isEmpty()) {
            $laporan[] = 'Belum ada rapor Terbit. Selesaikan E1 lebih dulu.';
        }

        return $hariDariSekarang === 0 ? [...$laporan, ...$this->jalankan('telaga:kabari-rapor')] : $laporan;
    }

    /**
     * N6 dan N7: memajukan atau melewatkan tanggal mulai tahun ajaran berikutnya, lalu menjalankan pengingat.
     * Tanggal asli disimpan agar dapat dipulihkan dengan `--pulihkan`.
     *
     * @return list<string>
     */
    private function mulaiTahunBerikutnya(int $hariDariSekarang): array
    {
        $tahun = TahunAjaran::berikutnya() ?? throw new RuntimeException('Tidak ada tahun ajaran berstatus Disiapkan.');

        $this->simpanAsli('tahun', ['id' => $tahun->id, 'tanggal_mulai' => $tahun->tanggal_mulai->toDateString()]);

        $tanggal = today()->addDays($hariDariSekarang);
        $tahun->forceFill(['tanggal_mulai' => $tanggal->toDateString()])->save();

        Akun::query()->eachById(fn (Akun $akun) => $akun->notifications()
            ->where('type', 'like', '%AktivasiTahunAjaranBelum')->where('created_at', '>=', today())->delete());

        return [
            "Tahun ajaran {$tahun->nama} dibuat mulai {$tanggal->format('d/m/Y')}.",
            ...$this->jalankan('telaga:ingatkan-aktivasi-tahun-ajaran'),
        ];
    }

    /**
     * N8: membuat periode PPDB yang Dibuka lewat tanggal tutup kemarin, lalu menjalankan penutupan otomatis.
     *
     * @return list<string>
     */
    private function tutupPeriode(): array
    {
        $periode = PeriodePpdb::query()->where('status', 'dibuka')->with('tahunAjaran')->first()
            ?? throw new RuntimeException('Tidak ada periode PPDB yang berstatus Dibuka.');

        $this->simpanAsli('periode', ['id' => $periode->id, 'tanggal_tutup' => $periode->tanggal_tutup?->toDateString()]);
        $periode->forceFill(['tanggal_tutup' => today()->subDay()->toDateString()])->save();

        return [
            "Periode {$periode->nama()} dibuat lewat tanggal tutup (kemarin).",
            ...$this->jalankan('telaga:tutup-periode-ppdb'),
        ];
    }

    /**
     * N9: menulis berkas impor tunggakan (benar dan salah) dan saldo awal tabungan untuk murid `Impor Satu`. Teks
     * pilihan murid memuat id murid, sehingga berkasnya baru dapat dibuat sesudah murid itu ada (C21).
     *
     * @return list<string>
     */
    private function berkasImporKeuangan(): array
    {
        $murid = Murid::query()->where('nama_lengkap', 'Impor Satu')->with('penempatanHariIni.kelas')->first()
            ?? throw new RuntimeException('Murid "Impor Satu" belum ada. Kerjakan C21 lebih dulu.');

        $label = PilihanMuridImpor::label($murid);
        $folder = (string) config('telaga.folder_berkas_uji', base_path('pengujian/berkas-impor'));
        File::ensureDirectoryExists($folder);

        $berkas = [
            'impor-tunggakan-berhasil.xlsx' => [TemplateTunggakan::LEMBAR_DATA, ['Murid', 'Jenis Tagihan', 'Nama Tagihan', 'Bulan SPP', 'Sisa Tagihan', 'Jatuh Tempo', 'Keterangan'], [
                [$label, 'SPP', '', '10/2026', '160000', '', 'SPP lama'],
            ]],
            'impor-tunggakan-salah.xlsx' => [TemplateTunggakan::LEMBAR_DATA, ['Murid', 'Jenis Tagihan', 'Nama Tagihan', 'Bulan SPP', 'Sisa Tagihan', 'Jatuh Tempo', 'Keterangan'], [
                [$label, 'SPP', '', '10/2026', 'abc', '', ''],
                [$label, 'SPP', '', '12/2026', '160000', '', ''],
            ]],
            'impor-saldo-awal-berhasil.xlsx' => [TemplateSaldoTabungan::LEMBAR_DATA, ['Murid', 'Saldo Awal'], [
                [$label, '25000'],
            ]],
        ];

        $laporan = ["Murid: {$label}"];

        foreach ($berkas as $nama => [$lembar, $judul, $baris]) {
            $buku = PengikatNilaiAman::bukuBaru();
            $buku->getActiveSheet()->setTitle($lembar);
            $buku->createSheet()->setTitle('Petunjuk');

            foreach ([$judul, ...$baris] as $r => $isi) {
                foreach ($isi as $k => $nilai) {
                    $buku->getActiveSheet()->setCellValueExplicit([$k + 1, $r + 1], $nilai, DataType::TYPE_STRING);
                }
            }

            (new Xlsx($buku))->save("{$folder}/{$nama}");
            $laporan[] = "{$folder}/{$nama}";
        }

        return $laporan;
    }

    /**
     * Memulihkan nilai asli yang disimpan oleh butir yang mengubah tanggal tahun ajaran atau periode PPDB.
     *
     * @return list<string>
     */
    private function pulihkan(string $butir): array
    {
        $kunci = match ($butir) {
            'N6', 'N7' => 'tahun',
            'N8' => 'periode',
            default => throw new InvalidArgumentException("Butir {$butir} tidak punya yang perlu dipulihkan."),
        };

        $asli = Cache::pull(self::KUNCI_PULIH.$kunci);

        if (! is_array($asli)) {
            return ['Tidak ada nilai asli yang tersimpan. Tidak ada yang dipulihkan.'];
        }

        if ($kunci === 'tahun') {
            TahunAjaran::query()->whereKey($asli['id'])->update(['tanggal_mulai' => $asli['tanggal_mulai']]);

            return ["Tanggal mulai tahun ajaran dikembalikan ke {$asli['tanggal_mulai']}."];
        }

        PeriodePpdb::query()->whereKey($asli['id'])->update(['tanggal_tutup' => $asli['tanggal_tutup']]);

        return ['Tanggal tutup periode PPDB dikembalikan. Statusnya tetap seperti sekarang: bila Ditutup, tekan Buka Kembali.'];
    }

    /**
     * Menyimpan nilai asli sekali saja, supaya menjalankan butir dua kali tidak menimpa nilai yang sebenarnya.
     *
     * @param  array<string, mixed>  $nilai
     */
    private function simpanAsli(string $kunci, array $nilai): void
    {
        Cache::add(self::KUNCI_PULIH.$kunci, $nilai, now()->addDays(30));
    }

    /**
     * Menjalankan perintah artisan lain dan mengembalikan keluarannya sebagai baris laporan.
     *
     * @return list<string>
     */
    private function jalankan(string $perintah): array
    {
        Artisan::call($perintah);

        return ["Dijalankan: {$perintah}", trim(Artisan::output()) ?: '(tanpa keluaran)'];
    }
}
