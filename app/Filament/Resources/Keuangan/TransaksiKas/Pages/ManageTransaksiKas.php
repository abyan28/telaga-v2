<?php

namespace App\Filament\Resources\Keuangan\TransaksiKas\Pages;

use App\Actions\Keuangan\CatatKas;
use App\Actions\Keuangan\PindahDana;
use App\Enums\Keuangan\ArahKategori;
use App\Enums\Keuangan\JenisTransaksiKas;
use App\Filament\Resources\Keuangan\TransaksiKas\TransaksiKasResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Keuangan\TransaksiKas;
use App\Support\Keuangan\RingkasanKeuangan;
use App\Support\Rupiah;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

/**
 * Daftar catatan kas dengan tombol Catat Uang Masuk, Catat Uang Keluar, dan Pindah Dana.
 */
class ManageTransaksiKas extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = TransaksiKasResource::class;

    /**
     * Isi halaman: strip kartu yang mengikuti saringan tabel, lalu tabel catatan.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.keuangan.strip-catatan-kas')->viewData(fn (): array => ['kartu' => $this->kartu()]),
            EmbeddedTable::make(),
        ]);
    }

    /**
     * Empat kartu strip (Task 14.11): Saldo Akhir, Uang Masuk, Uang Keluar, dan Selisih, mengikuti saringan tabel (cari,
     * akun, jenis, kategori, bulan). Uang masuk dan keluar hanya jenis masuk dan keluar, baris koreksi bertanda
     * kebalikan, dan satu kueri agregat tanpa memuat baris. Saldo Akhir adalah saldo akun yang disaring (semua akun bila
     * tanpa saringan akun) pada akhir bulan yang disaring, paling lambat hari ini.
     *
     * @return list<array<string, string|null>>
     */
    public function kartu(): array
    {
        $agregat = $this->getFilteredTableQuery()
            ->toBase()
            ->reorder()
            ->selectRaw("COALESCE(SUM(CASE WHEN transaksi_kas.jenis = 'masuk' THEN transaksi_kas.nominal * (CASE WHEN transaksi_kas.membatalkan_id IS NULL THEN 1 ELSE -1 END) ELSE 0 END), 0) AS masuk")
            ->selectRaw("COALESCE(SUM(CASE WHEN transaksi_kas.jenis = 'keluar' THEN transaksi_kas.nominal * (CASE WHEN transaksi_kas.membatalkan_id IS NULL THEN 1 ELSE -1 END) ELSE 0 END), 0) AS keluar")
            ->first();
        $masuk = (int) ($agregat->masuk ?? 0);
        $keluar = (int) ($agregat->keluar ?? 0);
        $selisih = $masuk - $keluar;

        $akunId = $this->tableFilters['akun']['value'] ?? null;
        $bulan = $this->tableFilters['bulan']['value'] ?? null;
        $acuan = filled($bulan) && preg_match('/^\d{4}-\d{2}$/', (string) $bulan) === 1 ? Carbon::parse($bulan.'-01')->endOfMonth()->startOfDay() : today();
        $acuan = $acuan->gt(today()) ? today() : $acuan;
        $saldo = (new RingkasanKeuangan)->saldoAkun(filled($akunId) ? (int) $akunId : null, $acuan);

        return [
            ['kunci' => 'saldo-akhir', 'judul' => 'Saldo Akhir', 'nilai' => Rupiah::format($saldo), 'ikon' => 'lucide-landmark', 'keterangan' => (filled($akunId) ? 'Akun terpilih' : 'Semua akun').' · '.$acuan->format('d/m/Y')],
            ['kunci' => 'masuk', 'judul' => 'Uang Masuk', 'nilai' => '+'.Rupiah::format($masuk), 'ikon' => 'lucide-arrow-down-left', 'warna' => 'success'],
            ['kunci' => 'keluar', 'judul' => 'Uang Keluar', 'nilai' => '−'.Rupiah::format($keluar), 'ikon' => 'lucide-arrow-up-right', 'warna' => 'danger'],
            ['kunci' => 'selisih', 'judul' => 'Selisih', 'nilai' => ($selisih >= 0 ? '+' : '−').Rupiah::format(abs($selisih)), 'ikon' => 'lucide-scale', 'warna' => $selisih >= 0 ? 'success' : 'danger', 'keterangan' => 'Masuk dikurangi keluar'],
        ];
    }

    /**
     * Tiga tombol pencatatan. Tampilannya dipindah ke bilah alat kartu tabel oleh Datatable.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            $this->tombolCatat(JenisTransaksiKas::Masuk),
            $this->tombolCatat(JenisTransaksiKas::Keluar),
            Action::make('pindahDana')
                ->label('Pindah Dana')
                ->icon('lucide-arrow-left-right')
                ->color('gray')
                ->visible(fn (): bool => Gate::allows('create', TransaksiKas::class))
                ->modalHeading('Pindah Dana')
                ->modalDescription('Misalnya menyetor uang tunai ke bank. Bukan uang masuk atau keluar sekolah.')
                ->modalWidth(Width::Large)
                ->schema(TransaksiKasResource::formulirPindah())
                ->modalSubmitActionLabel('Simpan')
                ->action(function (array $data): void {
                    JalankanAksi::coba(fn () => app(PindahDana::class)->handle(JalankanAksi::pelaku(), $data));
                    Notification::make()->success()->title('Pindah dana dicatat.')->send();
                }),
        ];
    }

    /**
     * Tombol Catat Uang Masuk atau Catat Uang Keluar.
     */
    private function tombolCatat(JenisTransaksiKas $jenis): Action
    {
        $masuk = $jenis === JenisTransaksiKas::Masuk;

        return Action::make($masuk ? 'catatMasuk' : 'catatKeluar')
            ->label($masuk ? 'Catat Uang Masuk' : 'Catat Uang Keluar')
            ->icon($masuk ? 'lucide-arrow-down-to-line' : 'lucide-arrow-up-from-line')
            ->color($masuk ? 'primary' : 'gray')
            ->visible(fn (): bool => Gate::allows('create', TransaksiKas::class))
            ->modalHeading($masuk ? 'Catat Uang Masuk' : 'Catat Uang Keluar')
            ->modalWidth(Width::Large)
            ->schema(TransaksiKasResource::formulirCatat($masuk ? ArahKategori::Masuk : ArahKategori::Keluar))
            ->modalSubmitActionLabel('Simpan')
            ->action(function (array $data) use ($jenis, $masuk): void {
                $nota = $data['nota'] ?? null;
                $nota = is_array($nota) ? reset($nota) : $nota;
                unset($data['nota']);

                JalankanAksi::coba(fn () => app(CatatKas::class)->handle(
                    JalankanAksi::pelaku(),
                    [...$data, 'jenis' => $jenis->value],
                    $nota instanceof UploadedFile ? $nota : null,
                ));
                Notification::make()->success()->title($masuk ? 'Uang masuk dicatat.' : 'Uang keluar dicatat.')->send();
            });
    }
}
