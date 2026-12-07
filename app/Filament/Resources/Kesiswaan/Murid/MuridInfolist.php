<?php

namespace App\Filament\Resources\Kesiswaan\Murid;

use App\Actions\Kesiswaan\AturanIsianMurid;
use App\Enums\Kesiswaan\JenisImunisasi;
use App\Enums\Kesiswaan\StatusMurid;
use App\Models\Kesiswaan\Murid;
use BackedEnum;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Gate;

/**
 * Rincian murid di halaman Lihat: status, identitas, alamat, ayah, ibu, dan keterangan lain. Dipakai juga halaman
 * Periksa Pendaftaran untuk isian formulir PPDB, tanpa bagian status (spec 4.3).
 */
class MuridInfolist
{
    /**
     * Susunan rincian murid. `$denganStatus` false menyembunyikan bagian status dan NIS.
     */
    public static function skema(Schema $schema, bool $denganStatus = true): Schema
    {
        return $schema->components([
            Section::make('Status')->visible($denganStatus)->icon('lucide-activity')->columns(3)->columnSpanFull()->schema([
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
            ]),
            Section::make('Identitas Anak')->icon('lucide-baby')->columns(3)->columnSpanFull()->schema([
                // Foto privat dibuka lewat rute /berkas yang memeriksa izin dan batas data di server.
                ImageEntry::make('foto')
                    ->label('Foto')
                    ->state(fn (Murid $murid): ?string => filled($murid->foto) ? route('berkas', ['jenis' => 'foto-murid', 'id' => $murid->id, 'v' => md5((string) $murid->foto)]) : null)
                    ->circular()
                    ->imageSize(96)
                    ->visible(fn (Murid $murid): bool => filled($murid->foto))
                    ->columnSpanFull(),
                self::teks('nama_lengkap', 'Nama Lengkap'),
                self::teks('nama_panggilan', 'Nama Panggilan'),
                self::pilihan('jenis_kelamin', 'Jenis Kelamin'),
                self::teks('nis', 'NIS')->visible($denganStatus),
                self::teks('nisn', 'NISN'),
                self::teks('nik', 'NIK'),
                self::teks('no_kk', 'Nomor KK'),
                self::pilihan('agama', 'Agama'),
                self::teks('tempat_lahir', 'Tempat Lahir'),
                self::tanggal('tanggal_lahir', 'Tanggal Lahir'),
                self::teks('usia', 'Usia')->state(fn (Murid $murid): ?string => $murid->usiaPada() === null ? null : $murid->usiaPada().' tahun'),
                self::teks('anak_ke', 'Anak Ke'),
                self::teks('jumlah_saudara', 'Jumlah Saudara'),
                self::pilihan('kewarganegaraan', 'Kewarganegaraan'),
                self::teks('bahasa_sehari_hari', 'Bahasa Sehari-hari'),
                self::teks('riwayat_penyakit', 'Kelainan Jasmani atau Penyakit')->columnSpan(2),
            ]),
            Section::make('Alamat Anak')->icon('lucide-map-pin')->columnSpanFull()->schema([
                self::teks('alamat', 'Alamat')->state(fn (Murid $murid): ?string => $murid->alamatLengkap()),
            ]),
            self::orangTua('ayah', 'Ayah'),
            self::orangTua('ibu', 'Ibu'),
            Section::make('Keterangan Lain')->icon('lucide-notebook-pen')->columns(3)->columnSpanFull()->schema([
                TextEntry::make('sudah_mengaji')
                    ->label('Sudah Mengaji')
                    ->formatStateUsing(fn (?bool $state): ?string => $state === null ? null : ($state ? 'Sudah' : 'Belum'))
                    ->placeholder('-'),
                self::teks('tempat_mengaji', 'Tempat Mengaji'),
                self::teks('metode_mengaji', 'Metode'),
                self::teks('jilid_mengaji', 'Jilid'),
                self::pilihan('riwayat_belajar', 'Pernah Belajar di'),
                self::teks('tempat_belajar', 'Tempat Belajar'),
                self::pilihan('ukuran_baju', 'Ukuran Baju'),
                self::pilihan('kebutuhan_khusus', 'Kebutuhan Khusus'),
                self::pilihan('disabilitas', 'Disabilitas'),
            ]),
            Section::make('Data Tambahan')->visible($denganStatus)->icon('lucide-clipboard-list')->columns(3)->columnSpanFull()->schema([
                self::pilihan('yang_membiayai', 'Yang Membiayai Sekolah'),
                self::pilihan('status_tempat_tinggal', 'Status Tempat Tinggal'),
                self::pilihan('transportasi', 'Transportasi'),
                self::pilihan('jarak_ke_sekolah', 'Jarak ke Sekolah'),
                self::pilihan('waktu_tempuh', 'Waktu Tempuh'),
                self::teks('nama_kepala_keluarga', 'Nama Kepala Keluarga'),
                // Koordinat rumah hanya untuk pemegang murid.lihat, tidak untuk wali kelas (murid.lihat_kelas).
                self::teks('koordinat', 'Koordinat Rumah')
                    ->state(fn (Murid $murid): ?string => filled($murid->lintang) && filled($murid->bujur) ? "{$murid->lintang}, {$murid->bujur}" : null)
                    ->visible(fn (): bool => Gate::allows('murid.lihat')),
                self::teks('nomor_kip', 'Nomor KIP'),
                self::teks('nomor_kks', 'Nomor KKS'),
                self::teks('nomor_pkh', 'Nomor PKH'),
                self::pilihan('cita_cita', 'Cita-cita'),
                self::pilihan('hobi', 'Hobi'),
                self::teks('imunisasi', 'Imunisasi')->state(fn (Murid $murid): ?string => $murid->imunisasi === null ? null : implode(', ', array_map(fn (string $kode): string => JenisImunisasi::tryFrom($kode)?->label() ?? $kode, $murid->imunisasi)))->columnSpan(2),
                self::tanggal('data_tambahan_lengkap_pada', 'Dilengkapi Pada'),
            ]),
            Section::make('Buku Induk')->icon('lucide-book-marked')->columns(3)->columnSpanFull()->schema([
                self::teks('golongan_darah', 'Golongan Darah')->state(fn (Murid $murid): ?string => $murid->golongan_darah?->label()),
                self::teks('saudara_kandung', 'Saudara Kandung'),
                self::teks('saudara_tiri', 'Saudara Tiri'),
                self::teks('saudara_angkat', 'Saudara Angkat'),
                self::teks('ciri_khusus', 'Ciri-ciri Khusus')->columnSpan(2),
                self::teks('asal_ra_tk', 'Berasal dari RA atau TK'),
                self::teks('sekolah_lanjutan', 'Melanjutkan ke Sekolah'),
                self::teks('no_ijazah', 'Nomor Ijazah'),
                self::teks('tanggal_ijazah', 'Tanggal Ijazah')->state(fn (Murid $murid): ?string => $murid->tanggal_ijazah?->format('d/m/Y')),
            ]),
            Section::make('Identitas Wali')
                ->visible(fn (Murid $murid): bool => $denganStatus && AturanIsianMurid::perluWali(['ayah_status' => $murid->ayah_status?->value, 'ibu_status' => $murid->ibu_status?->value]))
                ->icon('lucide-shield-user')->columns(3)->columnSpanFull()->schema([
                    self::teks('wali_nama', 'Nama'),
                    self::teks('wali_nik', 'NIK'),
                    self::teks('wali_tempat_lahir', 'Tempat Lahir'),
                    self::tanggal('wali_tanggal_lahir', 'Tanggal Lahir'),
                    self::pilihan('wali_pendidikan', 'Pendidikan Akhir'),
                    self::pilihan('wali_pekerjaan', 'Pekerjaan'),
                    self::pilihan('wali_penghasilan', 'Penghasilan per Bulan'),
                    self::teks('wali_no_hp', 'Nomor HP'),
                ]),
        ]);
    }

    /**
     * Bagian rincian ayah atau ibu.
     */
    private static function orangTua(string $awalan, string $nama): Section
    {
        return Section::make("Identitas {$nama}")->icon('lucide-contact')->columns(3)->columnSpanFull()->schema([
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
            self::teks("{$awalan}_alamat", 'Alamat')->columnSpan(2),
        ]);
    }

    /**
     * Entri teks biasa, bertanda "-" jika kosong.
     */
    private static function teks(string $kolom, string $label): TextEntry
    {
        return TextEntry::make($kolom)->label($label)->placeholder('-');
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
