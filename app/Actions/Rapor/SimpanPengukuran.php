<?php

namespace App\Actions\Rapor;

use App\Actions\Sistem\CatatLog;
use App\Enums\Rapor\IndeksAntropometri;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Rapor\Pengukuran;
use App\Models\Sistem\Akun;
use App\Support\Rapor\Antropometri;
use App\Support\Rapor\AturanPengukuran;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Mencatat atau mengubah pengukuran tumbuh kembang satu anak (alur 9, Pengukuran tumbuh kembang; spec 7.6). Satu anak
 * punya paling banyak satu catatan per bulan, sehingga menyimpan bulan yang sudah tercatat berarti mengubahnya.
 * Keterangan dihitung dari tabel standar; keterangan yang diisi guru dipakai rapor, dan hasil hitung tetap disimpan.
 */
class SimpanPengukuran
{
    /** Batas wajar ukuran (cm atau kg), untuk menangkap salah ketik. */
    public const BATAS = [
        'tinggi_badan' => [40, 200],
        'berat_badan' => [2, 150],
        'lingkar_kepala' => [25, 70],
    ];

    public function __construct(private CatatLog $catat) {}

    /**
     * Menyimpan pengukuran. Kunci `keterangan_tb`, `keterangan_bb`, dan `keterangan_lk` bersifat opsional: tidak
     * dikirim berarti keterangan lama dipertahankan bila guru pernah mengubahnya, null berarti mengikuti hitungan
     * sistem, dan teks berarti keterangan pilihan guru (harus salah satu kategori indeks itu).
     *
     * @param  array<string, mixed>  $data  kunci: `tanggal_ukur` (Y-m-d), `tinggi_badan`, `berat_badan`,
     *                                      `lingkar_kepala`, `bulan` (opsional, Y-m: tanggal ukur harus di bulan itu),
     *                                      dan `keterangan_*` (opsional)
     *
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, Murid $murid, Kelas $kelas, array $data): Pengukuran
    {
        AturanPengukuran::periksaMencatat($pelaku, $kelas);
        $isian = $this->periksaIsian($data);
        $tanggal = Carbon::parse($isian['tanggal_ukur'])->startOfDay();

        $this->periksaTanggal($tanggal, $kelas, $data['bulan'] ?? null);
        $this->periksaMurid($murid, $kelas, $tanggal);

        return DB::transaction(function () use ($pelaku, $murid, $kelas, $isian, $data, $tanggal): Pengukuran {
            $bulan = $tanggal->copy()->startOfMonth();
            $ada = Pengukuran::query()->where('murid_id', $murid->id)->whereDate('bulan', $bulan->toDateString())->lockForUpdate()->first();

            if ($ada !== null && $ada->kelas_id !== $kelas->id) {
                $ada->loadMissing('kelas');

                throw ValidationException::withMessages(['tanggal_ukur' => "Pengukuran {$murid->nama_lengkap} bulan ini sudah dicatat di kelas {$ada->kelas->nama}."]);
            }

            $umur = Antropometri::umurBulan($murid->tanggal_lahir ?? $tanggal, $tanggal);
            $ukuran = ['tb' => (float) $isian['tinggi_badan'], 'bb' => (float) $isian['berat_badan'], 'lk' => (float) $isian['lingkar_kepala']];
            $sistem = Antropometri::semua($murid->jenis_kelamin, $umur, $ukuran);
            $nilai = [
                'kelas_id' => $kelas->id,
                'tanggal_ukur' => $tanggal->toDateString(),
                'umur_bulan' => $umur,
                'tinggi_badan' => $ukuran['tb'],
                'berat_badan' => $ukuran['bb'],
                'lingkar_kepala' => $ukuran['lk'],
                'dicatat_oleh_id' => $pelaku->id,
            ];

            foreach (IndeksAntropometri::cases() as $indeks) {
                $kunci = $indeks->kunci();
                $nilai["keterangan_{$kunci}_sistem"] = $sistem[$kunci];
                $nilai["keterangan_{$kunci}"] = $this->keterangan($indeks, $data, $ada, $sistem[$kunci]);
            }

            $lama = $ada?->only(array_keys($nilai));
            $pengukuran = $ada ?? new Pengukuran(['murid_id' => $murid->id, 'bulan' => $bulan->toDateString()]);
            $pengukuran->fill($nilai)->save();

            $this->catat->handle(
                AksiLog::PengukuranSimpan,
                ($ada === null ? 'mencatat' : 'mengubah')." pengukuran {$murid->nama_lengkap} bulan ".$bulan->locale('id')->translatedFormat('F Y'),
                $pengukuran,
                nilaiLama: $lama === null ? null : $this->untukLog($lama),
                nilaiBaru: $this->untukLog($nilai),
                pelaku: $pelaku,
            );

            return $pengukuran;
        });
    }

    /**
     * Memeriksa bentuk isian: tanggal, tiga ukuran dalam batas wajar dengan satu desimal, dan keterangan dari daftar.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function periksaIsian(array $data): array
    {
        $aturan = ['tanggal_ukur' => ['required', 'date_format:Y-m-d']];
        $nama = ['tanggal_ukur' => 'Tanggal ukur'];

        foreach (self::BATAS as $kolom => [$min, $maks]) {
            $aturan[$kolom] = ['required', 'numeric', 'decimal:0,1', "between:{$min},{$maks}"];
        }

        foreach (IndeksAntropometri::cases() as $indeks) {
            $aturan['keterangan_'.$indeks->kunci()] = ['nullable', 'string', Rule::in($indeks->kategori())];
            $nama[$indeks->kolomUkuran()] = $indeks->label();
            $nama['keterangan_'.$indeks->kunci()] = 'Keterangan '.mb_strtolower($indeks->label());
        }

        return Validator::make($data, $aturan, [], $nama)->validate();
    }

    /**
     * Tanggal ukur tidak boleh setelah hari ini, harus di dalam tahun ajaran kelas, dan di bulan yang diminta (jika ada).
     *
     * @throws ValidationException
     */
    private function periksaTanggal(Carbon $tanggal, Kelas $kelas, mixed $bulan): void
    {
        if ($tanggal->gt(today())) {
            throw ValidationException::withMessages(['tanggal_ukur' => 'Tanggal ukur tidak boleh setelah hari ini.']);
        }

        $tahun = $kelas->tahunAjaran;

        if ($tanggal->lt($tahun->tanggal_mulai->copy()->startOfDay()) || $tanggal->gt($tahun->tanggal_selesai->copy()->startOfDay())) {
            throw ValidationException::withMessages(['tanggal_ukur' => "Tanggal ukur harus di dalam tahun ajaran {$tahun->nama}."]);
        }

        if (is_string($bulan) && $bulan !== '' && $tanggal->format('Y-m') !== $bulan) {
            throw ValidationException::withMessages(['tanggal_ukur' => 'Tanggal ukur harus di dalam bulan '.Carbon::createFromFormat('!Y-m', $bulan)->locale('id')->translatedFormat('F Y').'.']);
        }
    }

