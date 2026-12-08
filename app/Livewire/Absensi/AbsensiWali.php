<?php

namespace App\Livewire\Absensi;

use App\Actions\Absensi\BatalkanPengajuanIzin;
use App\Enums\Kesiswaan\StatusMurid;
use App\Livewire\Concerns\PilihTahunGrafik;
use App\Models\Absensi\PengajuanIzin;
use App\Models\Kesiswaan\Semester;
use App\Models\Sistem\Akun;
use App\Support\Absensi\RekapAbsensi;
use App\Support\Grafik\GrafikWali;
use App\Support\Portal\AnakWali;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Halaman Absensi portal wali (alur 8, Absensi yang dilihat wali; ui 8): rekap anak yang dipilih per bulan, tanggal
 * anak tidak hadir beserta statusnya, dan pengajuan izin atau sakit beserta statusnya. Wali dapat membatalkan pengajuan
 * yang belum diproses. Bulan tidak dapat dibuka melewati bulan ini atau sebelum semester pertama.
 */
class AbsensiWali extends Component
{
    use PilihTahunGrafik;

    /** Jumlah pengajuan terbaru yang ditampilkan. */
    public const JUMLAH_PENGAJUAN = 10;

    /** Bulan yang ditampilkan, berbentuk Y-m. Kosong berarti bulan ini. */
    #[Url(as: 'bulan', except: '')]
    public string $bulan = '';

    /**
     * Memilih anak yang ditampilkan.
     */
    public function pilihAnak(int $id, AnakWali $anakWali): void
    {
        $anakWali->pilih($this->akun(), $id);
    }

    /**
     * Pindah ke bulan sebelumnya, selama belum melewati semester paling awal.
     */
    public function bulanSebelumnya(RekapAbsensi $rekap): void
    {
        $sebelumnya = $this->bulanTampil()->subMonthNoOverflow();

        if ($sebelumnya->gte($this->bulanPertama())) {
            $this->bulan = $sebelumnya->format('Y-m');
        }
    }

    /**
     * Pindah ke bulan berikutnya, paling jauh bulan ini.
     */
    public function bulanBerikutnya(): void
    {
        $berikutnya = $this->bulanTampil()->addMonthNoOverflow();

        if ($berikutnya->lte(today()->startOfMonth())) {
            $this->bulan = $berikutnya->format('Y-m');
        }
    }

    /**
     * Membatalkan pengajuan yang masih Diajukan.
     */
    public function batalkan(int $id, BatalkanPengajuanIzin $batal): void
    {
        $pengajuan = PengajuanIzin::query()->find($id);

        if ($pengajuan === null) {
            return;
        }

        try {
            $batal->handle($this->akun(), $pengajuan);
        } catch (ValidationException $galat) {
            $this->dispatch('toast', pesan: (string) collect($galat->errors())->flatten()->first(), jenis: 'galat');

            return;
        } catch (AuthorizationException) {
            abort(404);
        }

        $this->dispatch('toast', pesan: 'Pengajuan dibatalkan.', jenis: 'sukses');
    }

    /**
     * Menampilkan halaman.
     */
    public function render(AnakWali $anakWali, RekapAbsensi $rekap, GrafikWali $grafik): View
    {
        $akun = $this->akun();
        $murid = $anakWali->murid($akun);
        $bulan = $this->bulanTampil();
        [$saringanTahun, $tahun] = $this->tahunGrafik();

        return view('livewire.absensi.absensi-wali', [
            'saringanTahun' => $saringanTahun,
            'grafikKehadiran' => $murid === null || $tahun === null ? null : $grafik->kehadiran($murid, $tahun),
            'daftarAnak' => $anakWali->daftar($akun),
            'terpilih' => $anakWali->terpilih($akun),
            'bulanTampil' => $bulan,
            'adaSebelumnya' => $bulan->copy()->subMonthNoOverflow()->gte($this->bulanPertama()),
            'adaBerikutnya' => $bulan->lt(today()->startOfMonth()),
            'rekap' => $murid === null ? null : $rekap->perMuridBulan($murid, $bulan),
            'bolehMengajukan' => $murid !== null && $murid->status === StatusMurid::Aktif,
            'pengajuan' => $murid === null ? collect() : PengajuanIzin::query()->where('murid_id', $murid->id)
                ->orderByDesc('id')->limit(self::JUMLAH_PENGAJUAN)->get(),
        ])->layout('components.layouts.portal', ['judul' => 'Absensi']);
    }

    /**
     * Awal bulan yang ditampilkan. Isian yang bukan bulan yang sah, atau bulan di masa depan, dianggap bulan ini.
     */
    private function bulanTampil(): Carbon
    {
        $ini = today()->startOfMonth();
        $dipilih = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->bulan) === 1 ? Carbon::createFromFormat('!Y-m', $this->bulan) : null;

        return $dipilih === null || $dipilih->gt($ini) ? $ini : $dipilih;
    }

    /**
     * Bulan paling awal yang dapat dibuka: bulan mulai semester paling awal, atau bulan ini jika belum ada semester.
     */
    private function bulanPertama(): Carbon
    {
        $awal = Semester::query()->min('tanggal_mulai');

        return $awal === null ? today()->startOfMonth() : Carbon::parse($awal)->startOfMonth();
    }

    /**
     * Akun yang sedang masuk.
     */
    private function akun(): Akun
    {
        $akun = Auth::user();
        assert($akun instanceof Akun);

        return $akun;
    }
}
