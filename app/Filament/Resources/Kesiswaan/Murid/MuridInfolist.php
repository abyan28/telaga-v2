<?php

namespace App\Filament\Resources\Kesiswaan\Murid;

use App\Actions\Kesiswaan\AturanIsianMurid;
use App\Enums\Kesiswaan\JenisImunisasi;
use App\Enums\Kesiswaan\StatusMurid;
use App\Filament\Support\KerangkaProfil;
use App\Models\Kesiswaan\Murid;
use App\Support\Kesiswaan\KelengkapanMurid;
use BackedEnum;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;

/**
 * Rincian murid sebagai tab berisi kartu kecil (kerangka profil, Task 11.7): Ringkasan, Orang Tua/Wali,
 * Keterangan Lain, Data Tambahan, dan Buku Induk. Dipakai halaman Lihat Murid dan halaman Periksa Pendaftaran
 * (tanpa status, data tambahan, dan wali; spec 4.3).
 */
class MuridInfolist
{
    /** Isian wajib kelengkapan yang menjadi lencana tiap tab (kunci tab ke kunci `KelengkapanMurid::isian()`). */
    private const KUNCI_LENCANA = [
        'ringkasan' => ['nis', 'nisn', 'nik', 'no_kk', 'tempat_lahir', 'tanggal_lahir', 'anak_ke', 'jumlah_saudara', 'kewarganegaraan', 'agama', 'kode_wilayah', 'alamat_jalan', 'alamat_rt', 'alamat_rw'],
        'orang-tua' => [
            'ayah_status', 'ayah_nama', 'ayah_nik', 'ayah_tempat_lahir', 'ayah_tanggal_lahir', 'ayah_agama', 'ayah_kewarganegaraan', 'ayah_domisili', 'ayah_pendidikan', 'ayah_pekerjaan', 'ayah_penghasilan', 'ayah_no_hp',
            'ibu_status', 'ibu_nama', 'ibu_nik', 'ibu_tempat_lahir', 'ibu_tanggal_lahir', 'ibu_agama', 'ibu_kewarganegaraan', 'ibu_domisili', 'ibu_pendidikan', 'ibu_pekerjaan', 'ibu_penghasilan', 'ibu_no_hp',
            'wali_nama', 'wali_nik', 'wali_tempat_lahir', 'wali_tanggal_lahir', 'wali_pendidikan', 'wali_pekerjaan', 'wali_penghasilan', 'wali_no_hp',
        ],
        'keterangan-lain' => ['riwayat_belajar'],
        'data-tambahan' => ['yang_membiayai', 'status_tempat_tinggal', 'transportasi', 'jarak_ke_sekolah', 'waktu_tempuh', 'koordinat', 'nama_kepala_keluarga', 'cita_cita', 'hobi'],
    ];

    /**
     * Susunan rincian untuk satu infolist: pembungkus tab berisi tab-tab rincian. `$denganStatus` false menyembunyikan
     * status, NIS, data tambahan, dan wali.
     */
    public static function skema(Schema $schema, bool $denganStatus = true): Schema
    {
        return $schema->components([KerangkaProfil::tabs(self::tab($denganStatus))]);
    }

    /**
     * Kepala profil murid: foto bulat (privat, lewat rute berkas), nama, lencana status, dan baris
     * "NIS, NISN, kelas, usia, jenis kelamin". Bagian yang kosong dilewati.
     */
    public static function kepala(bool $denganStatus = true): View
    {
        return KerangkaProfil::kepala(function (mixed $murid) use ($denganStatus): array {
            /** @var Murid $murid */
            $usia = $murid->usiaPada();
            $baris = array_values(array_filter([
                $denganStatus && filled($murid->nis) ? 'NIS '.$murid->nis : null,
                filled($murid->nisn) ? 'NISN '.$murid->nisn : null,
                $denganStatus && $murid->kelasSaatIni() !== null ? 'Kelas '.$murid->kelasSaatIni()->nama : null,
                $usia === null ? null : $usia.' tahun',
                $murid->jenis_kelamin->label(),
            ]));

            return [
                // Foto privat dibuka lewat rute /berkas yang memeriksa izin dan batas data di server.
                'foto' => filled($murid->foto) ? route('berkas', ['jenis' => 'foto-murid', 'id' => $murid->slug, 'v' => md5((string) $murid->foto)]) : null,
                'nama' => $murid->nama_lengkap,
                'lencana' => $denganStatus ? ['label' => $murid->status->label(), 'warna' => $murid->status->warna()] : null,
                'baris' => $baris,
            ];
        });
    }