    /**
     * Murid harus ditempatkan di kelas itu pada tanggal ukur dan punya tanggal lahir (umur dalam bulan wajib).
     *
     * @throws ValidationException
     */
    private function periksaMurid(Murid $murid, Kelas $kelas, Carbon $tanggal): void
    {
        $ditempatkan = PenempatanKelas::query()->where('murid_id', $murid->id)->where('kelas_id', $kelas->id)->berlakuPada($tanggal)->exists();

        if (! $ditempatkan) {
            throw ValidationException::withMessages(['tanggal_ukur' => "{$murid->nama_lengkap} tidak berada di kelas {$kelas->nama} pada {$tanggal->format('d/m/Y')}."]);
        }

        if ($murid->tanggal_lahir === null) {
            throw ValidationException::withMessages(['tanggal_ukur' => "Tanggal lahir {$murid->nama_lengkap} belum diisi. Minta Operator melengkapinya agar umur dapat dihitung."]);
        }
    }

    /**
     * Keterangan yang dipakai rapor untuk satu indeks. Pilihan guru menang; null berarti mengikuti sistem; kunci yang
     * tidak dikirim mempertahankan keterangan lama yang pernah diubah guru. Jika sistem tidak dapat menghitung (umur di
     * luar tabel), keterangan wajib dari guru.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    private function keterangan(IndeksAntropometri $indeks, array $data, ?Pengukuran $ada, ?string $sistem): string
    {
        $kunci = 'keterangan_'.$indeks->kunci();

        if (array_key_exists($kunci, $data)) {
            $pilihan = is_string($data[$kunci]) && $data[$kunci] !== '' ? $data[$kunci] : null;
        } else {
            $pilihan = $ada !== null && ($ada->berbedaDariSistem($indeks) || $ada->keteranganSistem($indeks) === null)
                ? $ada->keteranganUntuk($indeks)
                : null;
        }

        $hasil = $pilihan ?? $sistem;

        if ($hasil === null) {
            throw ValidationException::withMessages([$kunci => "Umur anak di luar tabel standar {$indeks->label()}, jadi keterangannya wajib dipilih."]);
        }

        return $hasil;
    }

    /**
     * Nilai untuk log: tanggal sebagai teks dan ukuran sebagai angka.
     *
     * @param  array<string, mixed>  $nilai
     * @return array<string, mixed>
     */
    private function untukLog(array $nilai): array
    {
        return collect($nilai)->except('dicatat_oleh_id')->map(fn (mixed $v): mixed => $v instanceof DateTimeInterface ? $v->format('Y-m-d') : $v)->all();
    }
}
