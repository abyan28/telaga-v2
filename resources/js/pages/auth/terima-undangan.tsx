import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { simpan } from '@/routes/undangan';
import { UserCheck } from 'lucide-react';

type Props = {
    token: string;
    nama: string;
    email: string;
    passwordRules?: string;
};

export default function TerimaUndangan({
    token,
    nama,
    email,
    passwordRules,
}: Props) {
    return (
        <>
            <Head title="Aktivasi Akun Staf & Guru" />

            <div className="mb-5 flex flex-col items-center text-center">
                <div className="mb-3 flex h-14 w-14 items-center justify-center rounded-3xl bg-emerald-100 text-emerald-600 shadow-xs dark:bg-emerald-950/60 dark:text-emerald-400">
                    <UserCheck className="h-7 w-7" />
                </div>
                <h2 className="text-base font-bold text-neutral-800 dark:text-neutral-100">
                    Selamat Datang, {nama}!
                </h2>
                <p className="mt-0.5 font-mono text-xs text-neutral-500 dark:text-neutral-400">
                    {email}
                </p>
                <p className="mt-2 max-w-sm text-xs leading-relaxed text-neutral-500 dark:text-neutral-400">
                    Anda telah diundang untuk bergabung ke sistem informasi
                    TELAGA RA Al Kautsar. Buat kata sandi akun Anda untuk
                    mengaktifkan akses.
                </p>
            </div>

            <Form
                {...simpan.form({ token })}
                resetOnSuccess={['password', 'password_confirmation']}
                className="flex flex-col gap-4"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="space-y-4">
                            <div className="space-y-1.5">
                                <Label
                                    htmlFor="password"
                                    className="text-xs font-bold text-neutral-700 dark:text-neutral-300"
                                >
                                    Kata Sandi Baru (Minimal 12 Karakter)
                                </Label>
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    required
                                    autoFocus
                                    tabIndex={1}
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
                                    Ulangi Kata Sandi
                                </Label>
                                <PasswordInput
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    required
                                    tabIndex={2}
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
                                tabIndex={3}
                                disabled={processing}
                            >
                                {processing && (
                                    <Spinner className="mr-2 h-4 w-4" />
                                )}
                                Aktifkan Akun & Masuk
                            </Button>
                        </div>
                    </>
                )}
            </Form>
        </>
    );
}

TerimaUndangan.layout = {
    title: 'Aktivasi Akun Staf',
    description:
        'Atur kata sandi untuk mengaktifkan akun resmi RA Al Kautsar Anda',
};
