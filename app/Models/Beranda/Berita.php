<?php

namespace App\Models\Beranda;

use App\Enums\Beranda\StatusBerita;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Berita untuk pengunjung umum (alur 13, db berita). Aturan perubahannya ada di App\Actions\Beranda.
 *
 * @property int $id
 * @property string $judul
 * @property string $slug
 * @property string|null $foto_sampul
 * @property string $isi
 * @property StatusBerita $status
 * @property Carbon|null $terbit_pada
 * @property int $dibuat_oleh_id
 */
#[Table('berita')]
#[Fillable(['judul', 'slug', 'foto_sampul', 'isi', 'status', 'terbit_pada', 'dibuat_oleh_id'])]
class Berita extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return ['status' => StatusBerita::class, 'terbit_pada' => 'datetime'];
    }

    /**
     * Berita Terbit, terbaru di atas.
     *
     * @param  Builder<Berita>  $query
     * @return Builder<Berita>
     */
    public function scopeTerbit(Builder $query): Builder
    {
        return $query->where('status', StatusBerita::Terbit)->orderByDesc('terbit_pada')->orderByDesc('id');
    }

    /**
     * Alamat publik foto sampul, atau null jika tidak ada.
     */
    public function urlSampul(): ?string
    {
        return $this->foto_sampul === null ? null : Storage::disk('public')->url($this->foto_sampul);
    }

    /**
     * Cuplikan teks isi tanpa tanda HTML untuk daftar berita.
     */
    public function cuplikan(int $panjang = 140): string
    {
        $teks = html_entity_decode(strip_tags(str_replace('<', ' <', $this->isi)), ENT_QUOTES | ENT_HTML5);

        return Str::limit(trim((string) preg_replace('/\s+/u', ' ', $teks)), $panjang);
    }
}
