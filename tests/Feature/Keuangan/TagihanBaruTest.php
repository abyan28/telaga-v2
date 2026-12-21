<?php

namespace Tests\Feature\Keuangan;

use App\Actions\Keuangan\BuatPenagihan;
use App\Actions\Keuangan\BuatTagihan;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use App\Notifications\Keuangan\TagihanBaru;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataTagihanUji;
use Tests\TestCase;

/**
 * Kabar tagihan baru ke wali lewat notifikasi di sistem dan email (alur 6 Email ke wali, alur 12).
 */
class TagihanBaruTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use DataTagihanUji;
    use RefreshDatabase;

    private Akun $bendahara;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-05-10 09:00:00');
        Notification::fake();
        $this->bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create();
    }

    public function test_wali_dengan_dua_anak_di_satu_penagihan_menerima_satu_kabar_beremail(): void
    {
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $kelas = $this->buatKelas($tahun);
        $aisyah = $this->buatMurid(['nama_lengkap' => 'Aisyah']);
        $bima = $this->buatMurid(['nama_lengkap' => 'Bima']);
        $citra = $this->buatMurid(['nama_lengkap' => 'Citra']);
        $dimas = $this->buatMurid(['nama_lengkap' => 'Dimas']);

        foreach ([$aisyah, $bima, $citra, $dimas] as $murid) {
            $this->tempatkan($murid, $kelas, '2026-07-12');
        }

        $ibu = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $ibu->anak()->attach([$aisyah->id, $bima->id]);
        $ayahBima = Akun::factory()->berperan(PeranBawaan::Wali)->belumAktif()->create();
        $ayahBima->anak()->attach($citra->id);
        $nonaktif = Akun::factory()->berperan(PeranBawaan::Wali)->nonaktifManual()->create();
        $nonaktif->anak()->attach($dimas->id);

        app(BuatPenagihan::class)->handle($this->bendahara, [
            'jenis_tagihan_id' => $this->jenis(KodeJenisTagihan::BiayaKegiatan)->id,
            'nama' => 'Outbound',
            'nominal' => 75000,
            'jatuh_tempo' => '2027-06-15',
            'sasaran' => BuatPenagihan::SASARAN_KELAS,
            'kelas_id' => [$kelas->id],
        ]);

        Notification::assertSentToTimes($ibu, TagihanBaru::class, 1);
        Notification::assertSentTo($ibu, TagihanBaru::class, function (TagihanBaru $n) use ($ibu): bool {
            return $n->judul() === 'Tagihan baru: Outbound'
                && $n->pesan() === 'Tagihan Outbound untuk Aisyah (Rp75.000), Bima (Rp75.000), jatuh tempo 15/06/2027.'
                && $n->via($ibu) === ['database', 'mail'];
        });
        Notification::assertSentToTimes($ayahBima, TagihanBaru::class, 1);
        Notification::assertNotSentTo($nonaktif, TagihanBaru::class);
    }

    public function test_tagihan_satuan_mengabari_wali_murid_itu(): void
    {
        $murid = $this->buatMurid(['nama_lengkap' => 'Citra']);
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $wali->anak()->attach($murid->id);

        app(BuatTagihan::class)->handle($this->bendahara, [
            'murid_id' => $murid->id,
            'jenis_tagihan_id' => $this->jenis(KodeJenisTagihan::Spp)->id,
            'bulan' => '2027-05',
            'nominal' => 160000,
        ]);

        Notification::assertSentTo($wali, TagihanBaru::class, fn (TagihanBaru $n): bool => $n->judul() === 'Tagihan baru: SPP Mei 2027'
            && str_contains($n->pesan(), 'jatuh tempo 31/05/2027'));
    }
}
