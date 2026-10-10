import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/password/confirm';
import { ShieldCheck } from 'lucide-react';

export default function ConfirmPassword() {
    return (
        <>
            <Head title="Konfirmasi Kata Sandi" />

            <div className="mb-4 flex flex-col items-center text-center">
                <div className="mb-2 flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-100 text-amber-600 shadow-xs dark:bg-amber-950/60 dark:text-amber-400">
                    <ShieldCheck className="h-6 w-6" />
                </div>
                <p className="max-w-sm text-xs text-neutral-500 dark:text-neutral-400">
                    Area keamanan sensitif. Silakan konfirmasi kata sandi Anda
                    terlebih dahulu sebelum melanjutkan.
                </p>
            </div>

            <Form {...store.form()} resetOnSuccess={['password']}>
                {({ processing, errors }) => (
                    <div className="space-y-4">
                        <div className="space-y-1.5">
                            <Label
                                htmlFor="password"
                                className="text-xs font-bold text-neutral-700 dark:text-neutral-300"
                            >
                                Kata Sandi Anda
                            </Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                placeholder="Masukkan kata sandi"
                                autoComplete="current-password"
                                autoFocus
                                className="rounded-2xl border-neutral-200 dark:border-slate-700"
                            />
                            <InputError message={errors.password} />
                        </div>

                        <Button
                            type="submit"
                            variant="tactile"
                            className="shadow-soft-md w-full rounded-2xl py-5 font-bold"
                            disabled={processing}
                            data-test="confirm-password-button"
                        >
                            {processing && <Spinner className="mr-2 h-4 w-4" />}
                            Konfirmasi Kata Sandi
                        </Button>
                    </div>
                )}
            </Form>
        </>
    );
}

ConfirmPassword.layout = {
    title: 'Konfirmasi Keamanan',
    description: 'Verifikasi identitas Anda untuk mengakses tindakan sensitif',
};
