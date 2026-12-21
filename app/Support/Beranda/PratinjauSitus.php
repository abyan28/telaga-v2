<?php

namespace App\Support\Beranda;

use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Beranda\GambarFasilitas;
use App\Enums\Beranda\GambarPembiasaan;
use App\Enums\Beranda\IkonKegiatan;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Beranda\Berita;
use App\Support\Pengaturan;
use App\Support\Surat\HtmlSurat;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;

/**
 * Halaman publik seperti yang akan dilihat pengunjung, untuk panel Pratinjau di Isi Halaman dan Berita (alur 13,
 * ui 2). Digambar dari tampilan yang sama dengan situs, memakai isian yang belum disimpan, dan tidak menyimpan apa pun.
 */
class PratinjauSitus
{
    public function __construct(private Pengaturan $pengaturan, private SimpanPengaturan $simpan) {}

    /**
     * Landing page dengan isian Isi Halaman yang sedang diketik.
     *
     * @param  array<string, mixed>  $isian  isi formulir, sudah berbentuk seperti saat disimpan tetapi belum diperiksa
     */
    public function landing(array $isian): string
    {
        Gate::authorize('situs.kelola');

        $draf = $this->lengkapi($this->simpan->rapikanDraf($this->fotoKartuBaru($isian)));
        $situs = new IsiSitus($this->pengaturan->denganDraf($draf));

        return $this->tanpaSkrip(view('beranda.landing', $situs->halaman() + ['pratinjau' => true])->render());
    }

    /**
     * Halaman isi berita dengan judul, isi, dan sampul yang sedang diketik. Berita Draf juga dapat dilihat di sini.
     */
    public function berita(mixed $judul, mixed $isi, mixed $sampul, ?Berita $berita = null): string
    {
        Gate::authorize('situs.kelola');

        $html = is_array($isi) ? RichContentRenderer::make($isi)->toUnsafeHtml() : (string) $isi;
        $draf = new Berita([
            'judul' => trim((string) $judul) !== '' ? trim((string) $judul) : 'Judul berita',
            'isi' => HtmlSurat::bersihkan($html),
            'terbit_pada' => $berita->terbit_pada ?? now(),
        ]);

        return $this->tanpaSkrip(view('beranda.berita.isi', [
            'kerangka' => app(IsiSitus::class)->kerangka(),
            'berita' => $draf,
            'urlSampul' => $this->urlSampul($sampul),
            'pratinjau' => true,
        ])->render());
    }

    /**
     * Bingkai pratinjau memang menolak skrip; membuangnya sejak awal menghindari galat di konsol peramban.
     */
    private function tanpaSkrip(string $html): string
    {
        return (string) preg_replace(['#<script\b[^>]*>.*?</script>#is', '#<link rel="modulepreload"[^>]*>#i'], '', $html);
    }

    /**
     * Foto sendiri kartu Pembiasaan Islami dan Fasilitas yang baru dipilih dan belum disimpan belum punya lokasi di disk,
     * jadi ditampilkan lewat alamat sementaranya.
     *
     * @param  array<string, mixed>  $isian
     * @return array<string, mixed>
     */
    private function fotoKartuBaru(array $isian): array
    {
        foreach ([KunciPengaturan::SitusPembiasaan, KunciPengaturan::SitusFasilitas] as $kunci) {
            if (! is_array($isian[$kunci->value] ?? null)) {
                continue;
            }

            $isian[$kunci->value] = array_map(function (mixed $kartu): mixed {
                if (! is_array($kartu)) {
                    return $kartu;
                }

                $foto = is_array($kartu['foto'] ?? null) ? reset($kartu['foto']) : ($kartu['foto'] ?? null);

                if ($foto instanceof TemporaryUploadedFile) {
                    $kartu['foto'] = null;
                    $kartu['foto_url'] = $this->urlSementara($foto);
                } elseif (is_string($foto)) {
                    $kartu['foto'] = $foto;
                } else {
                    $kartu['foto'] = null;
                }

                return $kartu;
            }, $isian[$kunci->value]);
        }

        return $isian;
    }

    /**
     * Alamat sementara berkas yang baru dipilih, atau null bila tidak dapat dibuat.
     */
    private function urlSementara(TemporaryUploadedFile $berkas): ?string
    {
        try {
            return $berkas->temporaryUrl();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Baris daftar yang belum lengkap tetap dapat digambar: ikon dan ilustrasi yang belum dipilih diisi pilihan pertama.
     *
     * @param  array<string, mixed>  $draf
     * @return array<string, mixed>
     */
    private function lengkapi(array $draf): array
    {
        $pengisi = [
            KunciPengaturan::SitusKegiatan->value => ['ikon' => IkonKegiatan::cases()[0]->value, 'judul' => ''],
            KunciPengaturan::SitusPembiasaan->value => ['gambar' => GambarPembiasaan::cases()[0]->value, 'judul' => ''],
            KunciPengaturan::SitusFasilitas->value => ['gambar' => GambarFasilitas::cases()[0]->value, 'nama' => ''],
            KunciPengaturan::SitusProgramKelas->value => ['nama' => ''],
            KunciPengaturan::SitusJadwalHarian->value => ['jam' => '', 'kegiatan' => ''],
            KunciPengaturan::SitusFakta->value => ['nilai' => '', 'keterangan' => ''],
            KunciPengaturan::SitusTanyaJawabPpdb->value => ['pertanyaan' => '', 'jawaban' => ''],
        ];

        foreach ($pengisi as $kunci => $bawaan) {
            if (! is_array($draf[$kunci] ?? null)) {
                continue;
            }

            $draf[$kunci] = array_map(
                fn (mixed $baris): array => array_merge($bawaan, array_filter((array) $baris, fn (mixed $nilai): bool => $nilai !== null)),
                $draf[$kunci],
            );
        }

        // Titik peta yang baru terisi separuh memakai titik bawaan.
        $titik = $draf[KunciPengaturan::TitikPeta->value] ?? null;

        if (is_array($titik) && (! is_numeric($titik['lintang'] ?? null) || ! is_numeric($titik['bujur'] ?? null))) {
            $draf[KunciPengaturan::TitikPeta->value] = null;
        }

        return $draf;
    }

    /**
     * Alamat foto sampul yang sedang dipilih: berkas yang baru diunggah, berkas tersimpan, atau tidak ada.
     */
    private function urlSampul(mixed $sampul): ?string
    {
        $berkas = is_array($sampul) ? reset($sampul) : $sampul;

        if ($berkas instanceof TemporaryUploadedFile) {
            try {
                return $berkas->temporaryUrl();
            } catch (Throwable) {
                return null;
            }
        }

        return is_string($berkas) && $berkas !== '' ? Storage::disk('public')->url($berkas) : null;
    }
}
