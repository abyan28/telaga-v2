<?php

namespace App\Support\Portal;

use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Anak yang tertaut ke akun wali dan anak yang sedang dipilih di portal (spec 2.7). Pilihan diingat di sesi, agar
 * Beranda, Tagihan, Absensi, dan Rapor memakai anak yang sama. Semua pembacaan lewat `Akun::anak()`, jadi wali
 * tidak pernah mendapat anak yang bukan miliknya. Kelas ini terdaftar per permintaan (scoped), dan anak dibaca sekali per
 * akun, sehingga bilah atas, penanda menu, dan isi halaman memakai hasil yang sama tanpa kueri tambahan (Task 14.24).
 */
class AnakWali
{
    /** Kunci sesi untuk id anak yang dipilih. */
    public const KUNCI_SESI = 'portal.anak_id';

    /** @var array<int, Collection<int, Murid>> anak per id akun yang sudah dibaca pada permintaan ini */
    private array $muridAkun = [];

    /** @var \WeakReference<Request>|null permintaan tempat anak di atas dibaca */
    private ?\WeakReference $permintaan = null;

    /**
     * Anak yang tertaut ke akun, berurutan nama. `kelas` berisi kelas hari ini, atau label status jika anak
     * tidak punya penempatan yang berlaku (misalnya Lulus atau Calon).
     *
     * @return list<array{id: int, nama: string, kelas: string}>
     */
    public function daftar(Akun $akun): array
    {
        return $this->muridAkun($akun)
            ->map(fn (Murid $murid): array => [
                'id' => $murid->id,
                'nama' => $murid->nama_lengkap,
                'kelas' => $murid->penempatanHariIni?->kelas->nama ?? $murid->status->label(),
            ])
            ->values()
            ->all();
    }

    /**
     * Anak yang sedang dipilih. Jika sesi kosong atau menyimpan anak yang bukan milik akun ini, anak pertama dipakai.
     * Hasilnya null jika akun belum punya anak.
     *
     * @return array{id: int, nama: string, kelas: string}|null
     */
    public function terpilih(Akun $akun): ?array
    {
        $daftar = $this->daftar($akun);
        $id = session(self::KUNCI_SESI);

        foreach ($daftar as $anak) {
            if ($anak['id'] === $id) {
                return $anak;
            }
        }

        return $daftar[0] ?? null;
    }

    /**
     * Murid lengkap untuk anak yang sedang dipilih, atau null jika belum ada anak.
     */
    public function murid(Akun $akun): ?Murid
    {
        $anak = $this->terpilih($akun);

        return $anak === null ? null : $this->muridAkun($akun)->firstWhere('id', $anak['id']);
    }

    /**
     * Sapaan wali di kartu sambutan portal: "Bu" bila nama akun sama dengan nama ibu salah satu anaknya, "Pak" bila sama
     * dengan nama ayah, lalu nama depan akun. Pencocokan memakai nama lengkap, atau nama depan bila nama lengkapnya
     * berbeda. Tanpa kecocokan, hanya nama depan.
     */
    public function sapaan(Akun $akun): string
    {
        $bersihkan = fn (?string $nama): string => Str::of((string) $nama)->squish()->lower()->toString();
        $namaAkun = $bersihkan($akun->nama);
        $depan = Str::before($namaAkun, ' ');
        $panggilan = Str::of((string) $akun->nama)->squish()->before(' ')->toString();

        foreach (['ibu_nama' => 'Bu', 'ayah_nama' => 'Pak'] as $kolom => $sebutan) {
            foreach ($this->muridAkun($akun) as $murid) {
                $nama = $bersihkan($murid->getAttribute($kolom));

                if ($nama !== '' && $nama === $namaAkun) {
                    return "{$sebutan} {$panggilan}";
                }
            }
        }

        foreach (['ibu_nama' => 'Bu', 'ayah_nama' => 'Pak'] as $kolom => $sebutan) {
            foreach ($this->muridAkun($akun) as $murid) {
                $nama = $bersihkan($murid->getAttribute($kolom));

                if ($depan !== '' && $nama !== '' && Str::before($nama, ' ') === $depan) {
                    return "{$sebutan} {$panggilan}";
                }
            }
        }

        return $panggilan;
    }

    /**
     * Anak akun beserta kelas hari ini, berurutan nama, dibaca sekali per akun pada permintaan ini.
     *
     * @return Collection<int, Murid>
     */
    private function muridAkun(Akun $akun): Collection
    {
        // Pada tes, satu aplikasi melayani beberapa permintaan; hasil dari permintaan sebelumnya tidak dipakai lagi.
        if ($this->permintaan?->get() !== request()) {
            $this->muridAkun = [];
            $this->permintaan = \WeakReference::create(request());
        }

        return $this->muridAkun[$akun->id] ??= $akun->anak()
            ->with('penempatanHariIni.kelas')
            ->orderBy('nama_lengkap')
            ->get();
    }

    /**
     * Memilih anak. Id yang bukan anak akun ini ditolak, sehingga permintaan yang dipalsukan tidak berpengaruh.
     *
     * @throws AuthorizationException
     */
    public function pilih(Akun $akun, int $id): void
    {
        if (! $akun->anak()->whereKey($id)->exists()) {
            throw new AuthorizationException('Anak ini tidak tertaut ke akun Anda.');
        }

        session([self::KUNCI_SESI => $id]);
    }

    /**
     * Melupakan anak yang sudah dibaca, misalnya setelah tautan anak berubah pada permintaan yang sama.
     */
    public function lupakan(): void
    {
        $this->muridAkun = [];
    }
}
