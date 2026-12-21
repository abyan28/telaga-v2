<?php

namespace App\Filament\Pages\Sistem;

use App\Actions\Sistem\GantiKataSandi;
use App\Actions\Sistem\GantiUsername;
use App\Actions\Sistem\KeluarDariPerangkatLain;
use App\Actions\Sistem\MintaGantiEmail;
use App\Actions\Sistem\UsernameAkun;
use App\Filament\Resources\Sistem\AkunStaf\AkunStafResource;
use App\Filament\Resources\Sistem\Pegawai\PegawaiInfolist;
use App\Filament\Resources\Sistem\Pegawai\PegawaiResource;
use App\Filament\Support\AksiKartu;
use App\Filament\Support\DenganAksiDiKartu;
use App\Filament\Support\DenganBerandaDiRute;
use App\Filament\Support\KerangkaProfil;
use App\Filament\Support\Notifikasi;
use App\Filament\Support\ValidasiPeramban;
use App\Http\SesiAkun;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pegawai;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Profil akun di panel staf (spec 1.3, Keputusan 2). Nama dan email diubah Admin di halaman akun staf, dan nomor HP
 * diubah di data pegawai. Pengguna mengubah username, kata sandi, dan email (lewat konfirmasi), serta dapat keluar dari
 * semua perangkat. Sejak Task 14.22 halaman memakai kerangka Lihat Pegawai (kepala berfoto dan tab Ringkasan, Identitas,
 * serta Akun dan Absensi, baca saja kecuali foto) dengan semua tombol akun di kartu Akun Masuk; akun tanpa data pegawai,
 * misalnya Admin, hanya melihat tab Akun.
 */
class Profil extends Page
{
    use DenganAksiDiKartu;
    use DenganBerandaDiRute;

    protected static ?string $title = 'Profil';

    protected static ?string $slug = 'profil';

    protected static bool $shouldRegisterNavigation = false;

    /**
     * Di ponsel, halaman ini tidak punya tombol utama: semua tombolnya ada di balik "Kelola Akun" (ui 2).
     *
     * @return array<string, string>
     */
    public function getExtraBodyAttributes(): array
    {
        return ['data-telaga-kelola' => 'Kelola Akun'];
    }

    /**
     * Akun yang sedang masuk.
     */
    public function akun(): Akun
    {
        /** @var Akun $akun */
        $akun = Auth::user();

        return $akun;
    }

    /**
     * Isi halaman: kepala profil dan tab. Akun yang punya data pegawai memakai rincian pegawainya (tombol akun di kartu
     * Akun Masuk), sedangkan akun tanpa data pegawai hanya mendapat tab Akun.
     */
    public function content(Schema $schema): Schema
    {
        $pegawai = $this->akun()->pegawai;

        if ($pegawai !== null) {
            return $schema->record($pegawai)->columns(1)->components([
                PegawaiInfolist::kepala(denganAksi: false),
                KerangkaProfil::tabs(PegawaiInfolist::tab(profilSendiri: true)),
            ]);
        }

        return $schema->record($this->akun())->columns(1)->components([
            KerangkaProfil::kepala(fn (mixed $akun): array => [
                'foto' => null,
                'nama' => $akun->nama,
                'lencana' => ['label' => AkunStafResource::labelStatus($akun->status), 'warna' => PegawaiResource::warnaStatusAkun($akun->status)],
                'baris' => filled($peran = $akun->peran->pluck('nama')->join(', ')) ? [$peran] : [],
            ], denganAksi: false),
            KerangkaProfil::tabs([
                KerangkaProfil::tab('akun', 'Akun', 'lucide-key-round', [
                    PegawaiInfolist::kartuAkunMasuk(true, [
                        TextEntry::make('nama')->label('Nama')->placeholder('-'),
                        TextEntry::make('email')->label('Email')->placeholder('-'),
                        TextEntry::make('username')->label('Username')->placeholder('Belum dibuat'),
                        TextEntry::make('status_akun')->label('Status Akun')->state(fn (Akun $akun): string => AkunStafResource::labelStatus($akun->status)),
                        TextEntry::make('login_terakhir')->label('Login Terakhir')
                            ->state(fn (Akun $akun): string => $akun->terakhir_login_pada?->format('d/m/Y H:i') ?? 'Belum pernah'),
                        TextEntry::make('peran')->label('Peran')->state(fn (Akun $akun): ?string => $akun->peran->pluck('nama')->join(', ') ?: null)->placeholder('-'),
                    ]),
                ]),
            ]),
        ]);
    }

