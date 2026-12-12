<?php

namespace Database\Seeders;

use App\Actions\Keuangan\CatatPembayaran;
use App\Actions\Ppdb\BuatTagihanPendaftaran;
use App\Actions\Ppdb\BukaPeriodePpdb;
use App\Actions\Ppdb\MintaPerbaikan;
use App\Actions\Ppdb\PeriksaDokumen;
use App\Actions\Ppdb\SyaratUsiaPpdb;
use App\Actions\Sistem\AmbilNomorUrut;
use App\Enums\Ppdb\JenisPendaftaran;
use App\Enums\Ppdb\KodeJenisDokumen;
use App\Enums\Ppdb\StatusDokumen;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Enums\Sistem\JenisBerkas;
use App\Models\Ppdb\DokumenPendaftaran;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Ppdb\RiwayatPendaftaran;
use App\Models\Sistem\Akun;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Data contoh pemeriksaan PPDB (spec 4.3): lima pendaftaran fiktif pada periode contoh, yaitu Dikirim belum bayar,
 * Dikirim lunas siap diperiksa, Perlu perbaikan, Daftar tunggu, dan Diterima. Kata sandi akun calon wali contoh `password`. Dokumennya gambar polos buatan GD.
 * Pendaftaran dibuat langsung agar tidak bergantung pada data wilayah, lalu pembayaran dan keputusan lewat action.
 * Hanya untuk pengembangan.
 */
class PendaftaranContohSeeder extends Seeder
{
    /**
     * Membuat pendaftaran contoh jika belum ada pendaftaran dan periode contoh sudah ada.
     */
    public function run(): void
    {
        $admin = Akun::query()->where('username', 'admin')->first();
        $operator = Akun::query()->where('username', 'operator')->first() ?? $admin;
        $bendahara = Akun::query()->where('username', 'bendahara')->first() ?? $admin;
        $periode = PeriodePpdb::query()->with(['tahunAjaran', 'dokumenWajib'])->latest('id')->first();

        if ($admin === null || $periode === null || Pendaftaran::query()->exists()) {
            return;
        }

        if ($periode->status === StatusPeriodePpdb::Draf && PeriodePpdb::dibuka() === null) {
            app(BukaPeriodePpdb::class)->handle($admin, $periode);
        }

        $contoh = [
            ['Aisyah Putri Contoh', 'P', 'belum_bayar'],
            ['Bima Saputra Contoh', 'L', 'siap'],
            ['Citra Lestari Contoh', 'P', 'perbaikan'],
            ['Dimas Pratama Contoh', 'L', 'tunggu'],
            ['Eka Ramadhan Contoh', 'L', 'diterima'],
        ];

        foreach ($contoh as $urutan => [$nama, $kelamin, $keadaan]) {
            $pendaftaran = $this->buat($periode, $urutan + 1, $nama, $kelamin, $keadaan === 'tunggu');

            if ($keadaan === 'belum_bayar' || $keadaan === 'tunggu') {
                continue;
            }

            app(CatatPembayaran::class)->handle($bendahara, [
                'tagihan' => [$pendaftaran->tagihanBiayaPendaftaran()?->id],
                'jumlah' => $pendaftaran->tagihanBiayaPendaftaran()?->nominal,
                'metode' => 'tunai',
                'tanggal_bayar' => today()->toDateString(),
                'keterangan' => 'Contoh biaya pendaftaran PPDB.',
            ]);

            if ($keadaan === 'perbaikan') {
                $dokumen = $pendaftaran->dokumen()->firstOrFail();
                app(PeriksaDokumen::class)->handle($operator, $dokumen, StatusDokumen::Ditolak->value, 'Gambar kurang jelas.');
                app(MintaPerbaikan::class)->handle($operator, $pendaftaran, 'Mohon unggah ulang dokumen yang buram.');
            }

            if ($keadaan === 'diterima') {
                foreach ($pendaftaran->dokumen()->get() as $dokumen) {
                    app(PeriksaDokumen::class)->handle($operator, $dokumen, StatusDokumen::Diterima->value);
                }
            }
        }
    }

