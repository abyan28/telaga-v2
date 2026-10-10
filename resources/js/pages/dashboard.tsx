import { Head, Link, usePage } from '@inertiajs/react';
import {
    Smile,
    Calendar,
    PiggyBank,
    Users,
    ArrowRight,
    Sparkles,
    CheckCircle2,
    Bell,
    ShieldCheck,
} from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { dashboard } from '@/routes';
import { lihat as lihatNotif } from '@/routes/komunikasi/notifikasi';
import { lihat as lihatPengguna } from '@/routes/identitas/pengguna';
import type { PropsBersama } from '@/types/shared';

export default function Dashboard() {
    const { auth, tahun_ajaran_aktif, profil_sekolah } =
        usePage<PropsBersama>().props;
    const userName = auth?.pengguna?.nama || 'Pengguna';

    return (
        <div className="mx-auto max-w-7xl space-y-6 px-4 py-6 font-sans sm:px-6">
            <Head title="Beranda Operasional" />

            {/* 1. Cheerful Welcome Banner */}
            <div className="shadow-soft-lg relative overflow-hidden rounded-3xl bg-gradient-to-r from-sky-500 via-sky-600 to-indigo-600 p-6 text-white sm:rounded-4xl sm:p-8">
                <div className="pointer-events-none absolute top-0 right-0 h-80 w-80 rounded-full bg-white/10 blur-3xl" />

                <div className="relative z-10 max-w-2xl space-y-3">
                    <div className="flex flex-wrap items-center gap-2">
                        <Badge
                            variant="pastel-warning"
                            className="shrink-0 text-xs font-bold"
                        >
                            TP {tahun_ajaran_aktif?.nama || '2026/2027 Ganjil'}
                        </Badge>
                        <span className="text-xs font-medium text-sky-100">
                            {profil_sekolah?.nama || 'RA Al Kautsar'}
                        </span>
                    </div>

                    <h1 className="text-2xl font-extrabold tracking-tight sm:text-3xl">
                        Assalamu'alaikum, {userName}! 👋
                    </h1>

                    <p className="text-sm leading-relaxed text-sky-100">
                        Selamat datang di Sistem Informasi Terpadu TELAGA v2.
                        Pantau operasional pembelajaran, presensi, tabungan, dan
                        perkembangan ananda secara transparan.
                    </p>

                    <div className="flex flex-wrap gap-2.5 pt-2">
                        <Link href={lihatNotif()}>
                            <Button
                                variant="pill"
                                size="sm"
                                className="bg-white font-bold text-sky-700 hover:bg-sky-50"
                            >
                                <Bell className="mr-1.5 h-4 w-4" />
                                Lihat Pengumuman Sekolah
                            </Button>
                        </Link>
                    </div>
                </div>
            </div>

            {/* 2. Key Metrics Row */}
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                {/* Metric 1 */}
                <div className="shadow-soft-xs space-y-3 rounded-3xl border border-sky-100 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <div className="flex items-center justify-between">
                        <span className="text-xs font-bold text-neutral-500 dark:text-neutral-400">
                            Total Murid Aktif
                        </span>
                        <div className="rounded-2xl bg-sky-100 p-2 text-sky-600 dark:bg-sky-950/60 dark:text-sky-400">
                            <Smile className="h-5 w-5" />
                        </div>
                    </div>
                    <div className="space-y-0.5">
                        <div className="font-mono text-2xl font-extrabold text-neutral-900 dark:text-white">
                            142
                        </div>
                        <p className="flex items-center gap-1 text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                            <CheckCircle2 className="h-3.5 w-3.5" /> Kelompok A
                            & B Lengkap
                        </p>
                    </div>
                </div>

                {/* Metric 2 */}
                <div className="shadow-soft-xs space-y-3 rounded-3xl border border-sky-100 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <div className="flex items-center justify-between">
                        <span className="text-xs font-bold text-neutral-500 dark:text-neutral-400">
                            Presensi Hari Ini
                        </span>
                        <div className="rounded-2xl bg-emerald-100 p-2 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400">
                            <CheckCircle2 className="h-5 w-5" />
                        </div>
                    </div>
                    <div className="space-y-0.5">
                        <div className="font-mono text-2xl font-extrabold text-neutral-900 dark:text-white">
                            96.5%
                        </div>
                        <p className="text-xs font-medium text-neutral-500">
                            137 Murid Hadir Tepat Waktu
                        </p>
                    </div>
                </div>

                {/* Metric 3 */}
                <div className="shadow-soft-xs space-y-3 rounded-3xl border border-sky-100 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <div className="flex items-center justify-between">
                        <span className="text-xs font-bold text-neutral-500 dark:text-neutral-400">
                            Tabungan Siswa
                        </span>
                        <div className="rounded-2xl bg-amber-100 p-2 text-amber-600 dark:bg-amber-950/60 dark:text-amber-400">
                            <PiggyBank className="h-5 w-5" />
                        </div>
                    </div>
                    <div className="space-y-0.5">
                        <div className="font-mono text-2xl font-extrabold text-neutral-900 dark:text-white">
                            Rp 42,8 Jt
                        </div>
                        <p className="text-xs font-semibold text-amber-600 dark:text-amber-400">
                            Tercatat di Sistem
                        </p>
                    </div>
                </div>

                {/* Metric 4 */}
                <div className="shadow-soft-xs space-y-3 rounded-3xl border border-sky-100 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <div className="flex items-center justify-between">
                        <span className="text-xs font-bold text-neutral-500 dark:text-neutral-400">
                            Pendaftar PPDB
                        </span>
                        <div className="rounded-2xl bg-rose-100 p-2 text-rose-600 dark:bg-rose-950/60 dark:text-rose-400">
                            <Users className="h-5 w-5" />
                        </div>
                    </div>
                    <div className="space-y-0.5">
                        <div className="font-mono text-2xl font-extrabold text-neutral-900 dark:text-white">
                            28 Anak
                        </div>
                        <p className="text-xs font-medium text-neutral-500">
                            Gelombang 1 Berjalan
                        </p>
                    </div>
                </div>
            </div>

            {/* 3. Operational Sections Grid */}
            <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                {/* Agenda Pembelajaran Minggu Ini */}
                <div className="shadow-soft-xs space-y-4 rounded-3xl border border-sky-100 bg-white p-6 lg:col-span-8 dark:border-slate-800 dark:bg-slate-900">
                    <div className="flex items-center justify-between border-b border-neutral-100 pb-2 dark:border-slate-800">
                        <div className="flex items-center gap-2">
                            <Calendar className="h-5 w-5 text-sky-500" />
                            <h2 className="text-base font-extrabold text-neutral-900 dark:text-white">
                                Agenda Pembelajaran & Sentra Pekan Ini
                            </h2>
                        </div>
                        <Badge
                            variant="pastel-info"
                            className="text-xs font-bold"
                        >
                            Tema Alam Semesta
                        </Badge>
                    </div>

                    <div className="space-y-3">
                        <div className="flex items-start gap-3 rounded-2xl border border-sky-100 bg-sky-50/50 p-3.5 dark:border-slate-700 dark:bg-slate-800/60">
                            <div className="shrink-0 rounded-xl bg-white p-2 font-mono text-xs font-bold text-sky-600 shadow-2xs dark:bg-slate-800">
                                SEN
                            </div>
                            <div className="space-y-0.5">
                                <h3 className="text-sm font-bold text-neutral-900 dark:text-white">
                                    Sentra Bahan Alam: Percobaan Siklus Air &
                                    Hujan
                                </h3>
                                <p className="text-xs text-neutral-500">
                                    Mengenal tanda-tanda kebesaran Allah melalui
                                    air dan awan bersama guru kelompok.
                                </p>
                            </div>
                        </div>

                        <div className="flex items-start gap-3 rounded-2xl border border-amber-100 bg-amber-50/50 p-3.5 dark:border-slate-700 dark:bg-slate-800/60">
                            <div className="shrink-0 rounded-xl bg-white p-2 font-mono text-xs font-bold text-amber-600 shadow-2xs dark:bg-slate-800">
                                RAB
                            </div>
                            <div className="space-y-0.5">
                                <h3 className="text-sm font-bold text-neutral-900 dark:text-white">
                                    Tahfidz Akbar: Muroja'ah Surat Al-Ikhlas
                                    hingga An-Nas
                                </h3>
                                <p className="text-xs text-neutral-500">
                                    Pemberian bintang apresiasi bagi ananda yang
                                    mutqin hafalan juz 30.
                                </p>
                            </div>
                        </div>

                        <div className="flex items-start gap-3 rounded-2xl border border-emerald-100 bg-emerald-50/50 p-3.5 dark:border-slate-700 dark:bg-slate-800/60">
                            <div className="shrink-0 rounded-xl bg-white p-2 font-mono text-xs font-bold text-emerald-600 shadow-2xs dark:bg-slate-800">
                                JUM
                            </div>
                            <div className="space-y-0.5">
                                <h3 className="text-sm font-bold text-neutral-900 dark:text-white">
                                    Jum'at Berkah & Infaq Ceria
                                </h3>
                                <p className="text-xs text-neutral-500">
                                    Pembiasaan sedekah koin subuh dan latihan
                                    praktik adab berwudhu mandiri.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                {/* Pintasan Aksi Cepat */}
                <div className="shadow-soft-xs space-y-4 rounded-3xl border border-sky-100 bg-white p-6 lg:col-span-4 dark:border-slate-800 dark:bg-slate-900">
                    <h2 className="flex items-center gap-2 text-base font-extrabold text-neutral-900 dark:text-white">
                        <Sparkles className="h-5 w-5 text-amber-500" />
                        Pintasan Cepat
                    </h2>

                    <div className="space-y-2.5">
                        <Link href={lihatNotif()} className="block">
                            <div className="flex items-center justify-between rounded-2xl border border-neutral-100 bg-neutral-50 p-3 transition-colors hover:bg-sky-50 dark:border-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700/60">
                                <div className="flex items-center gap-2.5">
                                    <Bell className="h-4 w-4 text-sky-500" />
                                    <span className="text-xs font-bold text-neutral-800 dark:text-neutral-200">
                                        Pusat Notifikasi
                                    </span>
                                </div>
                                <ArrowRight className="h-4 w-4 text-neutral-400" />
                            </div>
                        </Link>

                        {auth?.izin?.includes('identitas.pengguna.lihat') && (
                            <Link href={lihatPengguna()} className="block">
                                <div className="flex items-center justify-between rounded-2xl border border-neutral-100 bg-neutral-50 p-3 transition-colors hover:bg-sky-50 dark:border-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700/60">
                                    <div className="flex items-center gap-2.5">
                                        <Users className="h-4 w-4 text-emerald-500" />
                                        <span className="text-xs font-bold text-neutral-800 dark:text-neutral-200">
                                            Kelola Akun Staf
                                        </span>
                                    </div>
                                    <ArrowRight className="h-4 w-4 text-neutral-400" />
                                </div>
                            </Link>
                        )}

                        <div className="space-y-2 rounded-2xl border border-sky-100 bg-sky-50/60 p-4 dark:border-sky-900/40 dark:bg-sky-950/40">
                            <div className="flex items-center gap-2">
                                <ShieldCheck className="h-4 w-4 text-sky-600" />
                                <span className="text-xs font-bold text-sky-900 dark:text-sky-200">
                                    Keamanan Data PAUD
                                </span>
                            </div>
                            <p className="text-[11px] leading-relaxed text-sky-700 dark:text-sky-300">
                                Seluruh berkas pendaftaran dan foto murid
                                tersimpan di direktori privat terenkripsi tanpa
                                tautan publik langsung.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Beranda Operasional',
            href: dashboard(),
        },
    ],
};
