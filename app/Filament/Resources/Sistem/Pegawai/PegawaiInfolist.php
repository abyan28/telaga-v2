<?php

namespace App\Filament\Resources\Sistem\Pegawai;

use App\Filament\Resources\Sistem\AkunStaf\AkunStafResource;
use App\Filament\Support\AksiKartu;
use App\Filament\Support\KerangkaProfil;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pegawai;
use BackedEnum;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\View;

/**
 * Rincian pegawai sebagai tab berisi kartu kecil (kerangka profil, Task 11.12): Ringkasan (jabatan dan kepegawaian),
 * Identitas, serta Akun dan Absensi (termasuk anak yang diwalikan bila pegawai juga wali murid, Task 11.13). NIK dan NUPTK hanya terlihat di sini, bagi pemegang izin `pegawai.kelola`.
 */
class PegawaiInfolist
{
    /**
     * Kepala profil: inisial nama, nama beserta gelar, lencana status akun, dan baris "jabatan, status
     * kepegawaian". Bagian yang kosong dilewati.
     */
    public static function kepala(bool $denganAksi = true): View
    {
        return KerangkaProfil::kepala(function (mixed $pegawai): array {
            /** @var Pegawai $pegawai */
            $akun = $pegawai->akun;

            return [
                'foto' => $pegawai->urlFoto(),
                'nama' => $pegawai->namaDenganGelar(),
                'lencana' => $akun === null
                    ? ['label' => 'Tanpa akun', 'warna' => 'gray']
                    : ['label' => AkunStafResource::labelStatus($akun->status), 'warna' => PegawaiResource::warnaStatusAkun($akun->status)],
                'baris' => array_values(array_filter([
                    $pegawai->jabatan,
                    $pegawai->status_kepegawaian?->label(),
                ], filled(...))),
            ];
        }, $denganAksi);
    }

    /**
     * Tab-tab rincian pegawai. `$profilSendiri` dipakai halaman Profil (Task 14.22): bilah tombol halaman ada di kartu Akun Masuk
     * (tombol ganti username, kata sandi, dan email ada di kartu yang dikenainya), dan NIK serta NUPTK disembunyikan.
     *
     * @return array<int, Tab>
     */
    public static function tab(bool $profilSendiri = false): array
    {
        return [
            KerangkaProfil::tab('ringkasan', 'Ringkasan', 'lucide-briefcase', [
                KerangkaProfil::kartu('Jabatan', 'lucide-briefcase', [
                    self::teks('jabatan', 'Jabatan'),
                    self::teks('fungsi', 'Fungsi')->state(fn (Pegawai $pegawai): string => $pegawai->fungsiBerlaku()->label()),
                    self::teks('gelar', 'Gelar di Belakang Nama'),
                ]),
                KerangkaProfil::kartu('Kepegawaian', 'lucide-badge-check', [
                    self::pilihan('status_kepegawaian', 'Status Kepegawaian'),
                    self::teks('mulai_mengajar', 'Mulai Mengajar')->date('d/m/Y'),
                    self::teks('sertifikasi_pendidik', 'Sertifikasi Pendidik')
                        ->formatStateUsing(fn (?bool $state): ?string => $state === null ? null : ($state ? 'Sudah' : 'Belum')),
                    self::pilihan('pendidikan_terakhir', 'Pendidikan Terakhir'),
                    self::teks('jurusan', 'Jurusan'),
                ]),
            ]),
            KerangkaProfil::tab('identitas', 'Identitas', 'lucide-user-round', [
                KerangkaProfil::kartu('Identitas Dasar', 'lucide-id-card', [
                    self::teks('nama', 'Nama'),
                    self::pilihan('jenis_kelamin', 'Jenis Kelamin'),
                    // Pegawai tidak melihat NIK dan NUPTK-nya sendiri di halaman Profil (keputusan sejak Task 11.12).
                    self::teks('nik', 'NIK')->visible(! $profilSendiri),
                    self::teks('nuptk', 'NUPTK')->visible(! $profilSendiri),
                ]),
                KerangkaProfil::kartu('Kelahiran', 'lucide-cake', [
                    self::teks('tempat_lahir', 'Tempat Lahir'),
                    self::teks('tanggal_lahir', 'Tanggal Lahir')->date('d/m/Y'),
                ]),
                KerangkaProfil::kartu('Alamat dan Kontak', 'lucide-map-pin', [
                    self::teks('alamat', 'Alamat')->columnSpanFull(),
                    self::teks('nomor_hp', 'Nomor HP')->state(fn (Pegawai $pegawai): ?string => $pegawai->nomorHp()),
                ]),
            ]),
            KerangkaProfil::tab('akun', 'Akun dan Absensi', 'lucide-key-round', [
                self::kartuAkunMasuk($profilSendiri, [
                    self::teks('belum_ada_akun', 'Akun')
                        ->hiddenLabel()
                        ->state('Pegawai ini belum punya akun masuk. Gunakan tombol Hubungkan Akun, Buat Akun, atau Buat Akun Wali di atas.')
                        ->color('gray')
                        ->columnSpanFull()
                        ->visible(fn (Pegawai $pegawai): bool => $pegawai->akun === null),
                    self::teks('email', 'Email')->state(fn (Pegawai $pegawai): ?string => $pegawai->akun?->email),
                    self::teks('username', 'Username')->state(fn (Pegawai $pegawai): ?string => $pegawai->akun?->username),
                    self::teks('status_akun', 'Status Akun')
                        ->state(fn (Pegawai $pegawai): ?string => $pegawai->akun === null ? null : AkunStafResource::labelStatus($pegawai->akun->status)),
                    self::teks('login_terakhir', 'Login Terakhir')
                        ->state(fn (Pegawai $pegawai): ?string => $pegawai->akun === null ? null : ($pegawai->akun->terakhir_login_pada?->format('d/m/Y H:i') ?? 'Belum pernah')),
                    self::teks('peran', 'Peran')
                        ->state(fn (Pegawai $pegawai): ?string => $pegawai->akun?->peran->pluck('nama')->join(', ') ?: null),
                    self::teks('wali_dari', 'Wali dari')
                        ->state(fn (Pegawai $pegawai): ?string => $pegawai->akun?->loadMissing('anak')->anak->sortBy('nama_lengkap')->pluck('nama_lengkap')->join(', ') ?: null),
                ]),
                KerangkaProfil::kartu('Absensi', 'lucide-fingerprint', [
                    self::teks('wajib_absen', 'Wajib Absen')
                        ->state(fn (Pegawai $pegawai): ?string => $pegawai->akun === null ? null : (self::wajibAbsen($pegawai->akun) ? 'Ya' : 'Tidak')),
                    self::teks('wajib_absen_sejak', 'Wajib Absen Sejak')
                        ->state(fn (Pegawai $pegawai): ?string => $pegawai->akun?->wajib_absen_sejak?->format('d/m/Y')),
                    self::teks('kartu_absen', 'Kartu Absen')
                        ->state(fn (Pegawai $pegawai): string => $pegawai->kartuRingkas()),
                ]),
            ]),
        ];
    }

