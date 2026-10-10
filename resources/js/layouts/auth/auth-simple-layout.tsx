import { Link } from '@inertiajs/react';
import AppLogo from '@/components/app-logo';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';
import { ArrowLeft, Sparkles } from 'lucide-react';

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        <div className="relative flex min-h-svh flex-col items-center justify-center overflow-hidden bg-[#FAF9F6] p-4 font-sans text-neutral-800 transition-colors duration-300 sm:p-6 md:p-10 dark:bg-[#0A0F1D] dark:text-neutral-100">
            {/* Ambient Background Gradient Mesh Orbs (Neat & Feral UI inspired) */}
            <div className="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
                <div className="pattern-dots mask-radial-faded absolute inset-0 opacity-70" />
                <div className="absolute -top-28 -left-28 h-96 w-96 rounded-full bg-sky-400/25 blur-[100px] dark:bg-sky-600/20" />
                <div className="absolute -right-28 -bottom-28 h-96 w-96 rounded-full bg-amber-300/25 blur-[100px] dark:bg-amber-500/15" />
                <div className="absolute top-1/2 left-1/2 h-80 w-80 -translate-x-1/2 -translate-y-1/2 rounded-full bg-indigo-400/15 blur-[120px] dark:bg-indigo-600/10" />
            </div>

            <div className="relative z-10 w-full max-w-md">
                {/* Header Logo */}
                <div className="mb-7 flex flex-col items-center">
                    <Link
                        href={home()}
                        className="group flex flex-col items-center gap-2 transition-transform hover:scale-[1.02]"
                    >
                        <AppLogo />
                    </Link>
                </div>

                {/* Glassmorphic Super-Squircle Card (Beautiful UI inspired) */}
                <div className="glass-panel-elevated relative overflow-hidden rounded-4xl p-6 shadow-2xl transition-all sm:p-9">
                    {/* Top Glowing Pill Badge */}
                    <div className="mb-6 flex justify-center">
                        <div className="inline-flex items-center gap-2 rounded-full border border-sky-300/50 bg-sky-50/70 px-3.5 py-1 text-xs font-bold text-sky-800 backdrop-blur-md dark:border-sky-500/30 dark:bg-sky-950/50 dark:text-sky-300">
                            <span className="relative flex h-2 w-2">
                                <span className="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75" />
                                <span className="relative inline-flex h-2 w-2 rounded-full bg-emerald-500" />
                            </span>
                            <span>Portal Terpadu RA Al Kautsar</span>
                            <Sparkles className="h-3 w-3 text-amber-500" />
                        </div>
                    </div>

                    <div className="mb-6 space-y-2 text-center">
                        <h1 className="text-2xl font-black tracking-tight text-neutral-900 sm:text-3xl dark:text-white">
                            {title}
                        </h1>
                        {description && (
                            <p className="text-xs leading-relaxed font-medium text-neutral-600 sm:text-sm dark:text-neutral-400">
                                {description}
                            </p>
                        )}
                    </div>

                    {children}
                </div>

                {/* Return to home link */}
                <div className="mt-7 text-center">
                    <Link
                        href={home()}
                        className="group inline-flex items-center gap-2 text-xs font-bold text-neutral-600 transition-colors hover:text-sky-600 dark:text-neutral-400 dark:hover:text-sky-400"
                    >
                        <ArrowLeft className="h-3.5 w-3.5 transition-transform group-hover:-translate-x-1" />
                        <span>Kembali ke Beranda Utama</span>
                    </Link>
                </div>
            </div>
        </div>
    );
}
