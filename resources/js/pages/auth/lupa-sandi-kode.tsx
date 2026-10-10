import { useState, useEffect } from 'react';
import { Head, useForm, router } from '@inertiajs/react';
import { KeyRound, RefreshCw, CheckCircle2 } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { verifikasi } from '@/routes/password/kode';
import { email } from '@/routes/password';

type Props = {
    email_tersamar: string;
    jeda_kirim_ulang_detik: number;
    ttl_menit: number;
    status?: string;
};

export default function LupaSandiKode({
    email_tersamar,
    jeda_kirim_ulang_detik,
    ttl_menit,
    status,
}: Props) {
    const [countdown, setCountdown] = useState(jeda_kirim_ulang_detik || 0);
    const [sendingResend, setSendingResend] = useState(false);

    const { data, setData, post, processing, errors } = useForm({
        kode: '',
    });

    useEffect(() => {
        if (countdown <= 0) return;

        const timer = setInterval(() => {
            setCountdown((prev) => (prev > 0 ? prev - 1 : 0));
        }, 1000);

        return () => clearInterval(timer);
    }, [countdown]);

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        post(verifikasi().url);
    };

    const handleResend = (e: React.FormEvent) => {
        e.preventDefault();
        if (countdown > 0 || sendingResend) return;

        setSendingResend(true);
        router.post(
            email().url,
            {},
            {
                onFinish: () => {
                    setSendingResend(false);
                    setCountdown(jeda_kirim_ulang_detik || 60);
                },
            },
        );
    };

    return (
        <>
            <Head title="Verifikasi Kode Pemulihan" />

            {status && (
                <div className="mb-4 flex items-center justify-center gap-2 rounded-2xl border border-emerald-200 bg-emerald-50 p-3 text-center text-xs font-semibold text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">
                    <CheckCircle2 className="h-4 w-4 shrink-0" />
                    <span>{status}</span>
                </div>
            )}

            <div className="flex flex-col items-center space-y-4 text-center">
                <div className="flex h-14 w-14 items-center justify-center rounded-3xl bg-amber-100 text-amber-600 shadow-xs dark:bg-amber-950/60 dark:text-amber-400">
                    <KeyRound className="h-7 w-7" />
                </div>

                <div className="space-y-1">
                    <p className="text-xs text-neutral-500 dark:text-neutral-400">
                        Kode 6-digit pemulihan telah dikirimkan ke:
                    </p>
                    <p className="font-mono text-sm font-bold text-neutral-800 dark:text-neutral-200">
                        {email_tersamar}
                    </p>
                    <p className="text-[11px] text-neutral-400 dark:text-neutral-500">
                        Kode berlaku selama {ttl_menit} menit.
                    </p>
                </div>

                <form onSubmit={handleSubmit} className="w-full space-y-5 pt-2">
                    <div className="flex flex-col items-center gap-2">
                        <InputOTP
                            maxLength={6}
                            value={data.kode}
                            onChange={(val) => setData('kode', val)}
                            disabled={processing}
                        >
                            <InputOTPGroup className="gap-2 sm:gap-2.5">
                                <InputOTPSlot
                                    index={0}
                                    className="h-12 w-11 rounded-2xl border-neutral-300 font-mono text-lg font-bold dark:border-slate-700"
                                />
                                <InputOTPSlot
                                    index={1}
                                    className="h-12 w-11 rounded-2xl border-neutral-300 font-mono text-lg font-bold dark:border-slate-700"
                                />
                                <InputOTPSlot
                                    index={2}
                                    className="h-12 w-11 rounded-2xl border-neutral-300 font-mono text-lg font-bold dark:border-slate-700"
                                />
                                <InputOTPSlot
                                    index={3}
                                    className="h-12 w-11 rounded-2xl border-neutral-300 font-mono text-lg font-bold dark:border-slate-700"
                                />
                                <InputOTPSlot
                                    index={4}
                                    className="h-12 w-11 rounded-2xl border-neutral-300 font-mono text-lg font-bold dark:border-slate-700"
                                />
                                <InputOTPSlot
                                    index={5}
                                    className="h-12 w-11 rounded-2xl border-neutral-300 font-mono text-lg font-bold dark:border-slate-700"
                                />
                            </InputOTPGroup>
                        </InputOTP>

                        <InputError message={errors.kode} />
                    </div>

                    <Button
                        type="submit"
                        variant="tactile"
                        className="shadow-soft-md w-full rounded-2xl py-5 font-bold"
                        disabled={processing || data.kode.length !== 6}
                    >
                        {processing && <Spinner className="mr-2 h-4 w-4" />}
                        Verifikasi Kode
                    </Button>
                </form>

                <div className="w-full pt-2 text-center">
                    <button
                        type="button"
                        onClick={handleResend}
                        disabled={countdown > 0 || sendingResend}
                        className="inline-flex items-center gap-1.5 text-xs font-semibold text-neutral-600 transition-colors hover:text-sky-600 disabled:opacity-60 disabled:hover:text-neutral-600 dark:text-neutral-400 dark:hover:text-sky-400"
                    >
                        {sendingResend && (
                            <RefreshCw className="h-3.5 w-3.5 animate-spin" />
                        )}
                        {countdown > 0 ? (
                            <span>
                                Kirim ulang kode dalam{' '}
                                <strong className="font-mono text-amber-600 dark:text-amber-400">
                                    {countdown}s
                                </strong>
                            </span>
                        ) : (
                            <span className="font-bold text-sky-600 underline dark:text-sky-400">
                                Kirim Ulang Kode Pemulihan
                            </span>
                        )}
                    </button>
                </div>
            </div>
        </>
    );
}

LupaSandiKode.layout = {
    title: 'Masukkan Kode Pemulihan',
    description:
        'Verifikasi kode 6-digit untuk melanjutkan penggantian kata sandi',
};
