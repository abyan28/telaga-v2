<?php

namespace App\Actions\Kesiswaan;

use App\Actions\Rapor\SiapkanTemplateHafalan;
use App\Actions\Rapor\SiapkanTemplateRapor;
use App\Actions\Sistem\CatatLog;
use App\Enums\Kesiswaan\JenisSemester;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Akun;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Menambah atau mengubah tahun ajaran beserta dua semesternya (alur 4).
 * Status tidak diubah di sini: tahun baru selalu Disiapkan, dan aktivasi punya action sendiri.
 * Tahun baru juga langsung mendapat template rapor (`SiapkanTemplateRapor`) dan butir hafalan (`SiapkanTemplateHafalan`).
 */
class SimpanTahunAjaran
{
    public function __construct(private CatatLog $catat, private SiapkanTemplateRapor $siapkanTemplateRapor, private SiapkanTemplateHafalan $siapkanTemplateHafalan) {}

    /**
     * Menyimpan tahun ajaran dari isian: nama, tanggal tahun, dan tanggal Ganjil serta Genap
     * (kunci: nama, tanggal_mulai, tanggal_selesai, ganjil_mulai, ganjil_selesai, genap_mulai, genap_selesai).
     * Tahun yang Selesai tidak dapat diubah.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, array $data, ?TahunAjaran $tahun = null): TahunAjaran
    {
        Gate::forUser($pelaku)->authorize('akademik.kelola');

        if ($tahun?->terkunci()) {
            throw ValidationException::withMessages(['nama' => "Tahun ajaran {$tahun->nama} sudah Selesai dan datanya dikunci."]);
        }

        $isian = $this->periksa($data, $tahun);

        return DB::transaction(function () use ($pelaku, $isian, $tahun) {
            $lama = $tahun === null ? null : $this->rangkum($tahun->load('semester'));

            $tahun ??= new TahunAjaran(['status' => StatusTahunAjaran::Disiapkan]);
            $tahun->fill([
                'nama' => $isian['nama'],
                'tanggal_mulai' => $isian['tanggal_mulai'],
                'tanggal_selesai' => $isian['tanggal_selesai'],
            ])->save();

            foreach ([JenisSemester::Ganjil, JenisSemester::Genap] as $jenis) {
                $tahun->semester()->updateOrCreate(
                    ['jenis' => $jenis],
                    [
                        'tanggal_mulai' => $isian["{$jenis->value}_mulai"],
                        'tanggal_selesai' => $isian["{$jenis->value}_selesai"],
                    ],
                );
            }

            $baru = $this->rangkum($tahun->load('semester'));

            if ($lama === null) {
                $this->catat->handle(AksiLog::Tambah, "menambah tahun ajaran {$tahun->nama}", $tahun, nilaiBaru: $baru, pelaku: $pelaku);
                // Template rapor tahun baru: salinan tahun sebelumnya, atau isi bawaan (alur 9).
                $this->siapkanTemplateRapor->handle($tahun);
                $this->siapkanTemplateHafalan->handle($tahun);
            } else {
                [$nilaiLama, $nilaiBaru] = $this->catat->bandingkan($lama, $baru);

                if ($nilaiLama !== [] || $nilaiBaru !== []) {
                    $this->catat->handle(AksiLog::Ubah, "mengubah tahun ajaran {$tahun->nama}", $tahun, $nilaiLama, $nilaiBaru, pelaku: $pelaku);
                }
            }

            return $tahun;
        });
    }

    /**
     * Memeriksa isian: nama AAAA/AAAA+1 yang unik, semua tanggal terisi, tahun dan semester berurutan.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    private function periksa(array $data, ?TahunAjaran $tahun): array
    {
        $isian = Validator::make($data, [
            'nama' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/', Rule::unique('tahun_ajaran', 'nama')->ignore($tahun?->id)],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date'],
            'ganjil_mulai' => ['required', 'date'],
            'ganjil_selesai' => ['required', 'date'],
            'genap_mulai' => ['required', 'date'],
            'genap_selesai' => ['required', 'date'],
        ], [
            'nama.regex' => 'Nama tahun ajaran berbentuk 2027/2028.',
            'nama.unique' => 'Nama tahun ajaran sudah dipakai.',
        ], [
            'nama' => 'Nama tahun ajaran',
            'tanggal_mulai' => 'Tanggal mulai tahun ajaran',
            'tanggal_selesai' => 'Tanggal selesai tahun ajaran',
            'ganjil_mulai' => 'Tanggal mulai semester Ganjil',
            'ganjil_selesai' => 'Tanggal selesai semester Ganjil',
            'genap_mulai' => 'Tanggal mulai semester Genap',
            'genap_selesai' => 'Tanggal selesai semester Genap',
        ])->validate();

        [$awal, $akhir] = array_map('intval', explode('/', $isian['nama']));

        if ($akhir !== $awal + 1) {
            throw ValidationException::withMessages(['nama' => 'Tahun kedua pada nama harus satu tahun setelah tahun pertama, misalnya 2027/2028.']);
        }

        $tanggal = fn (string $kunci): Carbon => Carbon::parse($isian[$kunci])->startOfDay();
        $salah = [];

        if (! $tanggal('tanggal_selesai')->gt($tanggal('tanggal_mulai'))) {
            $salah['tanggal_selesai'] = 'Tanggal selesai tahun ajaran harus setelah tanggal mulainya.';
        }

        foreach (['ganjil' => 'Ganjil', 'genap' => 'Genap'] as $kunci => $nama) {
            if (! $tanggal("{$kunci}_selesai")->gt($tanggal("{$kunci}_mulai"))) {
                $salah["{$kunci}_selesai"] = "Tanggal selesai semester {$nama} harus setelah tanggal mulainya.";
            }

            if ($tanggal("{$kunci}_mulai")->lt($tanggal('tanggal_mulai')) || $tanggal("{$kunci}_selesai")->gt($tanggal('tanggal_selesai'))) {
                $salah["{$kunci}_mulai"] = "Semester {$nama} harus berada di dalam rentang tahun ajaran.";
            }
        }

        if (! $tanggal('genap_mulai')->gt($tanggal('ganjil_selesai'))) {
            $salah['genap_mulai'] = 'Semester Genap harus dimulai setelah semester Ganjil selesai.';
        }

        if ($salah !== []) {
            throw ValidationException::withMessages($salah);
        }

        return array_map(fn (mixed $nilai): string => (string) $nilai, $isian);
    }

    /**
     * Ringkasan tahun beserta semesternya sebagai kolom datar, untuk dibandingkan dan dicatat di log.
     *
     * @return array<string, string|null>
     */
    private function rangkum(TahunAjaran $tahun): array
    {
        $ringkas = [
            'nama' => $tahun->nama,
            'tanggal_mulai' => $tahun->tanggal_mulai->toDateString(),
            'tanggal_selesai' => $tahun->tanggal_selesai->toDateString(),
        ];

        foreach ([JenisSemester::Ganjil, JenisSemester::Genap] as $jenis) {
            $semester = $tahun->semesterJenis($jenis);
            $ringkas["{$jenis->value}_mulai"] = $semester?->tanggal_mulai->toDateString();
            $ringkas["{$jenis->value}_selesai"] = $semester?->tanggal_selesai->toDateString();
        }

        return $ringkas;
    }
}
