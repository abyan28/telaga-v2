<?php

namespace App\Support\Keuangan;

use App\Models\Kesiswaan\Semester;
use App\Models\Kesiswaan\TahunAjaran;
use Illuminate\Support\Carbon;

/**
 * Periode laporan keuangan (keputusan 191, Task 14.8): Bulan, Semester, Tahun Ajaran, atau Tahun (Januari sampai
 * Desember). Semester dan tahun ajaran dibulatkan ke bulan penuh, dari awal bulan tanggal mulai sampai akhir bulan
 * tanggal selesai, agar transaksi di sela libur antarsemester tetap masuk. Dipakai Laporan Kas, Laporan Tabungan,
 * dan unduhannya.
 */
final class PeriodeLaporan
{
    /** Jenis periode beserta labelnya, urut seperti di pilihan. */
    public const JENIS = [
        'bulan' => 'Bulan',
        'semester' => 'Semester',
        'tahun_ajaran' => 'Tahun Ajaran',
        'tahun' => 'Tahun',
    ];

    /**
     * @param  string  $jenis  salah satu kunci JENIS
     * @param  string  $nilai  `Y-m` untuk bulan, id untuk semester dan tahun ajaran, `Y` untuk tahun
     */
    private function __construct(
        public readonly string $jenis,
        public readonly string $nilai,
        public readonly Carbon $dari,
        public readonly Carbon $sampai,
        public readonly string $nama,
    ) {}

    /**
     * Periode bulan ini, bawaan semua halaman laporan.
     */
    public static function bulanIni(): self
    {
        return self::bulan(today());
    }

    /**
     * Periode satu bulan dari tanggal mana pun di bulan itu.
     */
    public static function bulan(Carbon $tanggal): self
    {
        $awal = $tanggal->copy()->startOfMonth()->startOfDay();

        return new self('bulan', $awal->format('Y-m'), $awal, $awal->copy()->endOfMonth()->startOfDay(), $awal->locale('id')->translatedFormat('F Y'));
    }

