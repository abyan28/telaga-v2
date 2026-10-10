import { Form, Head, Link } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { simpan } from '@/routes/daftar';
import { login } from '@/routes';

type Props = {
    passwordRules?: string;
};

export default function Daftar({ passwordRules }: Props) {
    return (
        <>
            <Head title="Pendaftaran Akun Wali Murid" />

            <Form
                {...simpan.form()}
                resetOnSuccess={['password', 'password_confirmation']}
                className="flex flex-col gap-4"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="space-y-4">
                            <div className="space-y-1.5">
                                <Label
                                    htmlFor="nama_lengkap"
                                    className="text-xs font-bold text-neutral-700 dark:text-neutral-300"
                                >
                                    Nama Lengkap Wali Murid
                                </Label>
                                <Input
                                    id="nama_lengkap"
                                    type="text"
                                    name="nama_lengkap"
                                    required
                                    autoFocus
                                    tabIndex={1}
                                    placeholder="Contoh: Fulan bin Fulan"
                                    className="rounded-2xl border-neutral-200 dark:border-slate-700"
                                />
                                <InputError message={errors.nama_lengkap} />
                            </div>

                            <div className="space-y-1.5">
                                <Label
                                    htmlFor="email"
                                    className="text-xs font-bold text-neutral-700 dark:text-neutral-300"
                                >
                                    Alamat Email Aktif
                                </Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    required
                                    tabIndex={2}
                                    autoComplete="email"
                                    placeholder="nama@email.com"
                                    className="rounded-2xl border-neutral-200 dark:border-slate-700"
                                />
                                <p className="text-[11px] text-neutral-500 dark:text-neutral-400">
                                    Kode verifikasi 6-digit (OTP) akan
                                    dikirimkan ke email ini.
                                </p>
                                <InputError message={errors.email} />
                            </div>

                            <div className="space-y-1.5">
                                <Label
                                    htmlFor="password"
                                    className="text-xs font-bold text-neutral-700 dark:text-neutral-300"
                                >
                                    Kata Sandi (Minimal 12 Karakter)
                                </Label>
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    required
                                    tabIndex={3}
                                    autoComplete="new-password"
                                    placeholder="Minimal 12 karakter"
                                    passwordrules={passwordRules}
                                    className="rounded-2xl border-neutral-200 dark:border-slate-700"
                                />
                                <InputError message={errors.password} />
                            </div>

                            <div className="space-y-1.5">
                                <Label
                                    htmlFor="password_confirmation"
                                    className="text-xs font-bold text-neutral-700 dark:text-neutral-300"
                                >
                                    Konfirmasi Kata Sandi
                                </Label>
                                <PasswordInput
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    required
                                    tabIndex={4}
                                    autoComplete="new-password"
                                    placeholder="Ulangi kata sandi"
                                    className="rounded-2xl border-neutral-200 dark:border-slate-700"
                                />
                                <InputError
                                    message={errors.password_confirmation}
                                />
                            </div>

                            <Button
                                type="submit"
                                variant="tactile"
                                className="shadow-soft-md mt-2 w-full rounded-2xl py-5 font-bold"
                                tabIndex={5}
                                disabled={processing}
                            >
                                {processing && (
                                    <Spinner className="mr-2 h-4 w-4" />
                                )}
                                Buat Akun & Lanjutkan
                            </Button>
                        </div>

                        <div className="mt-4 border-t border-neutral-100 pt-4 text-center text-xs text-neutral-500 dark:border-slate-800 dark:text-neutral-400">
                            <span>Sudah memiliki akun? </span>
                            <Link
                                href={login()}
                                className="font-bold text-sky-600 hover:underline dark:text-sky-400"
                            >
                                Masuk ke Portal
                            </Link>
                        </div>
                    </>
                )}
            </Form>
        </>
    );
}

Daftar.layout = {
    title: 'Pendaftaran Akun Wali Murid',
    description:
        'Daftar mandiri untuk memantau perkembangan dan administrasi ananda di RA Al Kautsar',
};
