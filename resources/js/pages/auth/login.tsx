import { Form, Head, Link } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
import { daftar } from '@/routes';
import { Mail, Lock, LogIn } from 'lucide-react';

type Props = {
    status?: string;
    canResetPassword: boolean;
};

export default function Login({ status, canResetPassword }: Props) {
    return (
        <>
            <Head title="Masuk ke Akun" />

            {status && (
                <div className="mb-5 rounded-2xl border border-emerald-300 bg-emerald-50/80 p-3.5 text-center text-xs font-bold text-emerald-800 shadow-xs dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">
                    {status}
                </div>
            )}

            <Form
                {...store.form()}
                resetOnSuccess={['password']}
                className="flex flex-col gap-5"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="space-y-4">
                            {/* Email Input */}
                            <div className="space-y-1.5">
                                <Label
                                    htmlFor="email"
                                    className="flex items-center gap-1.5 text-xs font-bold text-neutral-700 dark:text-neutral-300"
                                >
                                    <Mail className="h-3.5 w-3.5 text-sky-500" />
                                    <span>Alamat Email</span>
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
                                    className="rounded-2xl border-neutral-200/90 bg-white/70 shadow-2xs backdrop-blur-sm transition-all focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 dark:border-slate-700/80 dark:bg-slate-800/70"
                                />
                                <InputError message={errors.email} />
                            </div>

                            {/* Password Input */}
                            <div className="space-y-1.5">
                                <div className="flex items-center justify-between">
                                    <Label
                                        htmlFor="password"
                                        className="flex items-center gap-1.5 text-xs font-bold text-neutral-700 dark:text-neutral-300"
                                    >
                                        <Lock className="h-3.5 w-3.5 text-sky-500" />
                                        <span>Kata Sandi</span>
                                    </Label>
                                    {canResetPassword && (
                                        <Link
                                            href={request()}
                                            className="text-xs font-bold text-sky-600 transition-colors hover:text-sky-700 hover:underline dark:text-sky-400 dark:hover:text-sky-300"
                                            tabIndex={5}
                                        >
                                            Lupa kata sandi?
                                        </Link>
                                    )}
                                </div>
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    required
                                    tabIndex={2}
                                    autoComplete="current-password"
                                    placeholder="Masukkan kata sandi"
                                    className="rounded-2xl border-neutral-200/90 bg-white/70 shadow-2xs backdrop-blur-sm transition-all focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 dark:border-slate-700/80 dark:bg-slate-800/70"
                                />
                                <InputError message={errors.password} />
                            </div>

                            {/* Remember Me Checkbox */}
                            <div className="flex items-center space-x-2.5 pt-1">
                                <Checkbox
                                    id="remember"
                                    name="remember"
                                    tabIndex={3}
                                    className="rounded-md border-neutral-300 data-[state=checked]:border-sky-600 data-[state=checked]:bg-sky-600"
                                />
                                <Label
                                    htmlFor="remember"
                                    className="cursor-pointer text-xs font-semibold text-neutral-600 select-none dark:text-neutral-400"
                                >
                                    Ingat saya di perangkat ini
                                </Label>
                            </div>

                            {/* Tactile Glowing Submit Button (Uiverse & Beautiful UI style) */}
                            <Button
                                type="submit"
                                variant="tactile"
                                className="glow-ambient-sky mt-2.5 w-full rounded-2xl py-6 font-black tracking-wide text-white transition-all hover:scale-[1.01]"
                                tabIndex={4}
                                disabled={processing}
                                data-test="login-button"
                            >
                                {processing ? (
                                    <Spinner className="mr-2 h-4 w-4" />
                                ) : (
                                    <LogIn className="mr-2 h-4 w-4" />
                                )}
                                Masuk ke Portal
                            </Button>
                        </div>

                        <div className="mt-5 border-t border-neutral-200/60 pt-4 text-center text-xs text-neutral-600 dark:border-slate-800 dark:text-neutral-400">
                            <span>Belum memiliki akun wali murid? </span>
                            <Link
                                href={daftar()}
                                className="font-extrabold text-sky-600 transition-colors hover:text-sky-700 hover:underline dark:text-sky-400 dark:hover:text-sky-300"
                            >
                                Daftar di Sini
                            </Link>
                        </div>
                    </>
                )}
            </Form>
        </>
    );
}

Login.layout = {
    title: 'Masuk ke Portal TELAGA',
    description: 'Silakan masukkan alamat email dan kata sandi Anda',
};