    /**
     * Membaca jenis dan nilai dari isian atau alamat. Jenis, nilai, atau data yang tidak dikenal kembali ke bulan ini.
     */
    public static function dari(mixed $jenis, mixed $nilai): self
    {
        $jenis = is_string($jenis) ? $jenis : '';
        $nilai = is_scalar($nilai) ? (string) $nilai : '';

        return match ($jenis) {
            'bulan' => preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $nilai) === 1 ? self::bulan(Carbon::createFromFormat('Y-m-d', $nilai.'-01')->startOfDay()) : self::bulanIni(),
            'semester' => self::semester($nilai) ?? self::bulanIni(),
            'tahun_ajaran' => self::tahunAjaran($nilai) ?? self::bulanIni(),
            'tahun' => preg_match('/^\d{4}$/', $nilai) === 1
                ? new self('tahun', $nilai, Carbon::create((int) $nilai, 1, 1)->startOfDay(), Carbon::create((int) $nilai, 12, 31)->startOfDay(), 'Tahun '.$nilai)
                : self::bulanIni(),
            default => self::bulanIni(),
        };
    }

    /**
     * Pilihan nilai untuk satu jenis: hanya periode yang beririsan dengan tanggal mulai pembukuan sampai hari ini,
     * terbaru di atas. Sebelum ada akun kas, batas awalnya bulan ini.
     *
     * @return array<string, string>
     */
    public static function pilihan(string $jenis): array
    {
        $mulai = app(BukuKas::class)->tanggalMulai()?->copy()->startOfMonth() ?? today()->startOfMonth();
        $hariIni = today();
        $hasil = [];

        if ($jenis === 'bulan') {
            for ($bulan = $hariIni->copy()->startOfMonth(); $bulan->gte($mulai); $bulan = $bulan->copy()->subMonth()) {
                $hasil[$bulan->format('Y-m')] = $bulan->locale('id')->translatedFormat('F Y');
            }
        } elseif ($jenis === 'tahun') {
            for ($tahun = $hariIni->year; $tahun >= $mulai->year; $tahun--) {
                $hasil[(string) $tahun] = (string) $tahun;
            }
        } elseif ($jenis === 'semester') {
            Semester::query()
                ->with('tahunAjaran')
                ->whereDate('tanggal_mulai', '<=', $hariIni->toDateString())
                ->whereDate('tanggal_selesai', '>=', $mulai->toDateString())
                ->orderByDesc('tanggal_mulai')
                ->get()
                ->each(function (Semester $semester) use (&$hasil): void {
                    $hasil[(string) $semester->id] = self::namaSemester($semester);
                });
        } elseif ($jenis === 'tahun_ajaran') {
            TahunAjaran::query()
                ->whereDate('tanggal_mulai', '<=', $hariIni->toDateString())
                ->whereDate('tanggal_selesai', '>=', $mulai->toDateString())
                ->orderByDesc('tanggal_mulai')
                ->get()
                ->each(function (TahunAjaran $tahun) use (&$hasil): void {
                    $hasil[(string) $tahun->id] = 'Tahun Ajaran '.$tahun->nama;
                });
        }

        return $hasil;
    }

    /**
     * Daftar bulan dalam periode (tanggal 1 tiap bulan), dari yang paling awal.
     *
     * @return list<Carbon>
     */
    public function daftarBulan(): array
    {
        $hasil = [];

        for ($bulan = $this->dari->copy()->startOfMonth(); $bulan->lte($this->sampai); $bulan = $bulan->copy()->addMonthNoOverflow()) {
            $hasil[] = $bulan;
        }

        return $hasil;
    }

    /**
     * Apakah periode ini lebih dari satu bulan.
     */
    public function lebihDariSebulan(): bool
    {
        return count($this->daftarBulan()) > 1;
    }

    /**
     * Parameter alamat untuk unduhan laporan periode ini.
     *
     * @return array{periode: string, nilai: string}
     */
    public function parameter(): array
    {
        return ['periode' => $this->jenis, 'nilai' => $this->nilai];
    }

    /**
     * Bagian nama berkas unduhan, misalnya `2027-01`, `tahun-2027`, atau `semester-ganjil-2027-2028`.
     */
    public function namaBerkas(): string
    {
        return $this->jenis === 'bulan' ? $this->nilai : (string) str($this->nama)->slug();
    }

    /**
     * Periode satu semester, atau kosong jika id tidak dikenal.
     */
    private static function semester(string $id): ?self
    {
        $semester = ctype_digit($id) ? Semester::query()->with('tahunAjaran')->find((int) $id) : null;

        return $semester === null ? null : new self(
            'semester',
            $id,
            $semester->tanggal_mulai->copy()->startOfMonth()->startOfDay(),
            $semester->tanggal_selesai->copy()->endOfMonth()->startOfDay(),
            self::namaSemester($semester),
        );
    }

    /**
     * Periode satu tahun ajaran, atau kosong jika id tidak dikenal.
     */
    private static function tahunAjaran(string $id): ?self
    {
        $tahun = ctype_digit($id) ? TahunAjaran::query()->find((int) $id) : null;

        return $tahun === null ? null : new self(
            'tahun_ajaran',
            $id,
            $tahun->tanggal_mulai->copy()->startOfMonth()->startOfDay(),
            $tahun->tanggal_selesai->copy()->endOfMonth()->startOfDay(),
            'Tahun Ajaran '.$tahun->nama,
        );
    }

    /**
     * Nama semester untuk pilihan dan judul, misalnya "Semester Ganjil 2027/2028".
     */
    private static function namaSemester(Semester $semester): string
    {
        return 'Semester '.$semester->jenis->label().' '.($semester->tahunAjaran->nama ?? '');
    }
}