    /**
     * Tab-tab rincian murid, tanpa pembungkus agar halaman Lihat dapat menambah tab lain (Riwayat Kelas, Surat).
     * `$kartuAwal` menyisipkan kartu di paling atas tab, per kunci bagian, misalnya kartu Akun Wali di tab Orang Tua/Wali.
     *
     * @param  array<string, array<int, mixed>>  $kartuAwal
     * @return array<int, Tab>
     */
    public static function tab(bool $denganStatus = true, array $kartuAwal = []): array
    {
        return array_map(function (array $bagian) use ($kartuAwal): Tab {
            $bagian['kartu'] = [...($kartuAwal[$bagian['kunci']] ?? []), ...$bagian['kartu']];

            return KerangkaProfil::tab(...$bagian, belumDiisi: self::kalimatBelumDiisi($bagian['kunci']));
        }, self::bagian($denganStatus));
    }

    /**
     * Satu schema berisi kartu-kartu satu bagian rincian (tanpa tab), untuk halaman yang menyusun tab sendiri seperti
     * Periksa Pendaftaran (Task 11.8). `$kunci` adalah kunci bagian: ringkasan, orang-tua, keterangan-lain, data-tambahan, atau buku-induk.
     */
    public static function skemaBagian(Schema $schema, string $kunci, bool $denganStatus = true): Schema
    {
        $kartu = collect(self::bagian($denganStatus))->firstWhere('kunci', $kunci)['kartu'] ?? [];

        return $schema->columns(1)->components([
            Grid::make(['default' => 1, 'lg' => 2])->columnSpanFull()->schema($kartu),
        ]);
    }

