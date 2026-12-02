<?php

namespace App\Actions\Sistem;

use App\Models\Sistem\Akun;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Membaca dan mengubah notifikasi di sistem milik satu akun (alur 12). Setiap method hanya menyentuh
 * notifikasi milik akun yang diberikan, sehingga akun tidak dapat membaca atau menandai milik akun lain.
 * Tindakan ini tidak dicatat di log: ini data pribadi pengguna, bukan perubahan data sekolah.
 */
class KelolaNotifikasiAkun
{
    /**
     * Notifikasi terbaru untuk lonceng, terbaru di atas, baik yang sudah maupun belum dibaca.
     *
     * @return Collection<int, DatabaseNotification>
     */
    public function terbaru(Akun $akun, int $batas = 8): Collection
    {
        return $akun->notifications()->latest()->limit($batas)->get();
    }

    /**
     * Daftar lengkap untuk halaman notifikasi, terbaru di atas.
     *
     * @return LengthAwarePaginator<int, DatabaseNotification>
     */
    public function daftar(Akun $akun, int $perHalaman = 20): LengthAwarePaginator
    {
        return $akun->notifications()->latest()->paginate($perHalaman);
    }

    /**
     * Jumlah notifikasi yang belum dibaca.
     */
    public function jumlahBelumDibaca(Akun $akun): int
    {
        return $akun->unreadNotifications()->count();
    }

    /**
     * Menandai satu notifikasi sudah dibaca. Notifikasi milik akun lain dianggap tidak ada.
     */
    public function tandaiDibaca(Akun $akun, string $id): void
    {
        $akun->notifications()->whereKey($id)->firstOrFail()->markAsRead();
    }

    /**
     * Menandai semua notifikasi akun sudah dibaca.
     */
    public function tandaiSemuaDibaca(Akun $akun): void
    {
        $akun->unreadNotifications()->update(['read_at' => now()]);
    }

    /**
     * Membuka satu notifikasi: menandainya sudah dibaca, lalu mengembalikan alamat halaman tujuan.
     * Alamat hanya dikembalikan jika berada di situs ini, sehingga notifikasi tidak dapat dipakai
     * untuk mengarahkan pengguna ke situs lain. Null berarti notifikasi hanya memberi kabar.
     */
    public function buka(Akun $akun, string $id): ?string
    {
        $notifikasi = $akun->notifications()->whereKey($id)->firstOrFail();
        $notifikasi->markAsRead();

        $url = $notifikasi->data['url'] ?? null;

        return is_string($url) && $this->dalamSitus($url) ? $url : null;
    }

    /**
     * Alamat dalam situs ini: diawali satu garis miring (bukan dua, yang berarti situs lain), atau memakai
     * host aplikasi.
     */
    private function dalamSitus(string $url): bool
    {
        if (Str::startsWith($url, '//') || Str::contains($url, ['\\', "\n", "\r"])) {
            return false;
        }

        if (Str::startsWith($url, '/')) {
            return true;
        }

        $host = parse_url($url, PHP_URL_HOST);

        return is_string($host) && in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)
            && strcasecmp($host, (string) parse_url((string) config('app.url'), PHP_URL_HOST)) === 0;
    }
}
