<?php

namespace App\Filament\Support;

use Filament\Resources\Resource;
use Livewire\Attributes\Url;

/**
 * Untuk halaman rincian yang dibuka dari tabel bertab (Task 14.6, keputusan 161): breadcrumb memuat tab asal sebagai
 * satu rute yang dapat diklik, menuju daftar dengan tab, pencarian, filter, urutan, dan halaman seperti saat baris diklik
 * (parameter `dari` dari TabAsal::tautan()). Tanpa parameter itu (notifikasi, tautan langsung), tab diturunkan dari status
 * datanya. Setelah itu tab disimpan di properti Livewire sehingga tidak berubah walau status berubah oleh sebuah aksi.
 */
trait DenganTabAsal
{
    /** Query daftar asal (lihat TabAsal); ikut di alamat halaman. */
    #[Url(as: 'dari')]
    public ?string $tabAsal = null;

    /**
     * Data daftar asal: kelas resource, label tab menurut kunci, dan kunci tab yang diturunkan dari status data.
     * `$asal` bernilai awalan daftar bila ada (misalnya "calon"), atau null untuk daftar bawaan halaman.
     *
     * @return array{resource: class-string<\Filament\Resources\Resource>, label: array<string, string>, bawaan: string}
     */
    abstract protected function daftarAsal(?string $asal): array;

    /**
     * Menyisipkan rute tab asal sebelum rute terakhir (nama atau nomor data).
     *
     * @param  array<string|int, string>  $rute
     * @return array<string|int, string>
     */
    protected function sisipTabAsal(array $rute): array
    {
        $query = TabAsal::baca($this->tabAsal);
        $asal = isset($query['asal']) ? (string) $query['asal'] : null;
        $daftar = $this->daftarAsal($asal);
        $tab = (string) ($query['tab'] ?? '');

        if (! array_key_exists($tab, $daftar['label'])) {
            $tab = $daftar['bawaan'];
            $query['tab'] = $tab;
        }

        // Disimpan agar tetap menunjuk tab asal setelah status berubah oleh sebuah aksi.
        $this->tabAsal = http_build_query($query);
        unset($query['asal']);

        $url = $daftar['resource']::getUrl('index', $query);

        $hasil = [];
        $terakhir = array_key_last($rute);

        foreach ($rute as $kunci => $label) {
            if ($kunci === $terakhir) {
                $hasil[$url] = $daftar['label'][$tab];
            }

            $hasil[$kunci] = $label;
        }

        return $hasil;
    }
}
