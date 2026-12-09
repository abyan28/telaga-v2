<?php

namespace App\Filament\Support;

use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\Izin;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Semester;
use App\Models\Sistem\Akun;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Facades\Auth;

/**
 * Pilihan kelas dan semester untuk halaman rapor (Pengisian Rapor, Kokurikuler Kelas, Foto Kegiatan). Pemegang
 * `rapor.lihat` memilih semua kelas; guru memilih kelas yang pernah atau sedang diampunya (kelas lama hanya dibaca).
 * Halaman pengguna menyimpan pilihan di `$data['kelas_id']` dan `$data['semester_id']`, dan boleh dibuka dengan
 * `?kelas=` dan `?semester=`.
 */
trait PilihanKelasRapor
{
    /**
     * Kelas yang boleh dipilih akun: semua bagi pemegang `rapor.lihat`, selain itu kelas yang pernah atau sedang diampu.
     *
     * @return array<int, string>
     */
    protected function pilihanKelas(): array
    {
        $akun = Auth::user();

        if (! $akun instanceof Akun) {
            return [];
        }

        // Dipanggil berulang saat satu halaman digambar, jadi cukup dibaca sekali per permintaan.
        return once(fn (): array => $this->kelasUntukPilihan($akun));
    }

    /**
     * Membaca isi pilihanKelas() dari database.
     *
     * @return array<int, string>
     */
    private function kelasUntukPilihan(Akun $akun): array
    {
        $kelas = Kelas::query()->with('tahunAjaran')->join('tahun_ajaran', 'tahun_ajaran.id', '=', 'kelas.tahun_ajaran_id')
            ->select('kelas.*')->orderByRaw('tahun_ajaran.status = ? desc', [StatusTahunAjaran::Aktif->value])->orderByDesc('tahun_ajaran.tanggal_mulai')->orderBy('kelas.nama');

        if (! $akun->punyaIzin(Izin::RaporLihat)) {
            $kelas->pernahDiampuOleh($akun);
        }

        return $kelas->get()->mapWithKeys(fn (Kelas $k): array => [$k->id => "{$k->nama} ({$k->tahunAjaran->nama})"])->all();
    }

    /**
     * Semester Ganjil dan Genap dari tahun ajaran kelas itu.
     *
     * @return array<int, string>
     */
    protected function pilihanSemester(mixed $kelasId): array
    {
        return once(function () use ($kelasId): array {
            $kelas = is_numeric($kelasId) ? Kelas::query()->find((int) $kelasId) : null;

            if ($kelas === null) {
                return [];
            }

            return Semester::query()->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)->orderBy('tanggal_mulai')->get()
                ->mapWithKeys(fn (Semester $s): array => [$s->id => 'Semester '.$s->jenis->label()])->all();
        });
    }

    /**
     * Semester yang paling pantas dipilih lebih dulu: yang sedang berjalan, atau yang terakhir dimulai, atau yang pertama.
     */
    protected function semesterBawaan(mixed $kelasId): ?int
    {
        $kelas = is_numeric($kelasId) ? Kelas::query()->find((int) $kelasId) : null;

        if ($kelas === null) {
            return null;
        }

        $semester = Semester::query()->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)->orderBy('tanggal_mulai')->get();
        $berjalan = $semester->last(fn (Semester $s): bool => $s->tanggal_mulai->lte(today()));

        return ($berjalan ?? $semester->first())?->id;
    }

    /**
     * Mengisi pilihan awal dari alamat (`?kelas=`, `?semester=`), atau kelas tunggal jika hanya satu. Mengembalikan
     * isian untuk `$this->form->fill()`.
     *
     * @return array{kelas_id: int|null, semester_id: int|null}
     */
    protected function pilihanAwal(): array
    {
        $pilihan = $this->pilihanKelas();
        $diminta = (int) request()->query('kelas');
        $kelas = isset($pilihan[$diminta]) ? $diminta : (count($pilihan) === 1 ? (int) array_key_first($pilihan) : null);
        $semester = (int) request()->query('semester');
        $sah = $kelas !== null && isset($this->pilihanSemester($kelas)[$semester]) ? $semester : $this->semesterBawaan($kelas);

        return ['kelas_id' => $kelas, 'semester_id' => $sah];
    }

    /**
     * Dua isian Select kelas dan semester. `$sesudahPilih` dijalankan setelah salah satunya berubah.
     *
     * @param  (callable(Get, Set): void)|null  $sesudahPilih
     * @return array<int, Select>
     */
    protected function isianKelasSemester(?callable $sesudahPilih = null): array
    {
        return [
            Select::make('kelas_id')
                ->label('Kelas')
                ->options(fn (): array => $this->pilihanKelas())
                ->required()
                ->live()
                ->afterStateUpdated(function (Get $get, Set $set) use ($sesudahPilih): void {
                    $set('semester_id', $this->semesterBawaan($get('kelas_id')));

                    if ($sesudahPilih !== null) {
                        $sesudahPilih($get, $set);
                    }
                }),
            Select::make('semester_id')
                ->label('Semester')
                ->options(fn (Get $get): array => $this->pilihanSemester($get('kelas_id')))
                ->required()
                ->live()
                ->afterStateUpdated(function (Get $get, Set $set) use ($sesudahPilih): void {
                    if ($sesudahPilih !== null) {
                        $sesudahPilih($get, $set);
                    }
                }),
        ];
    }

    /**
     * Kelas dan semester terpilih dari isian halaman, atau null jika belum lengkap atau tidak sah.
     *
     * @return array{0: Kelas, 1: Semester}|null
     */
    protected function terpilih(): ?array
    {
        $idKelas = (int) ($this->data['kelas_id'] ?? 0);
        $idSemester = (int) ($this->data['semester_id'] ?? 0);

        // Nilai terpilih ikut menjadi kunci, sehingga pilihan yang berubah dibaca ulang.
        return once(fn (): ?array => $this->cariTerpilih($idKelas, $idSemester));
    }

    /**
     * Membaca kelas dan semester terpilih, dan memastikan keduanya sah untuk akun ini.
     *
     * @return array{0: Kelas, 1: Semester}|null
     */
    private function cariTerpilih(int $idKelas, int $idSemester): ?array
    {
        $kelas = Kelas::query()->with('tahunAjaran')->find($idKelas);
        $semester = Semester::query()->find($idSemester);

        if ($kelas === null || $semester === null || $semester->tahun_ajaran_id !== $kelas->tahun_ajaran_id || ! array_key_exists($kelas->id, $this->pilihanKelas())) {
            return null;
        }

        return [$kelas, $semester];
    }
}
