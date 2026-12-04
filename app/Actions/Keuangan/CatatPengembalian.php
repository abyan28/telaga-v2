<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Keuangan\StatusPengembalian;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Sistem\AksiLog;
use App\Models\Keuangan\Pengembalian;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\AturanPembayaran;
use App\Support\Rupiah;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Mencatat pengembalian uang ke wali dari satu tagihan (alur 6, Koreksi dan pengembalian), misalnya kelebihan bayar
 * uang pangkal Calon yang mundur. Pengembalian tidak melebihi `terbayar` tagihan, dan menguranginya.
 */
class CatatPengembalian
{
    public function __construct(private CatatLog $catat, private AturanPembayaran $aturan, private HitungUlangTagihan $hitungUlang, private CatatKasPembayaran $kas) {}

    /**
     * Mencatat pengembalian dari isian: `tagihan_id`, `jumlah`, `tanggal`, `akun_kas_id`, `penerima`, dan `alasan`.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, array $data): Pengembalian
    {
        Gate::forUser($pelaku)->authorize('pembayaran.pengembalian');

        $isian = Validator::make($data, [
            'tagihan_id' => ['required', 'integer'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'tanggal' => ['required', 'date'],
            'akun_kas_id' => ['required', 'integer'],
            'penerima' => ['required', 'string', 'max:100'],
            'alasan' => ['required', 'string', 'max:255'],
        ], [
            'jumlah.min' => 'Jumlah pengembalian minimal Rp1.',
            'alasan.required' => 'Alasan pengembalian wajib diisi.',
        ], [
            'tagihan_id' => 'Tagihan', 'jumlah' => 'Jumlah', 'tanggal' => 'Tanggal', 'akun_kas_id' => 'Akun Kas',
            'penerima' => 'Penerima', 'alasan' => 'Alasan',
        ])->validate();

        return DB::transaction(fn (): Pengembalian => $this->simpan(
            $pelaku,
            (int) $isian['tagihan_id'],
            (int) $isian['jumlah'],
            Carbon::parse($isian['tanggal'])->startOfDay(),
            $isian['akun_kas_id'],
            trim((string) $isian['penerima']),
            trim((string) $isian['alasan']),
        ));
    }

    /**
     * Menyimpan satu pengembalian yang isiannya sudah diperiksa, di dalam transaksi pemanggil. `$kelebihanPengunduran`
     * hanya untuk `KembalikanKelebihanPengunduran`, yang menurunkan nominal tagihannya sendiri (spec 4.5). Tagihan biaya
     * penerimaan anak yang mengundurkan diri tidak dapat dikembalikan lewat jalur biasa, agar tagihannya tidak tertagih lagi.
     *
     * @throws ValidationException
     */
    public function simpan(Akun $pelaku, int $idTagihan, int $jumlah, Carbon $tanggal, mixed $idAkunKas, string $penerima, string $alasan, bool $kelebihanPengunduran = false): Pengembalian
    {
        $akun = $this->aturan->akunAktif($idAkunKas);
        $this->aturan->periksaTanggal($tanggal, $akun, 'tanggal');

        $tagihan = $this->aturan->kunciTagihan([$idTagihan], 'tagihan_id')->first();
        assert($tagihan !== null);

        if ($tagihan->status === StatusTagihan::Dibatalkan) {
            throw ValidationException::withMessages(['tagihan_id' => "Tagihan {$tagihan->label()} sudah dibatalkan."]);
        }

        if (! $kelebihanPengunduran && $tagihan->pendaftaran?->nominal_potongan !== null) {
            throw ValidationException::withMessages(['tagihan_id' => "Tagihan {$tagihan->label()} milik anak yang mengundurkan diri. Kembalikan kelebihannya lewat tombol Kembalikan Kelebihan."]);
        }

        if ($jumlah > $tagihan->terbayar) {
            throw ValidationException::withMessages(['jumlah' => 'Pengembalian tidak boleh melebihi yang sudah dibayar, '.Rupiah::format($tagihan->terbayar).'.']);
        }

        $pengembalian = Pengembalian::query()->create([
            'tagihan_id' => $tagihan->id,
            'jumlah' => $jumlah,
            'tanggal' => $tanggal->toDateString(),
            'akun_kas_id' => $akun->id,
            'penerima' => $penerima,
            'alasan' => $alasan,
            'kelebihan_pengunduran' => $kelebihanPengunduran,
            'status' => StatusPengembalian::Sah,
            'dicatat_oleh_id' => $pelaku->id,
        ]);

        $this->hitungUlang->handle([$tagihan->id]);
        $this->kas->keluar($pengembalian, $pelaku);

        $this->catat->handle(
            AksiLog::PengembalianCatat,
            'mencatat pengembalian '.Rupiah::format($jumlah)." dari tagihan {$tagihan->label()} kepada {$pengembalian->penerima}",
            $pengembalian,
            nilaiBaru: ['jumlah' => $jumlah, 'tanggal' => $pengembalian->tanggal->toDateString(), 'akun_kas' => $akun->nama, 'penerima' => $pengembalian->penerima, 'alasan' => $pengembalian->alasan],
            pelaku: $pelaku,
        );

        return $pengembalian;
    }
}
