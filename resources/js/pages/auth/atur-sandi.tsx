import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { update } from '@/routes/password';
import { Lock } from 'lucide-react';

type Props = {
    passwordRules?: string;
};

export default function AturSandi({ passwordRules }: Props) {
    return (
        <>
            <Head title="Atur Kata Sandi Baru" />

            <div className="mb-4 flex flex-col items-center text-center">
                <div className="mb-2 flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-100 text-sky-600 shadow-xs dark:bg-sky-950/60 dark:text-sky-400">
                    <Lock className="h-6 w-6" />
                </div>
                <p className="max-w-sm text-xs text-neutral-500 dark:text-neutral-400">
                    Buat kata sandi baru yang kuat (minimal 12 karakter) untuk
                    menjaga keamanan akun Anda.
                </p>
            </div>

            <Form
                {...update.form()}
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
                                    Ulangi Kata Sandi Baru
                                </Label>
                                <PasswordInput
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    required
                                    tabIndex={2}
                                    autoComplete="new-password"
                                    placeholder="Ulangi kata sandi baru"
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
                                Simpan Kata Sandi Baru
                            </Button>
                        </div>
                    </>
                )}
            </Form>
        </>
    );
}

AturSandi.layout = {
    title: 'Atur Kata Sandi Baru',
    description: 'Masukkan kata sandi baru untuk akun Anda',
};