    /**
     * Tombol di kepala halaman. Setiap tombol membuka dialog isian.
     *
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            // Foto diganti dengan mengeklik foto di kartu Data Kepegawaian, jadi aksinya tanpa tombol sendiri.
            PegawaiResource::aksiGantiFoto(fn (): ?Pegawai => $this->akun()->pegawai)->extraAttributes([AksiKartu::TANPA_TOMBOL => 'true'], merge: true),

            Action::make('gantiUsername')
                ->modalSubmitActionLabel('Simpan')
                ->label('Ganti Username')
                ->icon('lucide-at-sign')
                ->color('gray')
                ->fillForm(fn () => ['username' => $this->akun()->username])
                ->schema([
                    // Peramban memeriksa wajib, panjang, dan pola. Ketersediaan dicek ke server
                    // setiap kali berhenti mengetik. GantiUsername memeriksa ulang semuanya.
                    TextInput::make('username')
                        ->label('Username')
                        ->required()
                        ->minLength(3)
                        ->maxLength(50)
                        ->live(debounce: 500)
                        ->extraInputAttributes(ValidasiPeramban::atribut(tambahan: [
                            'pattern' => '[A-Za-z0-9._\-]+',
                            'title' => 'Hanya huruf, angka, titik, garis bawah, dan tanda minus.',
                            'autocapitalize' => 'none',
                            'spellcheck' => 'false',
                        ]))
                        ->helperText(fn (?string $state): string => $this->pesanUsername($state)),
                ])
                ->action(fn (array $data, Action $action) => $this->jalankan($action, 'Username disimpan.', function () use ($data) {
                    app(GantiUsername::class)->handle($this->akun(), $data['username'] ?? null);
                })),

            Action::make('gantiKataSandi')
                ->modalSubmitActionLabel('Ganti Kata Sandi')
                ->label('Ganti Kata Sandi')
                ->icon('lucide-key-round')
                ->color('gray')
                ->modalDescription('Perangkat lain yang masih masuk ke akun ini akan dikeluarkan.')
                ->schema([
                    $this->isianKataSandi('kata_sandi_lama', 'Kata Sandi Lama'),
                    $this->isianKataSandi('kata_sandi', 'Kata Sandi Baru')->minLength(8)->helperText('Minimal 8 karakter.'),
                    $this->isianKataSandi('kata_sandi_confirmation', 'Ulangi Kata Sandi Baru')
                        ->extraInputAttributes(ValidasiPeramban::atribut('kata_sandi', 'Kata sandi belum sama.')),
                ])
                ->action(fn (array $data, Action $action) => $this->jalankan($action, 'Kata sandi diganti.', function () use ($data) {
                    app(GantiKataSandi::class)->handle($this->akun(), $data, session()->getId());
                    SesiAkun::pertahankanPerangkatIni($this->akun()->refresh());
                })),

            Action::make('gantiEmail')
                ->modalSubmitActionLabel('Kirim Konfirmasi')
                ->label('Ganti Email')
                ->icon('lucide-mail')
                ->color('gray')
                ->modalDescription('Email baru berlaku setelah Anda menekan tautan konfirmasi yang kami kirim ke email baru. Sampai saat itu, email lama tetap dipakai.')
                ->schema([
                    TextInput::make('email_baru')->label('Email Baru')->email()->required()->maxLength(255)
                        ->extraInputAttributes(ValidasiPeramban::atribut(tambahan: ['autocapitalize' => 'none', 'spellcheck' => 'false'])),
                    $this->isianKataSandi('kata_sandi', 'Kata sandi saat ini'),
                ])
                ->action(fn (array $data, Action $action) => $this->jalankan($action, 'Silakan cek email baru Anda untuk konfirmasi.', function () use ($data) {
                    app(MintaGantiEmail::class)->handle($this->akun(), $data);
                })),

            // Pegawai boleh mengunduh biodatanya sendiri (Task 14.21).
            PegawaiResource::aksiUnduhBiodata(fn (): ?Pegawai => $this->akun()->pegawai),

            // Hapus Foto di belakang tombol akun, agar tombol utama kartu Akun Masuk tetap Ganti Username dan Ganti Kata Sandi.
            PegawaiResource::aksiHapusFoto(fn (): ?Pegawai => $this->akun()->pegawai),
            Action::make('keluarSemuaPerangkat')
                ->modalSubmitActionLabel('Keluarkan')
                ->label('Keluar dari Semua Perangkat')
                ->icon('lucide-log-out')
                ->color('danger')
                ->modalDescription('Semua perangkat lain yang masih masuk ke akun ini akan dikeluarkan, misalnya ponsel yang hilang. Perangkat ini tetap masuk.')
                ->schema([
                    $this->isianKataSandi('kata_sandi', 'Kata sandi saat ini'),
                ])
                ->action(fn (array $data, Action $action) => $this->jalankan($action, 'Perangkat lain sudah dikeluarkan.', function () use ($data) {
                    app(KeluarDariPerangkatLain::class)->handle($this->akun(), (string) $data['kata_sandi'], session()->getId());
                    SesiAkun::pertahankanPerangkatIni($this->akun()->refresh());
                })),
        ];
    }

    /**
     * Isian kata sandi di dialog: wajib, paling panjang 255 karakter (sama dengan server),
     * dan pesan peramban berbahasa Indonesia.
     */
    private function isianKataSandi(string $nama, string $label): TextInput
    {
        return TextInput::make($nama)
            ->label($label)
            ->password()
            ->revealable()
            ->required()
            ->maxLength(255)
            ->extraInputAttributes(ValidasiPeramban::atribut());
    }

    /**
     * Kalimat di bawah isian username yang menjelaskan ketersediaan username yang sedang diketik.
     */
    public function pesanUsername(?string $username): string
    {
        $username = trim((string) $username);

        return $username === ''
            ? 'Username dipakai untuk masuk selain email, dan tidak boleh kosong.'
            : UsernameAkun::pesan(app(UsernameAkun::class)->status($username, $this->akun()));
    }

    /**
     * Menjalankan action dan menampilkan hasilnya. Pesan galat dari action ditampilkan
     * sebagai pemberitahuan, dan dialog tetap terbuka agar isian dapat diperbaiki.
     */
    private function jalankan(Action $action, string $pesanBerhasil, Closure $kerja): void
    {
        try {
            $kerja();
        } catch (ValidationException $galat) {
            Notifikasi::gagal(collect($galat->errors())->flatten()->first())->send();
            $action->halt();
        }

        Notification::make()->success()->title($pesanBerhasil)->send();
    }
}
