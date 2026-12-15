<?php

namespace Database\Seeders;

use App\Enums\Keuangan\KelompokBank;
use App\Models\Keuangan\Bank;
use Illuminate\Database\Seeder;

/**
 * Memasang daftar bank dan dompet digital (spec 13.1, daftar nama disetujui 2026-12-16). Aman diulang (upsert per nama)
 * dan boleh dijalankan di produksi: php artisan db:seed --class=BankBawaanSeeder --force
 */
class BankBawaanSeeder extends Seeder
{
    /**
     * Nama per kelompok. Nama yang dipakai adalah nama terbaru yang dikenal wali; bank yang baru berganti nama
     * diberi keterangan nama lamanya agar mudah dicari.
     *
     * @var array<string, list<string>>
     */
    public const DAFTAR = [
        'bank' => [
            'Bank BRI', 'Bank Mandiri', 'Bank BNI', 'Bank BTN', 'Bank Syariah Indonesia (BSI)', 'Bank BCA', 'Bank CIMB Niaga',
            'Bank Danamon', 'Bank Permata', 'Bank Maybank Indonesia', 'Bank Panin', 'Bank OCBC', 'Bank UOB Indonesia', 'Bank Mega',
            'Bank KB Indonesia', 'Bank Muamalat', 'Bank Sinarmas', 'Bank SMBC Indonesia (dulu BTPN)', 'Bank Woori Saudara',
            'Bank HSBC Indonesia', 'Bank DBS Indonesia', 'Bank Artha Graha', 'Bank Mayapada', 'Bank Bumi Arta', 'Bank JTrust Indonesia',
            'Bank Ganesha', 'KBank Indonesia (dulu Bank Maspion)', 'Bank Shinhan Indonesia', 'Bank KEB Hana Indonesia', 'Bank Nobu',
            'Bank Victoria', 'Bank MNC Internasional', 'Bank Mandiri Taspen', 'Bank Sahabat Sampoerna', 'Bank Ina Perdana',
            'Bank China Construction Bank Indonesia', 'Bank QNB Indonesia', 'Bank Capital Indonesia', 'Bank Multiarta Sentosa',
            'Bank Mestika Dharma',
        ],
        'bank_digital' => [
            'Bank Jago', 'SeaBank', 'blu by BCA Digital', 'Allo Bank', 'Bank Neo Commerce', 'Bank Raya', 'Superbank', 'Hibank',
            'Krom Bank', 'Bank Amar', 'Bank Aladin Syariah', 'Bank Saqu', 'Bank Oke Indonesia',
        ],
        'bank_syariah' => [
            'Bank BCA Syariah', 'Bank Mega Syariah', 'Bank BTPN Syariah', 'Bank Panin Dubai Syariah', 'Bank Jabar Banten Syariah',
            'Bank Syariah Nasional (BSN)', 'KB Bank Syariah', 'Bank Nano Syariah',
        ],
        'bank_daerah' => [
            'Bank BJB', 'Bank Jakarta', 'Bank BPD DIY', 'Bank Jateng', 'Bank Jatim', 'Bank Jambi', 'Bank Aceh Syariah', 'Bank Sumut',
            'Bank Nagari', 'Bank Riau Kepri Syariah', 'Bank Sumsel Babel', 'Bank Lampung', 'Bank Kalsel', 'Bank Kalbar', 'Bank Kaltimtara',
            'Bank Kalteng', 'Bank Sulselbar', 'Bank SulutGo', 'Bank NTB Syariah', 'Bank BPD Bali', 'Bank NTT', 'Bank Maluku Malut',
            'Bank Papua', 'Bank Bengkulu', 'Bank Sulteng', 'Bank Sultra', 'Bank Banten',
        ],
        'dompet_digital' => ['GoPay', 'OVO', 'DANA', 'ShopeePay', 'LinkAja', 'iSaku', 'DOKU'],
    ];

    /**
     * Menambah nama yang belum ada dan memperbarui jenis dan kelompok yang sudah ada, tanpa menggandakan.
     */
    public function run(): void
    {
        foreach (self::DAFTAR as $kode => $daftar) {
            $kelompok = KelompokBank::from($kode);

            foreach ($daftar as $nama) {
                Bank::query()->updateOrCreate(['nama' => $nama], ['jenis' => $kelompok->jenis(), 'kelompok' => $kelompok]);
            }
        }
    }
}
