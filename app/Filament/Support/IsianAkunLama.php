<?php

namespace App\Filament\Support;

use App\Models\Sistem\Akun;
use App\Support\Sistem\EmailAkun;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

/**
 * Bagian form akun yang mengenali email terdaftar (Task 14.13, keputusan 133): isian Email yang dicek langsung, kotak
 * keterangan akun lama, Nama yang berganti menjadi nama akun lama, saran akun saudara, dan tombol simpan yang berubah.
 * Tombol simpan untuk akun lama membawa `akun_lama_id`, lalu action memeriksanya ulang lewat `EmailAkun::pastikanSesuai()`.
 */
class IsianAkunLama
{
    /** Pemeriksaan format di peramban; hanya email berformat benar yang dikirim ke server untuk dicek. */
    private const CEK = '/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test($el.value.trim()) && $wire.$commit()';

    /**
     * Isian Email yang dicek ke server setelah formatnya benar, saat berhenti mengetik atau kotak ditinggalkan.
     */
    public static function email(string $petunjuk): TextInput
    {
        return TextInput::make('email')
            ->label('Email')
            ->email()
            ->required()
            ->maxLength(255)
            ->helperText($petunjuk)
            ->extraInputAttributes(ValidasiPeramban::atribut(tambahan: [
                'x-on:input.debounce.800ms' => self::CEK,
                'x-on:blur' => self::CEK,
                'autocapitalize' => 'none',
                'spellcheck' => 'false',
            ]));
    }

    /**
     * Kotak keterangan tepat di bawah Email bila email sudah dipakai akun lain. `$akibat` menjelaskan apa yang terjadi
     * saat disimpan, misalnya "Simpan akan menautkan anak ke akun ini."
     */
    public static function kotak(string $akibat): Callout
    {
        return Callout::make()
            ->heading(fn (Get $get): ?string => ($akun = EmailAkun::cari($get('email'))) ? EmailAkun::keterangan($akun) : null)
            ->description(fn (Get $get): ?string => ($akun = EmailAkun::cari($get('email'))) === null ? null
                : (EmailAkun::dapatDipakai($akun) ? $akibat.' Nama yang diketik tidak dipakai.' : 'Akun ini dinonaktifkan sekolah, jadi tidak dapat dipakai di sini. Hubungi pihak yang menonaktifkannya agar diaktifkan kembali.'))
            ->icon(fn (Get $get): string => self::dapatDipakai($get) ? 'lucide-user-round-check' : 'lucide-user-round-x')
            ->color(fn (Get $get): string => self::dapatDipakai($get) ? 'info' : 'danger')
            ->visible(fn (Get $get): bool => EmailAkun::cari($get('email')) !== null);
    }

    /**
     * Isian Nama, yang diganti nama akun lama (tidak dapat diubah) bila email sudah dipakai.
     *
     * @return array<int, TextInput|TextEntry>
     */
    public static function nama(): array
    {
        return [
            TextInput::make('nama')
                ->label('Nama')
                ->required()
                ->maxLength(100)
                ->extraInputAttributes(ValidasiPeramban::atribut())
                ->hidden(fn (Get $get): bool => EmailAkun::cari($get('email')) !== null),
            TextEntry::make('nama_akun_lama')
                ->label('Nama')
                ->state(fn (Get $get): ?string => EmailAkun::cari($get('email'))?->nama)
                ->helperText('Nama akun lama, tidak dapat diubah di sini.')
                ->visible(fn (Get $get): bool => EmailAkun::cari($get('email')) !== null),
        ];
    }

    /**
     * Saran saudara (keputusan 137): bila saudara murid terpilih (Nomor KK sama) sudah tertaut ke akun wali, tampil
     * keterangan dan tombol "Pakai akun ini" yang mengisi Email dengan email akun itu.
     *
     * @param  Closure(Get): list<int>  $idMurid  murid yang akan ditautkan
     */
    public static function saranSaudara(Closure $idMurid): Callout
    {
        $saran = fn (Get $get): ?array => EmailAkun::saranSaudara($idMurid($get));

        return Callout::make()
            ->key('saran-saudara')
            ->heading(fn (Get $get): ?string => ($s = $saran($get)) === null ? null : "Saudaranya, {$s['saudara']->nama_lengkap}, tertaut ke akun {$s['akun']->nama}")
            ->description('Kakak dan adik biasanya memakai satu akun wali.')
            ->icon('lucide-users-round')
            ->info()
            ->visible(fn (Get $get): bool => ($s = $saran($get)) !== null && EmailAkun::cari($get('email'))?->id !== $s['akun']->id)
            ->footerActions([
                Action::make('pakaiAkunSaudara')
                    ->label('Pakai akun ini')
                    ->icon('lucide-user-round-check')
                    ->color('gray')
                    ->action(function (Get $get, Set $set) use ($saran): void {
                        $akun = $saran($get)['akun'] ?? null;

                        if ($akun instanceof Akun) {
                            $set('email', $akun->email);
                        }
                    }),
            ]);
    }

    /**
     * Memasang tombol simpan yang berubah: bila email sudah dipakai akun yang dapat dipakai, tombolnya `$labelLama` dan
     * membawa `akun_lama_id`; bila akun itu dinonaktifkan sekolah, tombol simpan dimatikan.
     */
    public static function pasangTombol(Action $aksi, string $labelLama): Action
    {
        return $aksi->modalSubmitAction(function (Action $action) use ($aksi, $labelLama): Action {
            $akun = EmailAkun::cari($aksi->getRawData()['email'] ?? null);

            if ($akun === null) {
                return $action;
            }

            if (! EmailAkun::dapatDipakai($akun)) {
                return $action->disabled();
            }

            return $aksi->makeModalSubmitAction('simpanAkunLama', ['akun_lama_id' => $akun->id])
                ->label($labelLama)
                ->color('primary');
        });
    }

    /**
     * Id akun lama yang dikonfirmasi tombol simpan, atau null bila tombol simpan biasa yang ditekan.
     *
     * @param  array<string, mixed>  $arguments
     */
    public static function akunLamaId(array $arguments): ?int
    {
        return isset($arguments['akun_lama_id']) ? (int) $arguments['akun_lama_id'] : null;
    }

    /**
     * Apakah email di form tidak dipakai akun, atau dipakai akun yang masih dapat dipakai.
     */
    private static function dapatDipakai(Get $get): bool
    {
        $akun = EmailAkun::cari($get('email'));

        return $akun === null || EmailAkun::dapatDipakai($akun);
    }
}
