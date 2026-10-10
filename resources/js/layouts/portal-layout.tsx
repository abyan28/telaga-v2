import React from 'react';
import { Link, usePage } from '@inertiajs/react';
import {
    Bell,
    CheckCircle2,
    AlertCircle,
    Home,
    LogOut,
    Sparkles,
    User,
    Menu,
    X,
} from 'lucide-react';
import type { PropsBersama } from '@/types/shared';

interface PortalLayoutProps {
    children: React.ReactNode;
    title?: string;
}

export default function PortalLayout({ children, title }: PortalLayoutProps) {
    const { auth, flash, notifikasi, profil_sekolah } =
        usePage<PropsBersama>().props;
    const [mobileMenuOpen, setMobileMenuOpen] = React.useState(false);
    const schoolName = profil_sekolah?.nama || 'RA AL KAUTSAR';

    return (
        <div className="flex min-h-screen flex-col bg-background font-sans text-foreground">
            {/* Top Bar Pengumuman Sekolah */}
            <div className="flex items-center justify-center gap-2 bg-sky-600 px-4 py-2 text-center text-xs font-bold text-white">
                <span className="rounded-full bg-pastel-yellow px-2 py-0.5 text-[10px] font-black text-amber-900">
                    PORTAL WALI
                </span>
                <span>
                    Selamat datang di Portal Resmi Orang Tua & Wali Murid{' '}
                    {schoolName}
                </span>
            </div>

            {/* Main Header / Navbar (Desktop & Mobile) */}
            <header className="sticky top-0 z-30 border-b border-border bg-card/90 shadow-xs backdrop-blur-md">
                <div className="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
                    {/* Brand */}
                    <div className="flex items-center gap-3">
                        <Link
                            href="/dashboard"
                            className="flex items-center gap-2.5"
                        >
                            <div className="flex size-10 items-center justify-center rounded-2xl bg-gradient-to-tr from-sky-600 to-sky-400 text-white shadow-sm shadow-sky-200 dark:shadow-none">
                                <Sparkles className="size-5" />
                            </div>
                            <div>
                                <span className="block font-display text-base leading-tight font-black tracking-tight text-foreground">
                                    {schoolName}
                                </span>
                                <span className="block text-[11px] font-semibold text-muted-foreground">
                                    Portal Wali Murid
                                </span>
                            </div>
                        </Link>
                    </div>

                    {/* Desktop Navigation */}
                    <nav className="hidden items-center gap-6 text-sm font-bold text-muted-foreground md:flex">
                        <Link
                            href="/dashboard"
                            className="flex items-center gap-1.5 transition-colors hover:text-primary"
                        >
                            <Home className="size-4" />
                            <span>Beranda</span>
                        </Link>
                        <Link
                            href="/notifikasi"
                            className="relative flex items-center gap-1.5 transition-colors hover:text-primary"
                        >
                            <Bell className="size-4" />
                            <span>Notifikasi</span>
                            {notifikasi && notifikasi.belum_dibaca > 0 && (
                                <span className="py-0.2 rounded-full bg-amber-500 px-1.5 text-[10px] font-black text-white">
                                    {notifikasi.belum_dibaca}
                                </span>
                            )}
                        </Link>
                        <Link
                            href="/settings/profile"
                            className="flex items-center gap-1.5 transition-colors hover:text-primary"
                        >
                            <User className="size-4" />
                            <span>Profil & Akun</span>
                        </Link>
                    </nav>

                    {/* Desktop User Info & Logout */}
                    <div className="hidden items-center gap-3 md:flex">
                        <div className="text-right">
                            <span className="block text-xs font-black text-foreground">
                                {auth?.pengguna?.nama || 'Wali Murid'}
                            </span>
                            <span className="block text-[10px] font-semibold text-muted-foreground">
                                {auth?.pengguna?.email || ''}
                            </span>
                        </div>
                        <Link
                            href="/logout"
                            method="post"
                            as="button"
                            className="rounded-xl p-2 text-muted-foreground transition-colors hover:bg-muted hover:text-destructive"
                            title="Keluar"
                        >
                            <LogOut className="size-4" />
                        </Link>
                    </div>

                    {/* Mobile Menu Hamburger Toggle */}
                    <div className="flex items-center gap-2 md:hidden">
                        <Link
                            href="/notifikasi"
                            className="relative rounded-xl p-2 text-muted-foreground"
                        >
                            <Bell className="size-5" />
                            {notifikasi && notifikasi.belum_dibaca > 0 && (
                                <span className="absolute top-1.5 right-1.5 size-2 rounded-full bg-amber-500" />
                            )}
                        </Link>
                        <button
                            onClick={() => setMobileMenuOpen(!mobileMenuOpen)}
                            className="rounded-xl p-2 text-muted-foreground hover:bg-muted"
                        >
                            {mobileMenuOpen ? (
                                <X className="size-6" />
                            ) : (
                                <Menu className="size-6" />
                            )}
                        </button>
                    </div>
                </div>

                {/* Mobile Drawer Dropdown */}
                {mobileMenuOpen && (
                    <div className="space-y-3 border-b border-border bg-card p-4 md:hidden">
                        <div className="rounded-2xl bg-muted/50 p-3">
                            <span className="block text-xs font-black text-foreground">
                                {auth?.pengguna?.nama || 'Wali Murid'}
                            </span>
                            <span className="block text-[11px] text-muted-foreground">
                                {auth?.pengguna?.email}
                            </span>
                        </div>
                        <nav className="space-y-1 text-sm font-bold">
                            <Link
                                href="/dashboard"
                                onClick={() => setMobileMenuOpen(false)}
                                className="flex items-center gap-2 rounded-xl px-3 py-2 hover:bg-muted"
                            >
                                <Home className="size-4" />
                                <span>Beranda</span>
                            </Link>
                            <Link
                                href="/notifikasi"
                                onClick={() => setMobileMenuOpen(false)}
                                className="flex items-center justify-between rounded-xl px-3 py-2 hover:bg-muted"
                            >
                                <div className="flex items-center gap-2">
                                    <Bell className="size-4" />
                                    <span>Notifikasi</span>
                                </div>
                                {notifikasi && notifikasi.belum_dibaca > 0 && (
                                    <span className="rounded-full bg-amber-500 px-2 py-0.5 text-xs font-black text-white">
                                        {notifikasi.belum_dibaca}
                                    </span>
                                )}
                            </Link>
                            <Link
                                href="/settings/profile"
                                onClick={() => setMobileMenuOpen(false)}
                                className="flex items-center gap-2 rounded-xl px-3 py-2 hover:bg-muted"
                            >
                                <User className="size-4" />
                                <span>Profil & Akun</span>
                            </Link>
                            <Link
                                href="/logout"
                                method="post"
                                as="button"
                                className="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-left text-destructive hover:bg-destructive/10"
                            >
                                <LogOut className="size-4" />
                                <span>Keluar dari Akun</span>
                            </Link>
                        </nav>
                    </div>
                )}
            </header>

            {/* Main Content Area */}
            <main className="mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-6 md:py-8">
                {/* Flash Messages */}
                {flash?.sukses && (
                    <div className="mb-6 flex items-center gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-xs font-bold text-emerald-800 shadow-xs dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200">
                        <CheckCircle2 className="size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                        <span>{flash.sukses}</span>
                    </div>
                )}
                {flash?.galat && (
                    <div className="mb-6 flex items-center gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-xs font-bold text-rose-800 shadow-xs dark:border-rose-800 dark:bg-rose-950/60 dark:text-rose-200">
                        <AlertCircle className="size-4 shrink-0 text-rose-600 dark:text-rose-400" />
                        <span>{flash.galat}</span>
                    </div>
                )}

                {title && (
                    <div className="mb-6">
                        <h1 className="font-display text-2xl font-black text-foreground">
                            {title}
                        </h1>
                    </div>
                )}

                {children}
            </main>

            {/* Footer Ramah */}
            <footer className="border-t border-border bg-card/60 py-6 text-center text-xs text-muted-foreground">
                <div className="mx-auto max-w-6xl px-4">
                    © 2026 {schoolName}. Sistem Informasi Didukung oleh TELAGA
                    v2.
                </div>
            </footer>
        </div>
    );
}
