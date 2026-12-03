<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Actions\Sistem\SimpanBerkas;
use App\Enums\Keuangan\JenisTransaksiKas;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisBerkas;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\KategoriKas;
use App\Models\Keuangan\TransaksiKas;
use App\Models\Sistem\Akun;
use App\Support\Berkas\BerkasTersimpan;
use App\Support\Keuangan\BukuKas;
use App\Support\Rupiah;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Mencatat uang masuk atau uang keluar manual (alur 7, Pencatatan kas; spec 3.5): tanggal, akun, kategori manual
 * yang searah, nominal, keterangan, dan foto nota yang tidak wajib. Uang keluar yang membuat saldo akun kurang dari
 * nol ditolak oleh BukuKas.
 */
class CatatKas
{
    public function __construct(private CatatLog $catat, private BukuKas $buku, private SimpanBerkas $simpan) {}

    /**
     * Mencatat dari isian: jenis (masuk atau keluar), tanggal, akun_kas_id, kategori_kas_id, nominal, keterangan.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, array $data, ?UploadedFile $nota = null): TransaksiKas
    {
        Gate::forUser($pelaku)->authorize('kas.catat');

        $isian = Validator::make([...$data, 'nota' => $nota], [
            'jenis' => ['required', Rule::in([JenisTransaksiKas::Masuk->value, JenisTransaksiKas::Keluar->value])],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'akun_kas_id' => ['required', 'integer'],
            'kategori_kas_id' => ['required', 'integer'],
            'nominal' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'nota' => ['nullable', 'file'],
        ], [
            'tanggal.before_or_equal' => 'Tanggal tidak boleh setelah hari ini.',
            'nominal.min' => 'Nominal minimal Rp1.',
            'kategori_kas_id.required' => 'Pilih kategori.',
        ], [
            'jenis' => 'Jenis', 'tanggal' => 'Tanggal', 'akun_kas_id' => 'Akun Kas', 'kategori_kas_id' => 'Kategori',
            'nominal' => 'Nominal', 'keterangan' => 'Keterangan', 'nota' => 'Foto Nota',
        ])->validate();

        $jenis = JenisTransaksiKas::from((string) $isian['jenis']);
        $kolom = [
            'tanggal' => $isian['tanggal'],
            'akun_kas_id' => (int) $isian['akun_kas_id'],
            'jenis' => $jenis,
            'kategori_kas_id' => (int) $isian['kategori_kas_id'],
            'nominal' => (int) $isian['nominal'],
            'keterangan' => filled($isian['keterangan'] ?? null) ? trim((string) $isian['keterangan']) : null,
        ];

        $simpanBaris = function (?BerkasTersimpan $berkas) use ($pelaku, $jenis, $kolom): TransaksiKas {
            $kategori = KategoriKas::query()->manual()->find($kolom['kategori_kas_id']);

            if ($kategori === null || $kategori->arah !== $jenis->arahKategori()) {
                throw ValidationException::withMessages(['kategori_kas_id' => 'Pilih kategori uang '.$jenis->arahKategori()?->value.' yang aktif. Kategori otomatis tidak dapat dipilih.']);
            }

            $baris = $this->buku->catat([...$kolom, 'nota' => $berkas?->lokasi], $pelaku);
            $akun = AkunKas::query()->findOrFail($baris->akun_kas_id);

            $this->catat->handle(
                AksiLog::KasCatat,
                'mencatat '.mb_strtolower($jenis->label()).' '.Rupiah::format($baris->nominal)." di {$akun->nama} ({$kategori->nama})",
                $baris,
                nilaiBaru: [
                    'tanggal' => $baris->tanggal->toDateString(),
                    'akun_kas' => $akun->nama,
                    'jenis' => $jenis->value,
                    'kategori' => $kategori->nama,
                    'nominal' => $baris->nominal,
                    'keterangan' => $baris->keterangan,
                ],
                pelaku: $pelaku,
            );

            return $baris;
        };

        if ($nota === null) {
            return DB::transaction(fn () => $simpanBaris(null));
        }

        return $this->simpan->handle($nota, JenisBerkas::NotaKas, $simpanBaris);
    }
}
