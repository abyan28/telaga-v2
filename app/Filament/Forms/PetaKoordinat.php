<?php

namespace App\Filament\Forms;

use App\Actions\Kesiswaan\AturanIsianMurid;
use App\Enums\Sistem\KunciPengaturan;
use App\Support\Pengaturan;
use Closure;
use Filament\Schemas\Components\Component;

/**
 * Peta Leaflet pemilih koordinat untuk formulir panel staf (Task 14.18): mengetuk peta atau menggeser pin mengisi isian
 * lintang dan bujur di formulir yang sama, dan mengetik koordinat memindahkan pin. Isian lintang dan bujur tetap ada dan
 * dirender oleh pemanggil. Skrip petanya (`resources/js/peta-lokasi.js`) diambil peramban hanya saat peta tampil (lihat
 * view-nya), jadi halaman panel lain tidak memuatnya.
 */
class PetaKoordinat extends Component
{
    protected string $view = 'filament.forms.peta-koordinat';

    protected string $isianLintang = 'lintang';

    protected string $isianBujur = 'bujur';

    protected ?string $isianRadius = null;

    protected bool $denganLokasiSaya = false;

    protected bool $hanyaIndonesia = false;

    protected string $judulPin = 'Geser pin ke lokasi yang dituju';

    protected string $labelPeta = 'Peta untuk memilih koordinat';

    protected string $tujuan = 'lokasi yang dituju';

    /** @var array{0: float, 1: float}|Closure|null */
    protected array|Closure|null $pusat = null;

    final public function __construct() {}

    /**
     * Membuat peta baru.
     */
    public static function make(): static
    {
        $static = app(static::class);
        $static->configure();
        $static->columnSpanFull();

        return $static;
    }

    /**
     * Nama isian lintang, bujur, dan (opsional) radius dalam meter di formulir yang sama. Isian di dalam kelompok titik
     * boleh bertitik, misalnya `titik_peta.lintang`.
     */
    public function isian(string $lintang = 'lintang', string $bujur = 'bujur', ?string $radius = null): static
    {
        $this->isianLintang = $lintang;
        $this->isianBujur = $bujur;
        $this->isianRadius = $radius;

        return $this;
    }

    /**
     * Menampilkan tombol Pakai Lokasi Saya (membaca lokasi perangkat).
     */
    public function denganLokasiSaya(bool $nilai = true): static
    {
        $this->denganLokasiSaya = $nilai;

        return $this;
    }

    /**
     * Membatasi titik ke wilayah Indonesia, sama dengan aturan koordinat rumah murid. Tanpa ini batasnya selebar dunia.
     */
    public function hanyaIndonesia(bool $nilai = true): static
    {
        $this->hanyaIndonesia = $nilai;

        return $this;
    }

    /**
     * Nama pin dan peta untuk pembaca layar, serta tempat yang dipilih untuk pesan ("ketuk peta di rumah anak").
     */
    public function judul(string $judulPin, string $labelPeta, ?string $tujuan = null): static
    {
        $this->judulPin = $judulPin;
        $this->labelPeta = $labelPeta;
        $this->tujuan = $tujuan ?? $this->tujuan;

        return $this;
    }

    /**
     * Pusat awal peta saat koordinat belum terisi, bawaannya titik sekolah dari Pengaturan.
     *
     * @param  array{0: float, 1: float}|Closure|null  $pusat
     */
    public function pusat(array|Closure|null $pusat): static
    {
        $this->pusat = $pusat;

        return $this;
    }

    /**
     * Pusat awal peta: titik yang diberikan, atau titik sekolah dari Pengaturan.
     *
     * @return array{0: float, 1: float}
     */
    public function getPusat(): array
    {
        $pusat = $this->evaluate($this->pusat);

        if (is_array($pusat)) {
            return [(float) $pusat[0], (float) $pusat[1]];
        }

        $titik = app(Pengaturan::class)->ambil(KunciPengaturan::TitikPeta);

        return [(float) $titik['lintang'], (float) $titik['bujur']];
    }

    /**
     * Opsi untuk komponen Alpine `petaLokasi`: jalur properti Livewire isian, batas, dan nama pin.
     *
     * @return array<string, mixed>
     */
    public function getOpsiPeta(): array
    {
        $awalan = $this->getContainer()->getStatePath();
        $jalur = fn (?string $nama): ?string => $nama === null ? null : (filled($awalan) ? "{$awalan}.{$nama}" : $nama);

        return [
            'jalur' => [
                'lintang' => $jalur($this->isianLintang),
                'bujur' => $jalur($this->isianBujur),
                'radius' => $jalur($this->isianRadius),
            ],
            'batas' => $this->hanyaIndonesia
                ? ['lintang' => [AturanIsianMurid::LINTANG_MIN, AturanIsianMurid::LINTANG_MAKS], 'bujur' => [AturanIsianMurid::BUJUR_MIN, AturanIsianMurid::BUJUR_MAKS]]
                : ['lintang' => [-90, 90], 'bujur' => [-180, 180]],
            'pusat' => $this->getPusat(),
            'judulPin' => $this->judulPin,
            'tujuan' => $this->tujuan,
        ];
    }

    /**
     * Apakah tombol Pakai Lokasi Saya tampil.
     */
    public function adaLokasiSaya(): bool
    {
        return $this->denganLokasiSaya;
    }

    /**
     * Label peta untuk pembaca layar.
     */
    public function getLabelPeta(): string
    {
        return $this->labelPeta;
    }
}
