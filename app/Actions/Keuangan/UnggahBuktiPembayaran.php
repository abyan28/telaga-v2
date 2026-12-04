<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Actions\Sistem\SimpanBerkas;
use App\Enums\Keuangan\CaraPembayaran;
use App\Enums\Keuangan\MetodePembayaran;
use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisBerkas;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\Pembayaran;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use App\Support\Berkas\BerkasTersimpan;
use App\Support\Keuangan\AturanPembayaran;
use App\Support\Keuangan\PembagianPembayaran;
use App\Support\Rupiah;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Wali mengunggah bukti transfer (alur 6, cara 1). Wali memilih tagihan anaknya sendiri, lalu mengisi jumlah, tanggal
 * transfer, bank asal, rekening tujuan, dan foto bukti. Status menjadi Menunggu verifikasi, dan Bendahara dikabari.
 * Halaman portalnya dibuat Task 3.9.
 */
class UnggahBuktiPembayaran
{
    public function __construct(
        private CatatLog $catat,
        private SimpanBerkas $simpan,
        private AturanPembayaran $aturan,
        private KabariPembayaran $kabari,
    ) {}

    /**
     * Menyimpan bukti dari isian: `tagihan` (id), `jumlah`, `tanggal_bayar` (tanggal transfer), `bank_asal`,
     * dan `akun_kas_id` (rekening tujuan).
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $wali, array $data, ?UploadedFile $bukti): Pembayaran
    {
        $isian = Validator::make([...$data, 'bukti' => $bukti], [
            'tagihan' => ['required', 'array', 'min:1'],
            'tagihan.*' => ['integer'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'tanggal_bayar' => ['required', 'date', 'before_or_equal:today'],
            'bank_asal' => ['required', 'string', 'max:50'],
            'akun_kas_id' => ['required', 'integer'],
            'bukti' => ['required', 'file'],
        ], [
            'tagihan.required' => 'Pilih minimal satu tagihan.',
            'jumlah.min' => 'Jumlah bayar minimal Rp1.',
            'tanggal_bayar.before_or_equal' => 'Tanggal transfer tidak boleh setelah hari ini.',
            'bukti.required' => 'Foto bukti transfer wajib diunggah.',
        ], [
            'tagihan' => 'Tagihan', 'jumlah' => 'Jumlah', 'tanggal_bayar' => 'Tanggal Transfer', 'bank_asal' => 'Bank Asal',
            'akun_kas_id' => 'Rekening Tujuan', 'bukti' => 'Bukti Transfer',
        ])->validate();

        $idAnak = $wali->anak()->pluck('murid.id')->all();
        $jumlah = (int) $isian['jumlah'];
        $tanggal = Carbon::parse($isian['tanggal_bayar'])->startOfDay();
        assert($bukti instanceof UploadedFile);

        return $this->simpan->handle($bukti, JenisBerkas::BuktiTransfer, function (BerkasTersimpan $berkas) use ($wali, $isian, $idAnak, $jumlah, $tanggal) {
            $akun = AkunKas::query()->tujuanWali()->find($isian['akun_kas_id']);

            if ($akun === null) {
                throw ValidationException::withMessages(['akun_kas_id' => 'Pilih rekening tujuan dari daftar rekening sekolah.']);
            }

            $this->aturan->periksaTanggal($tanggal, $akun);

            $tagihan = $this->aturan->kunciTagihan($isian['tagihan']);

            // Batas data wali: hanya tagihan anak yang tertaut ke akunnya (alur 1), atau biaya pendaftaran PPDB yang
            // pendaftarannya milik akun ini (spec 4.3).
            if ($tagihan->contains(fn (Tagihan $t): bool => $t->murid_id === null
                ? $t->pendaftaran?->akun_id !== $wali->id
                : ! in_array($t->murid_id, $idAnak, false))) {
                throw new AuthorizationException('Tagihan ini bukan milik anak Anda.');
            }

            PembagianPembayaran::periksaTagihan($tagihan);
            PembagianPembayaran::periksaSatuKeluarga($tagihan);
            $this->aturan->periksaTanpaBuktiMenunggu($tagihan);
            $pembagian = PembagianPembayaran::periksa($tagihan, PembagianPembayaran::usulan($tagihan, $jumlah), $jumlah, 'jumlah');

            // Wali hanya mencentang tagihan yang dibayarnya, jadi setiap tagihan yang dicentang harus mendapat bagian.
            $tertinggal = $tagihan->first(fn (Tagihan $t): bool => ! isset($pembagian[$t->id]));

            if ($tertinggal !== null) {
                throw ValidationException::withMessages(['jumlah' => "Jumlah transfer tidak cukup untuk {$tertinggal->label()}. Hapus centang tagihan itu atau periksa jumlahnya."]);
            }

            $pembayaran = Pembayaran::query()->create([
                'cara' => CaraPembayaran::UnggahWali,
                'metode' => MetodePembayaran::Transfer,
                'jumlah' => $jumlah,
                'tanggal_bayar' => $tanggal->toDateString(),
                'bank_asal' => trim((string) $isian['bank_asal']),
                'bukti' => $berkas->lokasi,
                'akun_kas_id' => $akun->id,
                'akun_id' => $wali->id,
                'dicatat_oleh_id' => $wali->id,
                'status' => StatusPembayaran::MenungguVerifikasi,
            ]);

            foreach ($pembagian as $idTagihan => $bagian) {
                $pembayaran->pembagian()->create(['tagihan_id' => $idTagihan, 'jumlah' => $bagian]);
            }

            $this->catat->handle(
                AksiLog::PembayaranUnggah,
                'mengunggah bukti transfer '.Rupiah::format($jumlah).' untuk '.CatatPembayaran::ringkas($tagihan, $pembagian),
                $pembayaran,
                nilaiBaru: ['jumlah' => $jumlah, 'tanggal_bayar' => $tanggal->toDateString(), 'akun_kas' => $akun->nama, 'pembagian' => $pembagian, 'bukti' => $berkas->lokasi],
                pelaku: $wali,
            );

            $this->kabari->buktiBaru($pembayaran);

            return $pembayaran;
        });
    }
}
