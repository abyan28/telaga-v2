<?php

namespace App\Actions\Beranda;

use App\Actions\Sistem\CatatLog;
use App\Actions\Sistem\HapusBerkas;
use App\Actions\Sistem\SimpanBerkas;
use App\Enums\Beranda\StatusBerita;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisBerkas;
use App\Models\Beranda\Berita;
use App\Models\Sistem\Akun;
use App\Support\Beranda\HtmlBerita;
use App\Support\Berkas\BerkasTersimpan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Menambah atau mengubah berita (alur 13). Izin `situs.kelola`. Isinya dibersihkan, dan berita baru berstatus Draf.
 * Alamat (slug) mengikuti judul selama berita belum pernah terbit.
 */
class SimpanBerita
{
    /** Panjang HTML isi terbanyak, di bawah batas kolom TEXT. */
    private const BATAS_HURUF = 20000;

    public function __construct(private SimpanBerkas $simpan, private HapusBerkas $hapus, private CatatLog $catat) {}

    /**
     * Menyimpan dari isian `judul`, `isi`, dan `foto_sampul`. `foto_sampul` berupa berkas baru, lokasi yang sedang
     * dipakai (tidak berubah), atau kosong (sampul dibuang).
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, array $data, ?Berita $berita = null): Berita
    {
        Gate::forUser($pelaku)->authorize('situs.kelola');

        $data['judul'] = trim((string) ($data['judul'] ?? ''));
        $isian = Validator::make($data, [
            'judul' => ['required', 'string', 'max:150'],
            'isi' => ['required', 'string', 'max:'.self::BATAS_HURUF],
        ], [
            'isi.required' => 'Isi berita wajib diisi.',
            'isi.max' => 'Isi berita terlalu panjang.',
        ], ['judul' => 'Judul'])->validate();

        $isi = HtmlBerita::bersihkan($isian['isi']);

        if (trim(str_replace("\u{00A0}", ' ', html_entity_decode(strip_tags($isi), ENT_QUOTES | ENT_HTML5))) === '') {
            throw ValidationException::withMessages(['isi' => 'Isi berita wajib diisi.']);
        }

        $sampul = $data['foto_sampul'] ?? null;
        $lama = $berita?->foto_sampul;

        if ($sampul instanceof UploadedFile) {
            return $this->simpan->handle($sampul, JenisBerkas::FotoSitus,
                fn (BerkasTersimpan $tersimpan): Berita => $this->tulis($pelaku, $berita, $isian['judul'], $isi, $tersimpan->lokasi), $lama);
        }

        // Selain berkas baru, hanya sampul yang sedang dipakai yang dapat dipertahankan.
        $tetap = is_string($sampul) && $sampul !== '' && $sampul === $lama ? $lama : null;

        return DB::transaction(function () use ($pelaku, $berita, $isian, $isi, $tetap, $lama): Berita {
            $hasil = $this->tulis($pelaku, $berita, $isian['judul'], $isi, $tetap);

            if ($tetap === null) {
                $this->hapus->handle(JenisBerkas::FotoSitus->disk(), $lama);
            }

            return $hasil;
        });
    }

    /**
     * Menulis baris berita dan lognya. Dipanggil di dalam transaksi.
     */
    private function tulis(Akun $pelaku, ?Berita $berita, string $judul, string $isi, ?string $sampul): Berita
    {
        if ($berita === null) {
            $baru = Berita::query()->create([
                'judul' => $judul,
                'slug' => $this->slug($judul),
                'foto_sampul' => $sampul,
                'isi' => $isi,
                'status' => StatusBerita::Draf,
                'dibuat_oleh_id' => $pelaku->id,
            ]);
            $this->catat->handle(AksiLog::BeritaSimpan, "menambah berita {$judul}", $baru, nilaiBaru: $this->ringkasan($baru), pelaku: $pelaku);

            return $baru;
        }

        $berita = Berita::query()->lockForUpdate()->findOrFail($berita->id);
        $lama = $this->ringkasan($berita);

        $berita->update([
            'judul' => $judul,
            'slug' => $berita->terbit_pada === null && $judul !== $berita->judul ? $this->slug($judul, $berita->id) : $berita->slug,
            'foto_sampul' => $sampul,
            'isi' => $isi,
        ]);
        [$nilaiLama, $nilaiBaru] = $this->catat->bandingkan($lama, $this->ringkasan($berita));

        if ($nilaiBaru !== []) {
            $this->catat->handle(AksiLog::BeritaSimpan, "mengubah berita {$judul}", $berita, $nilaiLama, $nilaiBaru, pelaku: $pelaku);
        }

        return $berita;
    }

    /**
     * Alamat unik dari judul, diberi akhiran angka jika sudah dipakai.
     */
    private function slug(string $judul, ?int $kecuali = null): string
    {
        $dasar = rtrim(Str::limit(Str::slug($judul), 150, ''), '-') ?: 'berita';
        $slug = $dasar;

        for ($ke = 2; Berita::query()->where('slug', $slug)->when($kecuali, fn ($q) => $q->whereKeyNot($kecuali))->exists(); $ke++) {
            $slug = "{$dasar}-{$ke}";
        }

        return $slug;
    }

    /**
     * Isi berita untuk log. Isinya dicatat sebagai sidik agar log tidak membengkak.
     *
     * @return array<string, mixed>
     */
    private function ringkasan(Berita $berita): array
    {
        return ['judul' => $berita->judul, 'slug' => $berita->slug, 'foto_sampul' => $berita->foto_sampul, 'isi' => md5($berita->isi)];
    }
}
