<?php

namespace Tests\Feature\Filament;

use App\Filament\Support\AksiBaris;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Aturan aksi baris tabel panel staf (Task 1.11): kapan masuk menu tiga titik.
 */
class AksiBarisTest extends TestCase
{
    /**
     * @return array<string, array{int, int, bool}>
     */
    public static function kasusKelompok(): array
    {
        return [
            'satu aksi, tabel sempit' => [1, 4, false],
            'satu aksi, tabel lebar' => [1, 8, false],
            'dua aksi, tabel sempit' => [2, 5, false],
            'dua aksi, tabel lebar' => [2, 6, true],
            'tiga aksi, tabel sempit' => [3, 4, false],
            'empat aksi, tabel sempit' => [4, 3, true],
            'tanpa jumlah kolom, tiga aksi' => [3, 0, false],
        ];
    }

    #[DataProvider('kasusKelompok')]
    public function test_aturan_menu_tiga_titik(int $jumlahAksi, int $jumlahKolom, bool $diharapkan): void
    {
        $this->assertSame($diharapkan, AksiBaris::perluKelompok($jumlahAksi, $jumlahKolom));
    }

    /**
     * Tombol ikon Filament bermargin negatif (-6 px), sehingga tanpa penghapusan margin tombol aksi berjajar saling
     * tumpang dan ikonnya terlihat mepet (temuan setelah gerbang 2.8). Tampilan tidak dites di peramban, jadi aturan
     * temanya dijaga di sini.
     */
    public function test_tombol_aksi_berjajar_tidak_bermargin_negatif_dan_berjarak(): void
    {
        $tema = (string) file_get_contents(resource_path('css/filament/staf/theme.css'));

        $this->assertMatchesRegularExpression('/\.telaga-aksi\s*\{[^}]*margin:\s*0;/', $tema);
        $this->assertMatchesRegularExpression('/\.fi-ta-actions\s*\{[^}]*gap:\s*0\.25rem;/', $tema);
    }

    public function test_aksi_sedikit_di_tabel_sempit_menjadi_tombol_ikon_berjajar(): void
    {
        $hasil = AksiBaris::susun([EditAction::make(), DeleteAction::make()], 4);

        $this->assertCount(2, $hasil);
        $this->assertContainsOnlyInstancesOf(Action::class, $hasil);
        $this->assertTrue($hasil[0]->isIconButton());
        $this->assertSame('lucide-pen', $hasil[0]->getIcon());
        $this->assertSame('lucide-trash', $hasil[1]->getIcon());
    }

    public function test_aksi_banyak_digabung_dalam_satu_menu_tiga_titik(): void
    {
        $hasil = AksiBaris::susun([EditAction::make(), DeleteAction::make(), Action::make('a'), Action::make('b')], 3);

        $this->assertCount(1, $hasil);
        $this->assertInstanceOf(ActionGroup::class, $hasil[0]);
        $this->assertSame('lucide-ellipsis-vertical', $hasil[0]->getIcon());
        $this->assertCount(4, $hasil[0]->getActions());
    }

    public function test_tombol_hapus_diberi_warna_sorot_bahaya_dan_ubah_warna_utama(): void
    {
        [$ubah, $hapus] = AksiBaris::susun([EditAction::make(), DeleteAction::make()], 4);

        $this->assertStringContainsString('telaga-aksi-ubah', $ubah->getExtraAttributes()['class']);
        $this->assertStringContainsString('telaga-aksi-bahaya', $hapus->getExtraAttributes()['class']);
    }
}
