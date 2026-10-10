import { useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import {
    Menu,
    X,
    Sun,
    Moon,
    PhoneCall,
    ChevronRight,
    Clock,
    MapPin,
    Mail,
    Sparkles,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { useAppearance } from '@/hooks/use-appearance';
import { home, login, daftar, dashboard } from '@/routes';
import type { PropsBersama } from '@/types/shared';

interface PublicLayoutProps {
    children: React.ReactNode;
}

export default function PublicLayout({ children }: PublicLayoutProps) {
    const { auth, profil_sekolah } = usePage<PropsBersama>().props;
    const { resolvedAppearance, updateAppearance } = useAppearance();
    const [mobileMenuOpen, setMobileMenuOpen] = useState(false);

    const toggleTheme = () => {
        updateAppearance(resolvedAppearance === 'dark' ? 'light' : 'dark');
    };

    return (
        <div className="relative flex min-h-screen flex-col overflow-x-hidden bg-[#FAF9F6] font-sans text-neutral-800 transition-colors duration-300 selection:bg-sky-500 selection:text-white dark:bg-[#0A0F1D] dark:text-neutral-100">
            {/* Ambient Background Gradient Glows (Neat & Feral UI inspired) */}
            <div className="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
                <div className="pattern-dots mask-radial-faded absolute inset-0 opacity-70" />
                <div className="absolute -top-32 left-1/4 h-96 w-96 rounded-full bg-sky-400/20 blur-[100px] dark:bg-sky-600/15" />
                <div className="absolute top-1/3 -right-24 h-[420px] w-[420px] rounded-full bg-amber-300/20 blur-[110px] dark:bg-amber-500/10" />
                <div className="absolute bottom-10 left-10 h-96 w-96 rounded-full bg-teal-400/15 blur-[120px] dark:bg-teal-600/10" />
            </div>

            {/* 1. Pengumuman Top Bar with Gradient Shimmer */}
            <div className="relative z-50 border-b border-sky-400/20 bg-gradient-to-r from-sky-600 via-sky-500 to-amber-500 px-4 py-2 text-xs font-medium text-white shadow-xs md:text-sm">
                <div className="mx-auto flex max-w-7xl items-center justify-between gap-4">
                    <div className="flex items-center gap-2 overflow-hidden text-ellipsis whitespace-nowrap">
                        <span className="relative flex h-2 w-2 shrink-0">
                            <span className="absolute inline-flex h-full w-full animate-ping rounded-full bg-amber-300 opacity-75" />
                            <span className="relative inline-flex h-2 w-2 rounded-full bg-amber-200" />
                        </span>
                        <Badge
                            variant="pastel-warning"
                            className="shrink-0 rounded-full border border-amber-300/50 bg-amber-400/30 px-2 py-0.5 text-[11px] font-extrabold text-white"
                        >
                            PPDB 2026/2027
                        </Badge>
                        <span className="truncate font-semibold tracking-wide text-white/95">
                            Penerimaan Murid Baru Telah Dibuka! Kuota Sentra
                            Terbatas.
                        </span>
                    </div>
                    <div className="flex shrink-0 items-center gap-4 text-xs font-bold">
                        <Link
                            href="/#ppdb"
                            className="group flex items-center gap-1 text-white/95 transition-colors hover:text-amber-200"
                        >
                            <span>Info & Alur</span>
                            <ChevronRight className="h-3.5 w-3.5 transition-transform group-hover:translate-x-0.5" />
                        </Link>
                        <span className="hidden text-white/40 sm:inline-block">
                            |
                        </span>
                        <a
                            href="https://wa.me/6281234567890"
                            target="_blank"
                            rel="noreferrer"
                            className="hidden items-center gap-1 text-white/95 transition-colors hover:text-amber-200 sm:flex"
                        >
                            <PhoneCall className="h-3.5 w-3.5" />
                            <span>Hubungi Kami</span>
                        </a>
                    </div>
                </div>
            </div>

            {/* 2. Floating Glassmorphism Header */}
            <header className="sticky top-3 z-40 mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
                <div className="glass-panel-elevated rounded-3xl transition-all duration-300 hover:shadow-2xl">
                    <div className="flex h-18 items-center justify-between px-4 sm:px-6">
                        {/* Logo & School Identity */}
                        <div className="flex items-center gap-3">
                            <Link
                                href={home()}
                                className="group flex items-center gap-2 transition-transform hover:scale-[1.02]"
                            >
                                <AppLogo />
                            </Link>
                        </div>

                        {/* Desktop Navigation Links */}
                        <nav className="hidden items-center gap-7 text-sm font-bold text-neutral-600 md:flex dark:text-neutral-300">
                            <Link
                                href="/#beranda"
                                className="relative py-1 transition-colors hover:text-sky-600 dark:hover:text-sky-400"
                            >
                                Beranda
                            </Link>
                            <Link
                                href="/#program"
                                className="relative py-1 transition-colors hover:text-sky-600 dark:hover:text-sky-400"
                            >
                                Program Unggulan
                            </Link>
                            <Link
                                href="/#fasilitas"
                                className="relative py-1 transition-colors hover:text-sky-600 dark:hover:text-sky-400"
                            >
                                Fasilitas & Sentra
                            </Link>
                            <Link
                                href="/#ppdb"
                                className="relative py-1 transition-colors hover:text-sky-600 dark:hover:text-sky-400"
                            >
                                Biaya & PPDB
                            </Link>
                            <Link
                                href="/#kontak"
                                className="relative py-1 transition-colors hover:text-sky-600 dark:hover:text-sky-400"
                            >
                                Kontak
                            </Link>
                        </nav>

                        {/* Right Action Buttons */}
                        <div className="hidden items-center gap-3 sm:flex">
                            <button
                                onClick={toggleTheme}
                                aria-label="Toggle Theme"
                                className="group rounded-2xl border border-sky-200/60 bg-white/70 p-2.5 text-neutral-600 shadow-2xs backdrop-blur-md transition-all hover:scale-105 hover:border-sky-300 hover:text-neutral-900 dark:border-slate-700/80 dark:bg-slate-800/80 dark:text-neutral-300 dark:hover:text-white"
                            >
                                {resolvedAppearance === 'dark' ? (
                                    <Sun className="h-4 w-4 text-amber-400 transition-transform group-hover:rotate-45" />
                                ) : (
                                    <Moon className="h-4 w-4 text-sky-600 transition-transform group-hover:-rotate-12" />
                                )}
                            </button>

                            {auth?.pengguna ? (
                                <Link href={dashboard()}>
                                    <Button
                                        variant="tactile"
                                        size="sm"
                                        className="glow-ambient-sky rounded-2xl px-5 font-bold"
                                    >
                                        Buka Portal
                                        <ChevronRight className="ml-1 h-4 w-4" />
                                    </Button>
                                </Link>
                            ) : (
                                <>
                                    <Link href={login()}>
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            className="rounded-2xl border-sky-300/80 bg-white/60 font-bold text-sky-700 backdrop-blur-sm transition-all hover:bg-sky-50 dark:border-slate-700 dark:bg-slate-800/60 dark:text-sky-300 dark:hover:bg-slate-800"
                                        >
                                            Masuk Portal
                                        </Button>
                                    </Link>
                                    <Link href={daftar()}>
                                        <Button
                                            variant="tactile"
                                            size="sm"
                                            className="glow-ambient-sky rounded-2xl px-4 font-bold"
                                        >
                                            <Sparkles className="mr-1.5 h-3.5 w-3.5 text-amber-300" />
                                            Daftar PPDB Wali
                                        </Button>
                                    </Link>
                                </>
                            )}
                        </div>

                        {/* Mobile Hamburger Button */}
                        <div className="flex items-center gap-2 md:hidden">
                            <button
                                onClick={toggleTheme}
                                aria-label="Toggle Theme"
                                className="rounded-2xl border border-sky-200/60 bg-white/70 p-2 text-neutral-600 backdrop-blur-md dark:border-slate-700 dark:bg-slate-800 dark:text-neutral-300"
                            >
                                {resolvedAppearance === 'dark' ? (
                                    <Sun className="h-4 w-4 text-amber-400" />
                                ) : (
                                    <Moon className="h-4 w-4 text-sky-600" />
                                )}
                            </button>
                            <button
                                onClick={() =>
                                    setMobileMenuOpen(!mobileMenuOpen)
                                }
                                aria-label="Toggle Menu"
                                className="rounded-2xl border border-sky-200/60 bg-white/70 p-2 text-neutral-700 shadow-2xs backdrop-blur-md dark:border-slate-700 dark:bg-slate-800 dark:text-neutral-200"
                            >
                                {mobileMenuOpen ? (
                                    <X className="h-5 w-5" />
                                ) : (
                                    <Menu className="h-5 w-5" />
                                )}
                            </button>
                        </div>
                    </div>

                    {/* Mobile Dropdown Menu with Glassmorphism */}
                    {mobileMenuOpen && (
                        <div className="border-t border-sky-100/80 px-4 pt-3 pb-5 md:hidden dark:border-slate-800">
                            <nav className="flex flex-col space-y-2 text-sm font-bold text-neutral-700 dark:text-neutral-200">
                                <Link
                                    href="/#beranda"
                                    onClick={() => setMobileMenuOpen(false)}
                                    className="rounded-2xl px-3.5 py-2.5 transition-colors hover:bg-sky-50 dark:hover:bg-slate-800"
                                >
                                    Beranda
                                </Link>
                                <Link
                                    href="/#program"
                                    onClick={() => setMobileMenuOpen(false)}
                                    className="rounded-2xl px-3.5 py-2.5 transition-colors hover:bg-sky-50 dark:hover:bg-slate-800"
                                >
                                    Program Unggulan
                                </Link>
                                <Link
                                    href="/#fasilitas"
                                    onClick={() => setMobileMenuOpen(false)}
                                    className="rounded-2xl px-3.5 py-2.5 transition-colors hover:bg-sky-50 dark:hover:bg-slate-800"
                                >
                                    Fasilitas & Sentra
                                </Link>
                                <Link
                                    href="/#ppdb"
                                    onClick={() => setMobileMenuOpen(false)}
                                    className="rounded-2xl px-3.5 py-2.5 transition-colors hover:bg-sky-50 dark:hover:bg-slate-800"
                                >
                                    Biaya & Pendaftaran PPDB
                                </Link>
                                <Link
                                    href="/#kontak"
                                    onClick={() => setMobileMenuOpen(false)}
                                    className="rounded-2xl px-3.5 py-2.5 transition-colors hover:bg-sky-50 dark:hover:bg-slate-800"
                                >
                                    Kontak & Alamat
                                </Link>
                            </nav>
                            <div className="mt-3 flex flex-col gap-2.5 border-t border-neutral-100 pt-3 dark:border-slate-800">
                                {auth?.pengguna ? (
                                    <Link
                                        href={dashboard()}
                                        onClick={() => setMobileMenuOpen(false)}
                                    >
                                        <Button
                                            variant="tactile"
                                            className="w-full rounded-2xl font-bold"
                                        >
                                            Buka Portal Sekolah
                                        </Button>
                                    </Link>
                                ) : (
                                    <>
                                        <Link
                                            href={login()}
                                            onClick={() =>
                                                setMobileMenuOpen(false)
                                            }
                                        >
                                            <Button
                                                variant="outline"
                                                className="w-full rounded-2xl border-sky-300 font-bold text-sky-700 dark:border-slate-700 dark:text-sky-300"
                                            >
                                                Masuk Portal
                                            </Button>
                                        </Link>
                                        <Link
                                            href={daftar()}
                                            onClick={() =>
                                                setMobileMenuOpen(false)
                                            }
                                        >
                                            <Button
                                                variant="tactile"
                                                className="w-full rounded-2xl font-bold"
                                            >
                                                <Sparkles className="mr-1.5 h-4 w-4 text-amber-300" />
                                                Daftar PPDB Wali
                                            </Button>
                                        </Link>
                                    </>
                                )}
                            </div>
                        </div>
                    )}
                </div>
            </header>

            {/* 3. Main Content Area */}
            <main className="flex-1">{children}</main>

            {/* 4. Sleek Futuristic Footer */}
            <footer className="relative mt-20 border-t border-sky-200/60 bg-white/70 text-sm backdrop-blur-xl transition-colors dark:border-slate-800/80 dark:bg-slate-950/70">
                <div className="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
                    <div className="grid grid-cols-1 gap-10 md:grid-cols-4">
                        {/* Kolom 1: Profil Sekolah */}
                        <div className="space-y-4 md:col-span-2">
                            <div className="flex items-center gap-3">
                                <AppLogo />
                            </div>
                            <p className="max-w-md text-sm leading-relaxed text-neutral-600 dark:text-neutral-400">
                                RA Al Kautsar adalah Raudhatul Athfal (PAUD)
                                unggulan yang berkomitmen mencetak generasi
                                qur'ani yang berakhlak mulia, cerdas, ceria, dan
                                mandiri dengan kurikulum sentra modern
                                terintegrasi.
                            </p>
                            <div className="flex flex-wrap gap-2 pt-2">
                                <Badge
                                    variant="pastel-info"
                                    className="rounded-xl border border-sky-200 px-3 py-1 font-bold dark:border-sky-800"
                                >
                                    Terakreditasi A
                                </Badge>
                                <Badge
                                    variant="pastel-success"
                                    className="rounded-xl border border-emerald-200 px-3 py-1 font-bold dark:border-emerald-800"
                                >
                                    Kurikulum Merdeka
                                </Badge>
                                <Badge
                                    variant="pastel-peach"
                                    className="rounded-xl border border-amber-200 px-3 py-1 font-bold dark:border-amber-800"
                                >
                                    Metode Sentra Anak
                                </Badge>
                            </div>
                        </div>

                        {/* Kolom 2: Tautan Pintas */}
                        <div className="space-y-3">
                            <h4 className="text-base font-extrabold text-neutral-900 dark:text-white">
                                Informasi & Portal
                            </h4>
                            <ul className="space-y-2.5 text-sm font-medium text-neutral-600 dark:text-neutral-400">
                                <li>
                                    <Link
                                        href="/#ppdb"
                                        className="transition-colors hover:text-sky-600 dark:hover:text-sky-400"
                                    >
                                        Penerimaan Murid Baru (PPDB)
                                    </Link>
                                </li>
                                <li>
                                    <Link
                                        href={daftar()}
                                        className="transition-colors hover:text-sky-600 dark:hover:text-sky-400"
                                    >
                                        Registrasi Akun Wali Murid
                                    </Link>
                                </li>
                                <li>
                                    <Link
                                        href={login()}
                                        className="transition-colors hover:text-sky-600 dark:hover:text-sky-400"
                                    >
                                        Portal Pengajar & Pegawai
                                    </Link>
                                </li>
                                <li>
                                    <Link
                                        href="/#program"
                                        className="transition-colors hover:text-sky-600 dark:hover:text-sky-400"
                                    >
                                        Program Tahfidz & Doa Harian
                                    </Link>
                                </li>
                            </ul>
                        </div>

                        {/* Kolom 3: Kontak & Operasional */}
                        <div className="space-y-3">
                            <h4 className="text-base font-extrabold text-neutral-900 dark:text-white">
                                Kontak & Operasional
                            </h4>
                            <div className="space-y-3 text-sm text-neutral-600 dark:text-neutral-400">
                                <div className="flex items-start gap-2.5">
                                    <MapPin className="mt-0.5 h-4 w-4 shrink-0 text-sky-500" />
                                    <span>
                                        Jl. Pendidikan No. 12, Kompleks Al
                                        Kautsar, Indonesia
                                    </span>
                                </div>
                                <div className="flex items-center gap-2.5">
                                    <Clock className="h-4 w-4 shrink-0 text-sky-500" />
                                    <span>
                                        Senin - Jumat: 07.30 - 12.00 WIB
                                    </span>
                                </div>
                                <div className="flex items-center gap-2.5">
                                    <Mail className="h-4 w-4 shrink-0 text-sky-500" />
                                    <span>info@ra-alkautsar.sch.id</span>
                                </div>
                                <div className="flex items-center gap-2.5">
                                    <PhoneCall className="h-4 w-4 shrink-0 text-sky-500" />
                                    <span>+62 812-3456-7890 (Tata Usaha)</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div className="mt-12 flex flex-col items-center justify-between gap-4 border-t border-sky-100/80 pt-6 text-xs text-neutral-500 sm:flex-row dark:border-slate-800 dark:text-neutral-400">
                        <p>
                            &copy; 2026{' '}
                            {profil_sekolah?.nama || 'RA Al Kautsar'}. Didukung
                            oleh TELAGA v2 Ecosystem.
                        </p>
                        <div className="flex items-center gap-4 font-semibold">
                            <span>Sistem Informasi PAUD Terpadu</span>
                            <span>&bull;</span>
                            <span className="text-emerald-600 dark:text-emerald-400">
                                Aman & Terverifikasi
                            </span>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    );
}