    /**
     * Bagian-bagian rincian murid: kunci, label, ikon, kartu, dan penghitung lencana kelengkapan.
     *
     * @return array<int, array{kunci: string, label: string, ikon: string, kartu: array<int, mixed>, lencana: ?\Closure}>
     */
    private static function bagian(bool $denganStatus): array
    {
        $bagian = [
            self::bagianDari('ringkasan', 'Ringkasan', 'lucide-user-round', [
                ...($denganStatus ? [self::kartuStatus()] : []),
                KerangkaProfil::kartu('Identitas Dasar', 'lucide-baby', [
                    self::teks('nama_lengkap', 'Nama Lengkap'),
                    self::teks('nama_panggilan', 'Nama Panggilan'),
                    self::pilihan('jenis_kelamin', 'Jenis Kelamin'),
                    self::pilihan('agama', 'Agama'),
                    self::pilihan('kewarganegaraan', 'Kewarganegaraan'),
                    self::teks('bahasa_sehari_hari', 'Bahasa Sehari-hari'),
                ]),
                KerangkaProfil::kartu('Kelahiran', 'lucide-cake', [
                    self::teks('tempat_lahir', 'Tempat Lahir'),
                    self::tanggal('tanggal_lahir', 'Tanggal Lahir'),
                    self::teks('usia', 'Usia')->state(fn (Murid $murid): ?string => $murid->usiaPada() === null ? null : $murid->usiaPada().' tahun'),
                    self::teks('anak_ke', 'Anak Ke'),
                    self::teks('jumlah_saudara', 'Jumlah Saudara Kandung'),
                ]),
                KerangkaProfil::kartu('Identitas Resmi', 'lucide-id-card', [
                    ...($denganStatus ? [self::teks('nis', 'NIS')] : []),
                    // NISN terbit dari EMIS: yang kosong pada murid baru menunggu (Task 14.15), pada murid lama merah.
                    self::teks('nisn', 'NISN')->placeholder(fn (mixed $record): HtmlString => in_array('nisn', self::kunciKosong($record), true)
                        ? new HtmlString('<span class="telaga-belum-diisi">Belum diisi</span>')
                        : new HtmlString('<span class="telaga-menunggu-emis">Menunggu EMIS</span>')),
                    self::teks('nik', 'NIK'),
                    self::teks('no_kk', 'Nomor KK'),
                ]),
                KerangkaProfil::kartu('Kesehatan', 'lucide-heart-pulse', [
                    self::teks('riwayat_penyakit', 'Kelainan Jasmani atau Penyakit')->columnSpanFull(),
                ], 1),
                KerangkaProfil::kartu('Alamat Anak', 'lucide-map-pin', [
                    self::teks('alamat', 'Alamat')->state(fn (Murid $murid): ?string => $murid->alamatLengkap()),
                ], 1),
            ], self::lencana('ringkasan')),
            self::bagianDari('orang-tua', 'Orang Tua/Wali', 'lucide-users', [
                self::orangTua('ayah', 'Ayah'),
                self::orangTua('ibu', 'Ibu'),
                ...($denganStatus ? [self::kartuWali()] : []),
            ], self::lencana('orang-tua')),
            self::bagianDari('keterangan-lain', 'Keterangan Lain', 'lucide-notebook-pen', [
                KerangkaProfil::kartu('Mengaji', 'lucide-book-open', [
                    TextEntry::make('sudah_mengaji')
                        ->label('Sudah Mengaji')
                        ->formatStateUsing(fn (?bool $state): ?string => $state === null ? null : ($state ? 'Sudah' : 'Belum'))
                        ->placeholder('-'),
                    self::teks('tempat_mengaji', 'Tempat Mengaji'),
                    self::teks('metode_mengaji', 'Metode'),
                    self::teks('jilid_mengaji', 'Jilid'),
                ]),
                KerangkaProfil::kartu('Pendidikan Sebelumnya', 'lucide-school', [
                    self::pilihan('riwayat_belajar', 'Pernah Belajar di'),
                    self::teks('tempat_belajar', 'Tempat Belajar'),
                ]),
                KerangkaProfil::kartu('Kebutuhan Anak', 'lucide-shirt', [
                    self::pilihan('ukuran_baju', 'Ukuran Baju'),
                    self::pilihan('kebutuhan_khusus', 'Kebutuhan Khusus'),
                    self::pilihan('disabilitas', 'Disabilitas'),
                ]),
            ], self::lencana('keterangan-lain')),
        ];

        if ($denganStatus) {
            $bagian[] = self::bagianDari('data-tambahan', 'Data Tambahan', 'lucide-clipboard-list', self::kartuDataTambahan(), self::lencana('data-tambahan'));
        }

        $bagian[] = self::bagianDari('buku-induk', 'Buku Induk', 'lucide-book-marked', [
            KerangkaProfil::kartu('Keluarga dan Kesehatan', 'lucide-droplets', [
                self::teks('golongan_darah', 'Golongan Darah')->state(fn (Murid $murid): ?string => $murid->golongan_darah?->label()),
                self::teks('saudara_tiri', 'Saudara Tiri'),
                self::teks('saudara_angkat', 'Saudara Angkat'),
                self::teks('ciri_khusus', 'Ciri-ciri Khusus')->columnSpanFull(),
            ]),
            KerangkaProfil::kartu('Asal dan Tujuan', 'lucide-route', [
                self::teks('asal_ra_tk', 'Berasal dari RA atau TK'),
                self::teks('sekolah_lanjutan', 'Melanjutkan ke Sekolah'),
            ]),
            KerangkaProfil::kartu('Ijazah', 'lucide-scroll-text', [
                self::teks('no_ijazah', 'Nomor Ijazah'),
                self::teks('tanggal_ijazah', 'Tanggal Ijazah')->state(fn (Murid $murid): ?string => $murid->tanggal_ijazah?->format('d/m/Y')),
            ]),
        ]);

        return $bagian;
    }

    /**
     * Satu bagian rincian sebagai larik bernama (kunci, label, ikon, kartu, lencana).
     *
     * @param  array<int, mixed>  $kartu
     * @return array{kunci: string, label: string, ikon: string, kartu: array<int, mixed>, lencana: ?\Closure}
     */
    private static function bagianDari(string $kunci, string $label, string $ikon, array $kartu, ?\Closure $lencana = null): array
    {
        return compact('kunci', 'label', 'ikon', 'kartu', 'lencana');
    }

    /**
     * Kartu Status di tab Ringkasan: status, kelas, dan keterangan keluar bila ada.
     */
    private static function kartuStatus(): Section
    {
        return KerangkaProfil::kartu('Status', 'lucide-activity', [
            TextEntry::make('status')
                ->label('Status')
                ->badge()
                ->formatStateUsing(fn (StatusMurid $state): string => $state->label())
                ->color(fn (StatusMurid $state): string => $state->warna()),
            self::teks('kelas_saat_ini', 'Kelas Saat Ini')->state(fn (Murid $murid): ?string => $murid->kelasSaatIni()?->nama),
            self::tanggal('tanggal_aktif', 'Tanggal Aktif'),
            self::tanggal('tanggal_keluar', 'Tanggal Keluar')->visible(fn (Murid $murid): bool => $murid->tanggal_keluar !== null),
            self::teks('sekolah_tujuan', 'Sekolah Tujuan')->visible(fn (Murid $murid): bool => filled($murid->sekolah_tujuan)),
            self::pilihan('alasan_keluar', 'Alasan')->visible(fn (Murid $murid): bool => $murid->alasan_keluar !== null),
            self::teks('keterangan_keluar', 'Keterangan')->visible(fn (Murid $murid): bool => filled($murid->keterangan_keluar)),
        ]);
    }

