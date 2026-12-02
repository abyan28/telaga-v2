<?php

namespace App\Models\Sistem;

use App\Enums\Sistem\JenisToken;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Tautan aktivasi, aktivasi ulang, atau konfirmasi ganti email.
 * Yang disimpan hanya hash token, sehingga tautan tidak dapat dibuat ulang dari database.
 *
 * @property int $id
 * @property int $akun_id
 * @property JenisToken $jenis
 * @property string $token_hash
 * @property string|null $email_tujuan
 * @property Carbon $kedaluwarsa_pada
 * @property Carbon|null $dipakai_pada
 */
#[Table('token_akun')]
#[Fillable(['akun_id', 'jenis', 'token_hash', 'email_tujuan', 'kedaluwarsa_pada'])]
class TokenAkun extends Model
{
    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis' => JenisToken::class,
            'kedaluwarsa_pada' => 'datetime',
            'dipakai_pada' => 'datetime',
        ];
    }

    /**
     * Akun pemilik tautan.
     *
     * @return BelongsTo<Akun, $this>
     */
    public function akun(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'akun_id');
    }

    /**
     * Membuat tautan baru dan mengembalikan token aslinya. Tautan lama dengan akun
     * dan jenis yang sama yang belum dipakai dihapus, sehingga ikut batal.
     */
    public static function buat(Akun $akun, JenisToken $jenis, ?string $emailTujuan = null): string
    {
        $token = Str::random(64);

        DB::transaction(function () use ($akun, $jenis, $emailTujuan, $token) {
            self::query()
                ->where('akun_id', $akun->id)
                ->where('jenis', $jenis->value)
                ->whereNull('dipakai_pada')
                ->delete();

            self::create([
                'akun_id' => $akun->id,
                'jenis' => $jenis,
                'token_hash' => self::hash($token),
                'email_tujuan' => $emailTujuan,
                'kedaluwarsa_pada' => now()->add($jenis->masaBerlaku()),
            ]);
        });

        return $token;
    }

    /**
     * Mencari tautan yang masih berlaku dari token aslinya: jenisnya cocok,
     * belum dipakai, dan belum kedaluwarsa. Dengan $kunci, baris dikunci sampai
     * transaksi selesai, agar dua klik bersamaan tidak memakai tautan yang sama.
     *
     * @param  JenisToken|list<JenisToken>  $jenis
     */
    public static function cariBerlaku(string $token, JenisToken|array $jenis, bool $kunci = false): ?self
    {
        $daftarJenis = array_map(fn (JenisToken $j) => $j->value, is_array($jenis) ? $jenis : [$jenis]);

        return self::query()
            ->where('token_hash', self::hash($token))
            ->whereIn('jenis', $daftarJenis)
            ->whereNull('dipakai_pada')
            ->where('kedaluwarsa_pada', '>', now())
            ->when($kunci, fn ($query) => $query->lockForUpdate())
            ->first();
    }

    /**
     * Menandai tautan sudah dipakai.
     */
    public function tandaiDipakai(): void
    {
        $this->forceFill(['dipakai_pada' => now()])->save();
    }

    /**
     * Hash token yang disimpan di database.
     */
    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
