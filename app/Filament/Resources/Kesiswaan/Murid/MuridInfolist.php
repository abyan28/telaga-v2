<?php

namespace App\Filament\Resources\Kesiswaan\Murid;

use App\Enums\Kesiswaan\StatusMurid;
use App\Models\Kesiswaan\Murid;
use BackedEnum;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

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