    /**
     * Kartu Data Tambahan: keluarga dan biaya, perjalanan ke sekolah, bantuan, serta minat dan kesehatan.
     *
     * @return array<int, Section>
     */
    private static function kartuDataTambahan(): array
    {
        return [
            KerangkaProfil::kartu('Keluarga dan Biaya', 'lucide-house', [
                self::pilihan('yang_membiayai', 'Yang Membiayai Sekolah'),
                self::pilihan('status_tempat_tinggal', 'Status Tempat Tinggal'),
                self::teks('nama_kepala_keluarga', 'Nama Kepala Keluarga'),
            ]),
            KerangkaProfil::kartu('Perjalanan ke Sekolah', 'lucide-bus', [
                self::pilihan('transportasi', 'Transportasi'),
                self::pilihan('jarak_ke_sekolah', 'Jarak ke Sekolah'),
                self::pilihan('waktu_tempuh', 'Waktu Tempuh'),
                // Koordinat rumah hanya untuk pemegang murid.lihat, tidak untuk wali kelas (murid.lihat_kelas).
                self::teks('koordinat', 'Koordinat Rumah')
                    ->state(fn (Murid $murid): ?string => filled($murid->lintang) && filled($murid->bujur) ? "{$murid->lintang}, {$murid->bujur}" : null)
                    ->visible(fn (): bool => Gate::allows('murid.lihat')),
            ]),
            KerangkaProfil::kartu('Bantuan Sosial', 'lucide-hand-heart', [
                self::teks('nomor_kip', 'Nomor KIP'),
                self::teks('nomor_kks', 'Nomor KKS'),
                self::teks('nomor_pkh', 'Nomor PKH'),
            ]),
            KerangkaProfil::kartu('Minat dan Imunisasi', 'lucide-sparkles', [
                self::pilihan('cita_cita', 'Cita-cita'),
                self::pilihan('hobi', 'Hobi'),
                self::teks('imunisasi', 'Imunisasi')->state(fn (Murid $murid): ?string => $murid->imunisasi === null ? null : implode(', ', array_map(fn (string $kode): string => JenisImunisasi::tryFrom($kode)?->label() ?? $kode, $murid->imunisasi)))->columnSpanFull(),
                self::tanggal('data_tambahan_lengkap_pada', 'Dilengkapi Pada'),
            ]),
        ];
    }

    /**
     * Kartu Identitas Wali di tab Orang Tua/Wali, hanya jika ayah dan ibu sama-sama tidak ada (AturanIsianMurid).
     */
    private static function kartuWali(): Section
    {
        return KerangkaProfil::kartu('Identitas Wali', 'lucide-shield-user', [
            self::teks('wali_nama', 'Nama'),
            self::teks('wali_nik', 'NIK'),
            self::teks('wali_tempat_lahir', 'Tempat Lahir'),
            self::tanggal('wali_tanggal_lahir', 'Tanggal Lahir'),
            self::pilihan('wali_pendidikan', 'Pendidikan Akhir'),
            self::pilihan('wali_pekerjaan', 'Pekerjaan'),
            self::pilihan('wali_penghasilan', 'Penghasilan per Bulan'),
            self::teks('wali_no_hp', 'Nomor HP'),
        ], 2)
            ->visible(fn (Murid $murid): bool => AturanIsianMurid::perluWali(['ayah_status' => $murid->ayah_status?->value, 'ibu_status' => $murid->ibu_status?->value]))
            ->columnSpanFull();
    }

    /** Entri rincian yang menggabungkan beberapa isian wajib, per nama entri. */
    private const ISIAN_GABUNGAN = ['alamat' => ['kode_wilayah', 'alamat_jalan', 'alamat_rt', 'alamat_rw']];

    /** @var \WeakMap<Murid, list<string>>|null Isian wajib kosong per record, agar tidak ditanyakan per entri. */
    private static ?\WeakMap $kosong = null;

