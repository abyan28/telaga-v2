<?php

namespace App\Livewire\Absensi;

use App\Actions\Absensi\BatalkanPengajuanIzin;
use App\Enums\Kesiswaan\StatusMurid;
use App\Filament\Support\DenganKalenderBulan;
use App\Livewire\Concerns\PilihTahunGrafik;
use App\Models\Absensi\PengajuanIzin;
use App\Models\Kesiswaan\Semester;
use App\Models\Sistem\Akun;
use App\Support\Grafik\GrafikWali;
use App\Support\Kalender\KalenderAnak;
use App\Support\Portal\AnakWali;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Halaman Absensi portal wali (alur 8, Absensi yang dilihat wali; ui 8; Task 14.25): kalender bulanan anak yang dipilih
 * (`<x-kalender-bulan>`, satu kueri absensi per bulan), rekap lima kotak, dan pengajuan izin atau sakit beserta statusnya.
 * Wali dapat membatalkan pengajuan yang belum diproses. Bulan tidak dapat dibuka melewati bulan ini atau sebelum semester pertama.
 */
class AbsensiWali extends Component
{
    use DenganKalenderBulan;
    use PilihTahunGrafik;

    /** Jumlah pengajuan terbaru yang ditampilkan. */
    public const JUMLAH_PENGAJUAN = 10;

    /** Bulan yang ditampilkan, berbentuk Y-m. Kosong berarti bulan ini. Digeser tombol panah kalender (`DenganKalenderBulan`). */
    #[Url(as: 'bulan', except: '')]
    public string $bulan = '';

    /**
     * Hanya properti `bulan` yang boleh digeser dari peramban.
     *
     * @return list<string>
     */
    protected function propertiBulanKalender(): array
    {
        return ['bulan'];
    }

    /**
     * Bulan paling awal (bulan mulai semester paling awal) dan paling akhir (bulan ini) yang dapat dibuka.
     *
     * @return array{0: string, 1: string}
     */
    protected function batasBulanKalender(string $properti): array
    {
        return [$this->bulanPertama()->format('Y-m'), today()->format('Y-m')];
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
    public function render(AnakWali $anakWali, KalenderAnak $kalender, GrafikWali $grafik): View
    {
        $akun = $this->akun();
        $murid = $anakWali->murid($akun);
        $bulan = $this->awalBulanKalender('bulan');
        [$saringanTahun, $tahun] = $this->tahunGrafik();
        $terpilih = $anakWali->terpilih($akun);
        $namaAnak = $terpilih === null ? '' : AnakWali::namaDepan($terpilih['nama']);
        $isi = $murid === null ? null : $kalender->susun($murid, $bulan);

        return view('livewire.absensi.absensi-wali', [
            'saringanTahun' => $saringanTahun,
            'grafikKehadiran' => $murid === null || $tahun === null ? null : $grafik->kehadiran($murid, $tahun),
            'terpilih' => $terpilih,
            'namaAnak' => $namaAnak,
            'bulanTampil' => $bulan,
            'batas' => $this->batasBulanKalender('bulan'),
            'sel' => $isi['sel'] ?? [],
            'ket' => $isi['ket'] ?? [],
            'hitungan' => $isi['hitungan'] ?? null,
            'hariEfektif' => $isi === null ? 0 : array_sum($isi['hitungan']),
            'bolehMengajukan' => $murid !== null && $murid->status === StatusMurid::Aktif,
            'pengajuan' => $murid === null ? collect() : PengajuanIzin::query()->where('murid_id', $murid->id)
                ->orderByDesc('id')->limit(self::JUMLAH_PENGAJUAN)->get(),
        ])->layout('components.layouts.portal', ['judul' => 'Absensi'.($namaAnak === '' ? '' : ' '.$namaAnak), 'lebar' => 'penuh', 'remahJudul' => false]);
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
