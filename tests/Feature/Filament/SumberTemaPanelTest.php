<?php

namespace Tests\Feature\Filament;

use Illuminate\Support\Str;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * Tema panel staf hanya membangun kelas Tailwind dari berkas yang dipindai (@source di theme.css).
 * Tampilan Livewire dan komponen Blade yang dipakai halaman panel wajib ikut dipindai, agar tidak tampil tanpa gaya.
 */
class SumberTemaPanelTest extends TestCase
{
    public function test_semua_tampilan_yang_dipakai_panel_dipindai_tema(): void
    {
        $sumber = $this->sumberTema();
        $belum = [];

        foreach ($this->tampilanPanel() as $berkas) {
            if (! collect($sumber)->contains(fn (string $pola): bool => $this->cocok($pola, $berkas))) {
                $belum[] = Str::after($berkas, $this->rapikan(base_path()).'/');
            }
        }

        $this->assertSame([], $belum, 'Tambahkan @source untuk berkas ini di resources/css/filament/staf/theme.css.');
    }

    /**
     * Pola @source di theme.css, sebagai jalur mutlak.
     *
     * @return list<string>
     */
    private function sumberTema(): array
    {
        $folder = resource_path('css/filament/staf');
        preg_match_all("/@source '([^']+)';/", (string) file_get_contents($folder.'/theme.css'), $cocok);

        return array_map(fn (string $pola): string => $this->rapikan($folder.'/'.$pola), $cocok[1]);
    }

    /**
     * Berkas tampilan di resources/views/filament beserta tampilan Livewire dan komponen Blade yang dipakainya, menelusur sampai habis.
     *
     * @return list<string>
     */
    private function tampilanPanel(): array
    {
        $antrean = array_map(
            fn ($berkas): string => $this->rapikan($berkas->getRealPath()),
            iterator_to_array(Finder::create()->files()->in(resource_path('views/filament'))->name('*.blade.php'), false),
        );
        $semua = [];

        while ($antrean !== []) {
            $berkas = array_shift($antrean);
            if (isset($semua[$berkas])) {
                continue;
            }
            $semua[$berkas] = true;

            preg_match_all('/<(livewire|x)[:-]([a-z0-9.\-]+)/', (string) file_get_contents($berkas), $tag, PREG_SET_ORDER);
            foreach ($tag as [, $jenis, $nama]) {
                $folder = $jenis === 'livewire' ? 'views/livewire/' : 'views/components/';
                foreach ([$folder.str_replace('.', '/', $nama).'.blade.php', $folder.str_replace('.', '/', $nama).'/index.blade.php'] as $calon) {
                    if (is_file(resource_path($calon))) {
                        $antrean[] = $this->rapikan(resource_path($calon));
                    }
                }
            }
        }

        return array_keys($semua);
    }

    /**
     * Apakah berkas tercakup pola @source (jalur persis atau folder berakhiran `/**\/*`).
     */
    private function cocok(string $pola, string $berkas): bool
    {
        return str_ends_with($pola, '/**/*')
            ? str_starts_with($berkas, substr($pola, 0, -4))
            : $pola === $berkas;
    }

    /**
     * Menyeragamkan jalur: garis miring maju dan tanpa `..`.
     */
    private function rapikan(string $jalur): string
    {
        $bagian = [];
        foreach (explode('/', str_replace('\\', '/', $jalur)) as $potongan) {
            if ($potongan === '..') {
                array_pop($bagian);
            } elseif ($potongan !== '.') {
                $bagian[] = $potongan;
            }
        }

        return implode('/', $bagian);
    }
}