    /**
     * Kunci isian wajib yang masih kosong pada murid ini. Murid yang belum tersimpan (dari formulir PPDB) tidak ditandai.
     *
     * @return list<string>
     */
    private static function kunciKosong(mixed $murid): array
    {
        if (! $murid instanceof Murid || ! $murid->exists) {
            return [];
        }

        self::$kosong ??= new \WeakMap;

        return self::$kosong[$murid] ??= app(KelengkapanMurid::class)->kunciWajibKosong($murid);
    }

    /**
     * Kalimat "Belum diisi: ..." di atas isi tab, atau null bila isian wajib tab itu lengkap (Task 12.8).
     *
     * @return (\Closure(mixed): ?string)|null
     */
    private static function kalimatBelumDiisi(string $kunciTab): ?\Closure
    {
        if (! isset(self::KUNCI_LENCANA[$kunciTab])) {
            return null;
        }

        return function (mixed $murid) use ($kunciTab): ?string {
            $kunci = array_intersect(self::kunciKosong($murid), self::KUNCI_LENCANA[$kunciTab]);

            if ($kunci === []) {
                return null;
            }

            return 'Belum diisi: '.implode(', ', array_column(KelengkapanMurid::namaKosong(implode('|', $kunci)), 'nama')).'.';
        };
    }

    /**
     * Penghitung lencana tab: jumlah isian wajib yang masih kosong dan berlaku pada tab itu.
     *
     * @return \Closure(mixed): ?int
     */
    private static function lencana(string $kunciTab): \Closure
    {
        return function (mixed $murid) use ($kunciTab): ?int {
            if (! $murid instanceof Murid) {
                return null;
            }

            return count(array_intersect(self::kunciKosong($murid), self::KUNCI_LENCANA[$kunciTab]));
        };
    }

    /**
     * Kartu rincian ayah atau ibu.
     */
    private static function orangTua(string $awalan, string $nama): Section
    {
        return KerangkaProfil::kartu("Identitas {$nama}", 'lucide-contact', [
            self::pilihan("{$awalan}_status", 'Keadaan'),
            self::teks("{$awalan}_nama", 'Nama'),
            self::teks("{$awalan}_nik", 'NIK'),
            self::teks("{$awalan}_tempat_lahir", 'Tempat Lahir'),
            self::tanggal("{$awalan}_tanggal_lahir", 'Tanggal Lahir'),
            self::pilihan("{$awalan}_agama", 'Agama'),
            self::pilihan("{$awalan}_kewarganegaraan", 'Kewarganegaraan'),
            self::pilihan("{$awalan}_domisili", 'Domisili'),
            self::pilihan("{$awalan}_pendidikan", 'Pendidikan Akhir'),
            self::teks("{$awalan}_pekerjaan", 'Pekerjaan')->state(function (Murid $murid) use ($awalan): ?string {
                $pekerjaan = $murid->{"{$awalan}_pekerjaan"};
                $lainnya = $murid->{"{$awalan}_pekerjaan_lainnya"};

                return $pekerjaan === null ? null : $pekerjaan->label().(filled($lainnya) ? " ({$lainnya})" : '');
            }),
            self::pilihan("{$awalan}_penghasilan", 'Penghasilan per Bulan'),
            self::teks("{$awalan}_no_hp", 'Nomor HP'),
            self::teks("{$awalan}_alamat", 'Alamat')->columnSpanFull(),
        ]);
    }

    /**
     * Entri teks biasa. Kosong bertanda "-", atau "Belum diisi" berwarna merah bila isiannya wajib (Task 12.8).
     */
    private static function teks(string $kolom, string $label): TextEntry
    {
        return TextEntry::make($kolom)->label($label)->placeholder(fn (mixed $record): string|HtmlString => array_intersect(self::ISIAN_GABUNGAN[$kolom] ?? [$kolom], self::kunciKosong($record)) === []
            ? '-'
            : new HtmlString('<span class="telaga-belum-diisi">Belum diisi</span>'));
    }

    /**
     * Entri tanggal berformat d/m/Y.
     */
    private static function tanggal(string $kolom, string $label): TextEntry
    {
        return self::teks($kolom, $label)->date('d/m/Y');
    }

    /**
     * Entri untuk kolom enum pilihan: yang tampil labelnya.
     */
    private static function pilihan(string $kolom, string $label): TextEntry
    {
        return self::teks($kolom, $label)->formatStateUsing(fn (mixed $state): ?string => $state instanceof BackedEnum && method_exists($state, 'label') ? $state->label() : (is_string($state) ? $state : null));
    }
}