    /**
     * Membuat satu pendaftaran Dikirim (atau Daftar tunggu) milik calon wali contoh baru, lengkap dengan dokumen dan
     * tagihan biaya pendaftarannya.
     */
    private function buat(PeriodePpdb $periode, int $urutan, string $nama, string $kelamin, bool $tunggu): Pendaftaran
    {
        $wali = Akun::query()->firstOrCreate(['username' => "calonwali{$urutan}"], [
            'nama' => 'Orang Tua '.Str::before($nama, ' '),
            'email' => "calonwali{$urutan}@contoh.test",
            'no_hp' => '0812000030'.str_pad((string) $urutan, 2, '0', STR_PAD_LEFT),
            'password' => 'password',
            'status' => Akun::STATUS_AKTIF,
        ]);

        $lahir = Carbon::create($periode->tahunAjaran->tanggal_mulai->year - 5, 3, $urutan);
        $status = $tunggu ? StatusPendaftaran::DaftarTunggu : StatusPendaftaran::Dikirim;

        $pendaftaran = Pendaftaran::query()->create([
            'nomor' => sprintf('%d-%04d', $tahun = $periode->tahunAjaran->tanggal_mulai->year, app(AmbilNomorUrut::class)->handle("pendaftaran:{$tahun}")),
            'periode_ppdb_id' => $periode->id,
            'akun_id' => $wali->id,
            'diisi_oleh_id' => $wali->id,
            'jenis' => JenisPendaftaran::Ppdb,
            'tingkat_id' => SyaratUsiaPpdb::usulanTingkat($lahir, $periode->tahunAjaran)->id,
            'status' => $status,
            'nama_lengkap' => $nama,
            'nik' => '99000000000000'.sprintf('%02d', $urutan),
            'jenis_kelamin' => $kelamin,
            'tanggal_lahir' => $lahir->toDateString(),
            'data_formulir' => [
                'nama_panggilan' => Str::before($nama, ' '),
                'agama' => 'islam',
                'tempat_lahir' => 'Kota Contoh',
                'kewarganegaraan' => 'wni',
                'alamat_jalan' => "Jalan Contoh No. {$urutan}",
                'ayah_status' => 'hidup',
                'ayah_nama' => 'Ayah '.Str::before($nama, ' '),
                'ibu_status' => 'hidup',
                'ibu_nama' => 'Ibu '.Str::before($nama, ' '),
                'ibu_no_hp' => '0800000000'.sprintf('%02d', $urutan),
            ],
            'dikirim_pada' => now()->subDays(6 - $urutan),
        ]);

        RiwayatPendaftaran::query()->create(['pendaftaran_id' => $pendaftaran->id, 'status_lama' => StatusPendaftaran::Draf, 'status_baru' => $status, 'oleh_id' => $wali->id]);

        foreach ($periode->dokumenWajib as $jenis) {
            $berkas = $jenis->kodeBawaan() === KodeJenisDokumen::FotoAnak ? JenisBerkas::FotoAnak : JenisBerkas::DokumenPpdb;

            $lokasi = $berkas->folder().'/'.now()->format('Y/m').'/'.Str::random(40).'.jpg';
            Storage::disk($berkas->disk())->put($lokasi, $this->gambar($jenis->nama));

            DokumenPendaftaran::query()->create([
                'pendaftaran_id' => $pendaftaran->id,
                'jenis_dokumen_id' => $jenis->id,
                'berkas' => $lokasi,
                'nama_berkas_asli' => Str::slug($jenis->nama).'.jpg',
                'ukuran' => Storage::disk($berkas->disk())->size($lokasi),
                'status' => StatusDokumen::Menunggu,
            ]);
        }

        if (! $tunggu) {
            app(BuatTagihanPendaftaran::class)->handle($pendaftaran, $wali, kabari: false);
        }

        return $pendaftaran->refresh();
    }

    /**
     * Gambar JPG polos bertuliskan nama dokumen, dibuat dengan GD.
     */
    private function gambar(string $judul): string
    {
        $gd = imagecreatetruecolor(400, 300);
        imagefill($gd, 0, 0, (int) imagecolorallocate($gd, 240, 240, 240));
        imagestring($gd, 5, 20, 140, strtoupper($judul).' CONTOH', (int) imagecolorallocate($gd, 30, 64, 175));
        ob_start();
        imagejpeg($gd, null, 85);

        return (string) ob_get_clean();
    }
}
