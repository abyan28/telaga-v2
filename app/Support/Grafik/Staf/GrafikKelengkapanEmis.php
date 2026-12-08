<?php

namespace App\Support\Grafik\Staf;

use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Models\Kesiswaan\Kelas;
use App\Models\Sistem\Akun;
use App\Support\Grafik\Grafik;
use App\Support\Grafik\PanelGrafik;
use App\Support\Grafik\SaringanGrafik;
use App\Support\Grafik\SeriGrafik;
use App\Support\Kesiswaan\KelengkapanMurid;

/**
 * Persen terisi setiap isian wajib EMIS pada murid Aktif, angkanya sama dengan halaman Kelengkapan Data
 * (`KelengkapanMurid`).
 */
class GrafikKelengkapanEmis implements PenyusunGrafik
{
    public function __construct(private KelengkapanMurid $kelengkapan) {}

    /**
     * Saringan kelas pada tahun ajaran yang Aktif.
     */
    public function saringan(Akun $akun, array $diminta): array
    {
        $kelas = Kelas::query()->whereHas('tahunAjaran', fn ($q) => $q->where('status', StatusTahunAjaran::Aktif))
            ->orderBy('nama')->pluck('nama', 'id')->all();

        return [SaringanGrafik::buat('kelas', 'Kelas', ['semua' => 'Semua Murid Aktif'] + $kelas, $diminta)];
    }

    /**
     * Satu batang per isian wajib.
     */
    public function susun(Akun $akun, array $nilai): array
    {
        $kelasId = $nilai['kelas'] === 'semua' ? null : (int) $nilai['kelas'];
        $ringkasan = $this->kelengkapan->ringkasan($kelasId);
        $wajib = array_values(array_filter($this->kelengkapan->hitungan($kelasId), fn (array $i): bool => $i['wajib']));

        return [new PanelGrafik(new Grafik(
            Grafik::BATANG_DATAR,
            $ringkasan['murid'] === 0 ? [] : array_column($wajib, 'nama'),
            [new SeriGrafik('Terisi', array_column($wajib, 'persen'))],
            satuan: Grafik::PERSEN,
            catatan: "{$ringkasan['wajibLengkap']} dari {$ringkasan['murid']} murid sudah lengkap semua isian wajibnya.",
            pesanKosong: 'Belum ada murid Aktif.',
        ), keterangan: 'Persen murid Aktif yang isian wajibnya sudah terisi. Daftar murid yang masih kosong ada di halaman Kelengkapan Data.')];
    }
}
