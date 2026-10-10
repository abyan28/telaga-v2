import { Form, Head, Link } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { email } from '@/routes/password';
import { login } from '@/routes';
import { KeyRound, ArrowLeft } from 'lucide-react';

type Props = {
    status?: string;
};

export default function LupaSandi({ status }: Props) {
    return (
        <>
            <Head title="Pemulihan Kata Sandi" />

            {status && (
                <div className="mb-4 rounded-2xl border border-emerald-200 bg-emerald-50 p-3 text-center text-xs font-semibold text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">
                    {status}
                </div>
            )}

            <div className="mb-4 flex flex-col items-center text-center">
                <div className="mb-2 flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-100 text-amber-600 shadow-xs dark:bg-amber-950/60 dark:text-amber-400">
                    <KeyRound className="h-6 w-6" />
                </div>
                <p className="max-w-sm text-xs text-neutral-500 dark:text-neutral-400">
                    Masukkan alamat email yang terdaftar. Kami akan mengirimkan
                    6-digit kode verifikasi untuk mengatur ulang kata sandi
                    Anda.
                </p>
            </div>

            <Form {...email.form()} className="flex flex-col gap-4">
                {({ processing, errors }) => (
                    <>
                        <div className="space-y-4">
                            <div className="space-y-1.5">
                                <Label
                                    htmlFor="email"
                                    className="text-xs font-bold text-neutral-700 dark:text-neutral-300"
                                >
                                    Alamat Email Terdaftar
                                </Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    required
                                    autoFocus
                                    tabIndex={1}
                                    autoComplete="email"
                                    placeholder="nama@email.com"
                                    className="rounded-2xl border-neutral-200 dark:border-slate-700"
                                />
                                <InputError message={errors.email} />
                            </div>

                            <Button
                                type="submit"
                                variant="tactile"
                                className="shadow-soft-md mt-2 w-full rounded-2xl py-5 font-bold"
                                tabIndex={2}
                                disabled={processing}
                            >
                                {processing && (
                                    <Spinner className="mr-2 h-4 w-4" />
                                )}
                                Kirim Kode Verifikasi
                            </Button>
                        </div>

                        <div className="mt-4 border-t border-neutral-100 pt-4 text-center text-xs text-neutral-500 dark:border-slate-800 dark:text-neutral-400">
                            <Link
                                href={login()}
                                className="inline-flex items-center gap-1 font-bold text-sky-600 hover:underline dark:text-sky-400"
                            >
                                <ArrowLeft className="h-3.5 w-3.5" />
                                <span>Kembali ke Halaman Masuk</span>
                            </Link>
                        </div>
                    </>
                )}
            </Form>
        </>
    );
}

LupaSandi.layout = {
    title: 'Lupa Kata Sandi',
    description: 'Atur ulang kata sandi akun TELAGA Anda dengan aman',
};