    /**
     * Kartu Akun Masuk. Di halaman Profil sendiri (`$profilSendiri`) kartu ini memuat bilah tombol halaman (ganti username,
     * kata sandi, email, keluar dari semua perangkat, dan Unduh Biodata) beserta keterangan siapa yang mengubah apa.
     *
     * @param  array<int, mixed>  $isi
     */
    public static function kartuAkunMasuk(bool $profilSendiri, array $isi): Section
    {
        // Keterangannya ditulis di dalam kartu, bukan di subjudul, agar kepala kartu cukup lebar untuk tombolnya.
        $kartu = KerangkaProfil::kartu('Akun Masuk', 'lucide-circle-user-round', $profilSendiri
            ? [Text::make('Nama diubah oleh Admin dan nomor HP diubah di data pegawai. Email dapat Anda ganti sendiri lewat tombol Ganti Email.')->color('gray')->columnSpanFull(), ...$isi]
            : $isi);

        // Di halaman Profil kartu ini selebar tab, agar judul dan tombolnya tidak berdesakan.
        return $profilSendiri ? $kartu->afterHeader([AksiKartu::bilah()])->columnSpan(['default' => 'full', 'lg' => 'full']) : $kartu;
    }

    /**
     * Apakah akun wajib absen: ditandai, atau berperan Guru atau Kepala RA yang selalu wajib absen.
     */
    public static function wajibAbsen(Akun $akun): bool
    {
        return $akun->wajib_absen || $akun->selaluWajibAbsen();
    }

    /**
     * Entri teks dengan "-" bila kosong.
     */
    private static function teks(string $kolom, string $label): TextEntry
    {
        return TextEntry::make($kolom)->label($label)->placeholder('-');
    }

    /**
     * Entri untuk kolom enum pilihan: yang tampil labelnya.
     */
    private static function pilihan(string $kolom, string $label): TextEntry
    {
        return self::teks($kolom, $label)->formatStateUsing(fn (mixed $state): ?string => $state instanceof BackedEnum && method_exists($state, 'label') ? $state->label() : null);
    }
}
