import { useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import PublicLayout from '@/layouts/public-layout';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import {
    Sparkles,
    Heart,
    BookOpen,
    Smile,
    CheckCircle2,
    ArrowRight,
    GraduationCap,
    PhoneCall,
    Layers,
    ShieldCheck,
    Activity,
    Award,
    Calendar,
} from 'lucide-react';
import { login, daftar } from '@/routes';

interface SentraItem {
    id: string;
    nama: string;
    tagline: string;
    deskripsi: string;
    poin: string[];
    warnaBadge:
        | 'pastel-info'
        | 'pastel-warning'
        | 'pastel-success'
        | 'pastel-peach';
}

const DAFTAR_SENTRA: SentraItem[] = [
    {
        id: 'alam',
        nama: 'Sentra Bahan Alam',
        tagline: 'Sensori & Eksplorasi Sains',
        deskripsi:
            'Menstimulasi panca indra dan motorik halus melalui eksplorasi air, pasir, biji-bijian, daun, dan tekstur alami dengan eksperimen sederhana.',
        poin: [
            'Eksperimen massa & air',
            'Kreasi tekstur alami',
            'Eksplorasi tanaman mini',
        ],
        warnaBadge: 'pastel-info',
    },
    {
        id: 'balok',
        nama: 'Sentra Balok Pembangunan',
        tagline: 'Spasial & Logika Matematika',
        deskripsi:
            'Melatih imajinasi arsitektural, kecerdasan spasial, keseimbangan, serta pemecahan masalah dengan ratusan balok kayu berpresisi tinggi.',
        poin: [
            'Konsep bentuk geometri',
            'Keseimbangan struktur',
            'Kerjasama kelompok',
        ],
        warnaBadge: 'pastel-warning',
    },
    {
        id: 'peran',
        nama: 'Sentra Main Peran',
        tagline: 'Sosial, Emosional & Bahasa',
        deskripsi:
            'Mengasah kosakata, empati, dan adab bermasyarakat melalui simulasi peran profesi, keluarga harmonis, pasar mini, dan rumah sakit ceria.',
        poin: [
            'Pengayaan kosakata santun',
            'Empati & saling tolong',
            'Ekspresi rasa percaya diri',
        ],
        warnaBadge: 'pastel-peach',
    },
    {
        id: 'seni',
        nama: 'Sentra Seni & Kreativitas',
        tagline: 'Imajinasi, Estetika & Motorik',
        deskripsi:
            'Mengembangkan kebebasan berekspresi lewat melukis finger painting, kolase batik, melipat origami, dan alunan irama nasyid anak ceria.',
        poin: [
            'Kebebasan warna & garis',
            'Motorik halus jemari',
            'Apresiasi karya teman',
        ],
        warnaBadge: 'pastel-success',
    },
];

export default function Welcome() {
    const [sentraAktif, setSentraAktif] = useState<SentraItem>(
        DAFTAR_SENTRA[0],
    );

    return (
        <PublicLayout>
            <Head title="Selamat Datang - RA Al Kautsar" />

            {/* 1. Hero Section with Aurora Mesh Glow */}
            <section
                id="beranda"
                className="relative overflow-hidden pt-8 pb-16 md:pt-16 md:pb-24"
            >
                {/* Background Pattern and Light Beams */}
                <div className="pointer-events-none absolute top-0 left-1/2 -z-10 h-[520px] w-full max-w-7xl -translate-x-1/2 overflow-hidden">
                    <div className="absolute top-10 left-1/3 h-72 w-72 rounded-full bg-gradient-to-tr from-sky-400/30 to-amber-300/30 blur-[90px] dark:from-sky-600/20 dark:to-amber-500/15" />
                    <div className="absolute top-24 right-1/4 h-80 w-80 rounded-full bg-gradient-to-br from-indigo-400/25 to-teal-300/25 blur-[100px] dark:from-indigo-600/15 dark:to-teal-500/15" />
                </div>

                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="grid grid-cols-1 items-center gap-12 lg:grid-cols-12">
                        {/* Left Hero Content */}
                        <div className="space-y-6 text-center lg:col-span-7 lg:text-left">
                            {/* Futuristic Floating Shimmer Badge */}
                            <div className="inline-flex items-center gap-2.5 rounded-full border border-sky-300/60 bg-white/80 px-4 py-1.5 text-xs font-bold text-sky-800 shadow-sm backdrop-blur-md transition-all hover:scale-[1.02] sm:text-sm dark:border-sky-500/30 dark:bg-slate-900/80 dark:text-sky-300">
                                <span className="relative flex h-2.5 w-2.5">
                                    <span className="absolute inline-flex h-full w-full animate-ping rounded-full bg-amber-400 opacity-75" />
                                    <span className="relative inline-flex h-2.5 w-2.5 rounded-full bg-amber-500" />
                                </span>
                                <span className="tracking-wide">
                                    PPDB Tahun Ajaran 2026/2027 Resmi Dibuka
                                </span>
                                <Sparkles className="h-4 w-4 text-amber-500" />
                            </div>

                            {/* Headline */}
                            <h1 className="text-4xl leading-[1.12] font-black tracking-tight text-neutral-900 sm:text-5xl lg:text-6xl dark:text-white">
                                Tumbuh Ceria, <br />
                                Belajar Bahagia <br />
                                <span className="bg-gradient-to-r from-sky-600 via-sky-500 to-amber-500 bg-clip-text text-transparent">
                                    di Era Emas RA Al Kautsar
                                </span>
                            </h1>

                            {/* Subtitle */}
                            <p className="mx-auto max-w-2xl text-base leading-relaxed text-neutral-600 sm:text-lg lg:mx-0 dark:text-neutral-300">
                                Membimbing generasi tunas bangsa dengan pondasi
                                karakter islami, hafalan Al-Qur'an ramah anak,
                                serta eksplorasi bermain berbasis sentra modern
                                yang aman, hangat, dan penuh kasih sayang.
                            </p>

                            {/* Tactile Action Buttons */}
                            <div className="flex flex-col items-center justify-center gap-3.5 pt-2 sm:flex-row lg:justify-start">
                                <Link
                                    href={daftar()}
                                    className="w-full sm:w-auto"
                                >
                                    <Button
                                        variant="tactile"
                                        size="lg"
                                        className="glow-ambient-sky w-full rounded-2xl px-8 py-6 text-base font-extrabold sm:w-auto"
                                    >
                                        <Sparkles className="mr-2 h-5 w-5 text-amber-300" />
                                        Daftar PPDB Online
                                        <ArrowRight className="ml-2 h-5 w-5" />
                                    </Button>
                                </Link>
                                <a
                                    href="https://wa.me/6281234567890?text=Assalamu%27alaikum,%20saya%20ingin%20tanya%20informasi%20PPDB%20RA%20Al%20Kautsar"
                                    target="_blank"
                                    rel="noreferrer"
                                    className="w-full sm:w-auto"
                                >
                                    <Button
                                        variant="outline"
                                        size="lg"
                                        className="w-full rounded-2xl border-neutral-300 bg-white/70 px-6 py-6 text-base font-bold backdrop-blur-md hover:bg-neutral-100 sm:w-auto dark:border-slate-700 dark:bg-slate-800/80 dark:hover:bg-slate-800"
                                    >
                                        <PhoneCall className="mr-2 h-4 w-4 text-emerald-600 dark:text-emerald-400" />
                                        Konsultasi WhatsApp
                                    </Button>
                                </a>
                            </div>

                            {/* Trust Pill Indicators */}
                            <div className="flex flex-wrap items-center justify-center gap-6 pt-4 text-xs font-bold text-neutral-600 lg:justify-start dark:text-neutral-400">
                                <div className="flex items-center gap-1.5">
                                    <CheckCircle2 className="h-4 w-4 text-emerald-500" />
                                    <span>Terakreditasi A BAN-PAUD</span>
                                </div>
                                <div className="flex items-center gap-1.5">
                                    <CheckCircle2 className="h-4 w-4 text-emerald-500" />
                                    <span>Kurikulum Merdeka Belajar</span>
                                </div>
                                <div className="flex items-center gap-1.5">
                                    <CheckCircle2 className="h-4 w-4 text-emerald-500" />
                                    <span>Sistem Informasi Terpadu TELAGA</span>
                                </div>
                            </div>
                        </div>

                        {/* Right Hero Showcase Visual Card */}
                        <div className="relative lg:col-span-5">
                            {/* Ambient Glow Aura */}
                            <div className="pointer-events-none absolute -inset-4 rounded-4xl bg-gradient-to-r from-sky-400/20 via-indigo-400/20 to-amber-400/20 blur-2xl dark:from-sky-600/20 dark:to-amber-500/10" />

                            <div className="glass-panel-elevated relative overflow-hidden rounded-4xl p-6 sm:p-8">
                                {/* Card Header with Badge */}
                                <div className="flex items-center justify-between border-b border-sky-100/80 pb-5 dark:border-slate-800">
                                    <div className="flex items-center gap-3.5">
                                        <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-sky-500 to-indigo-600 text-white shadow-md">
                                            <GraduationCap className="h-6 w-6" />
                                        </div>
                                        <div>
                                            <h3 className="text-base font-extrabold text-neutral-900 dark:text-white">
                                                RA Al Kautsar
                                            </h3>
                                            <p className="text-xs font-semibold text-neutral-500 dark:text-neutral-400">
                                                PAUD Unggulan (Usia 4–6 Tahun)
                                            </p>
                                        </div>
                                    </div>
                                    <Badge
                                        variant="pastel-success"
                                        className="rounded-full border border-emerald-300/60 px-3 py-1 text-xs font-bold"
                                    >
                                        <Activity className="mr-1 h-3 w-3 animate-pulse text-emerald-600 dark:text-emerald-400" />
                                        T.A. 2026/2027
                                    </Badge>
                                </div>

                                {/* Stat pills stack */}
                                <div className="space-y-3.5 py-6">
                                    {/* Stat 1 */}
                                    <div className="group flex items-center justify-between rounded-2xl border border-sky-100/60 bg-sky-50/60 p-3.5 transition-all hover:bg-sky-50 dark:border-slate-800 dark:bg-slate-800/50">
                                        <div className="flex items-center gap-3">
                                            <div className="rounded-xl bg-white p-2 text-sky-600 shadow-2xs transition-transform group-hover:scale-110 dark:bg-slate-700 dark:text-sky-300">
                                                <Smile className="h-5 w-5" />
                                            </div>
                                            <div>
                                                <div className="text-xs font-semibold text-neutral-500 dark:text-neutral-400">
                                                    Total Murid Didik
                                                </div>
                                                <div className="text-base font-extrabold text-neutral-900 dark:text-white">
                                                    140+ Murid Ceria
                                                </div>
                                            </div>
                                        </div>
                                        <Badge
                                            variant="pastel-info"
                                            className="font-bold"
                                        >
                                            Kelas A & B
                                        </Badge>
                                    </div>

                                    {/* Stat 2 */}
                                    <div className="group flex items-center justify-between rounded-2xl border border-amber-100/60 bg-amber-50/60 p-3.5 transition-all hover:bg-amber-50 dark:border-slate-800 dark:bg-slate-800/50">
                                        <div className="flex items-center gap-3">
                                            <div className="rounded-xl bg-white p-2 text-amber-600 shadow-2xs transition-transform group-hover:scale-110 dark:bg-slate-700 dark:text-amber-300">
                                                <BookOpen className="h-5 w-5" />
                                            </div>
                                            <div>
                                                <div className="text-xs font-semibold text-neutral-500 dark:text-neutral-400">
                                                    Kurikulum Qur'ani
                                                </div>
                                                <div className="text-base font-extrabold text-neutral-900 dark:text-white">
                                                    Juz 30 & Doa Harian
                                                </div>
                                            </div>
                                        </div>
                                        <Badge
                                            variant="pastel-warning"
                                            className="font-bold"
                                        >
                                            Metode Talaqqi
                                        </Badge>
                                    </div>

                                    {/* Stat 3 */}
                                    <div className="group flex items-center justify-between rounded-2xl border border-rose-100/60 bg-rose-50/60 p-3.5 transition-all hover:bg-rose-50 dark:border-slate-800 dark:bg-slate-800/50">
                                        <div className="flex items-center gap-3">
                                            <div className="rounded-xl bg-white p-2 text-rose-600 shadow-2xs transition-transform group-hover:scale-110 dark:bg-slate-700 dark:text-rose-300">
                                                <Heart className="h-5 w-5" />
                                            </div>
                                            <div>
                                                <div className="text-xs font-semibold text-neutral-500 dark:text-neutral-400">
                                                    Pendidik Bersertifikasi
                                                </div>
                                                <div className="text-base font-extrabold text-neutral-900 dark:text-white">
                                                    12 Ustadzah Berkasih
                                                </div>
                                            </div>
                                        </div>
                                        <Badge
                                            variant="pastel-peach"
                                            className="font-bold"
                                        >
                                            Rasio 1:12
                                        </Badge>
                                    </div>
                                </div>

                                {/* Bottom action teaser */}
                                <div className="border-t border-sky-100/80 pt-4 text-center dark:border-slate-800">
                                    <Link
                                        href={daftar()}
                                        className="group inline-flex items-center gap-1.5 text-xs font-bold text-sky-600 transition-colors hover:text-sky-700 dark:text-sky-400 dark:hover:text-sky-300"
                                    >
                                        <span>
                                            Pelajari Alur Pendaftaran &
                                            Persyaratan
                                        </span>
                                        <ArrowRight className="h-3.5 w-3.5 transition-transform group-hover:translate-x-1" />
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {/* 2. Bento Grid: Program & Sentra Unggulan (Beautiful UI & Transitions.dev style) */}
            <section
                id="program"
                className="relative border-y border-sky-200/60 bg-white/60 py-20 backdrop-blur-xl dark:border-slate-800/80 dark:bg-slate-900/40"
            >
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    {/* Section Header */}
                    <div className="mx-auto mb-16 max-w-2xl space-y-3 text-center">
                        <div className="inline-flex items-center gap-1.5 rounded-full border border-sky-200 bg-sky-50 px-3.5 py-1 text-xs font-bold text-sky-700 dark:border-sky-800 dark:bg-sky-950/60 dark:text-sky-300">
                            <Layers className="h-3.5 w-3.5 text-sky-600 dark:text-sky-400" />
                            <span>Arsitektur Kurikulum Sentra</span>
                        </div>
                        <h2 className="text-3xl font-black tracking-tight text-neutral-900 sm:text-4xl dark:text-white">
                            Belajar Menyenangkan Melalui 4 Pilar Sentra
                        </h2>
                        <p className="text-sm font-medium text-neutral-600 sm:text-base dark:text-neutral-400">
                            Setiap anak memiliki potensi unik. Pendekatan sentra
                            memberi ruang bereksplorasi secara aktif, membina
                            rasa ingin tahu, kemandirian, dan adab mulia.
                        </p>
                    </div>

                    {/* Bento Grid Layout */}
                    <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                        {/* Bento Card 1: Interactive Sentra Showcase (Span 8) */}
                        <div className="group relative overflow-hidden rounded-3xl border border-sky-200/70 bg-white/80 p-6 shadow-sm backdrop-blur-xl transition-all duration-300 hover:shadow-xl lg:col-span-8 dark:border-slate-800 dark:bg-slate-900/80">
                            <div className="flex flex-col justify-between gap-6 sm:flex-row sm:items-center">
                                <div>
                                    <Badge
                                        variant={sentraAktif.warnaBadge}
                                        className="font-bold"
                                    >
                                        {sentraAktif.tagline}
                                    </Badge>
                                    <h3 className="mt-2 text-2xl font-black text-neutral-900 dark:text-white">
                                        {sentraAktif.nama}
                                    </h3>
                                </div>
                                {/* Interactive Sentra Switcher Pills */}
                                <div className="flex flex-wrap gap-1.5 rounded-2xl border border-neutral-200/80 bg-neutral-100/70 p-1 dark:border-slate-800 dark:bg-slate-800/80">
                                    {DAFTAR_SENTRA.map((s) => (
                                        <button
                                            key={s.id}
                                            onClick={() => setSentraAktif(s)}
                                            className={`rounded-xl px-3 py-1.5 text-xs font-bold transition-all ${
                                                sentraAktif.id === s.id
                                                    ? 'bg-sky-600 text-white shadow-xs dark:bg-sky-500'
                                                    : 'text-neutral-600 hover:text-neutral-900 dark:text-neutral-400 dark:hover:text-white'
                                            }`}
                                        >
                                            {s.nama.replace('Sentra ', '')}
                                        </button>
                                    ))}
                                </div>
                            </div>

                            <p className="mt-4 text-sm leading-relaxed text-neutral-600 dark:text-neutral-300">
                                {sentraAktif.deskripsi}
                            </p>

                            {/* Feature Checklist */}
                            <div className="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-3">
                                {sentraAktif.poin.map((p, idx) => (
                                    <div
                                        key={idx}
                                        className="flex items-center gap-2.5 rounded-2xl border border-neutral-100 bg-neutral-50/80 p-3 text-xs font-bold text-neutral-800 transition-colors dark:border-slate-800 dark:bg-slate-800/60 dark:text-neutral-200"
                                    >
                                        <CheckCircle2 className="h-4 w-4 shrink-0 text-sky-500" />
                                        <span>{p}</span>
                                    </div>
                                ))}
                            </div>

                            <div className="mt-6 flex items-center justify-between border-t border-neutral-100 pt-4 text-xs font-semibold text-neutral-500 dark:border-slate-800 dark:text-neutral-400">
                                <span>Rotasi Sentra Setiap Pekan</span>
                                <span className="font-bold text-sky-600 dark:text-sky-400">
                                    Pendampingan 2 Guru per Sentra
                                </span>
                            </div>
                        </div>

                        {/* Bento Card 2: Tahfidz & Karakter Qur'ani (Span 4) */}
                        <div className="group relative overflow-hidden rounded-3xl border border-amber-200/70 bg-gradient-to-br from-amber-500/10 via-white/80 to-amber-50/40 p-6 shadow-sm backdrop-blur-xl transition-all duration-300 hover:shadow-xl lg:col-span-4 dark:border-amber-900/40 dark:from-amber-950/30 dark:via-slate-900/80 dark:to-slate-900/80">
                            <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-amber-400 to-amber-600 text-white shadow-sm">
                                <BookOpen className="h-6 w-6" />
                            </div>
                            <h3 className="mt-4 text-xl font-black text-neutral-900 dark:text-white">
                                Tahfidz Cilik Juz 30
                            </h3>
                            <p className="mt-2 text-xs leading-relaxed text-neutral-600 dark:text-neutral-400">
                                Menghafal surat-surat pendek pilihan, doa
                                harian, hadits adab, dan praktik sholat dhuha
                                berjamaah melalui lantunan talaqqi riang dan
                                visual menarik.
                            </p>
                            <div className="mt-4 space-y-2">
                                <div className="flex items-center justify-between rounded-xl bg-white/80 p-2.5 text-xs font-bold text-neutral-700 shadow-2xs dark:bg-slate-800 dark:text-neutral-200">
                                    <span>Target Surat Pendek</span>
                                    <Badge variant="pastel-warning">
                                        An-Naas s/d Al-Fiil
                                    </Badge>
                                </div>
                                <div className="flex items-center justify-between rounded-xl bg-white/80 p-2.5 text-xs font-bold text-neutral-700 shadow-2xs dark:bg-slate-800 dark:text-neutral-200">
                                    <span>Doa Sehari-hari</span>
                                    <Badge variant="pastel-warning">
                                        15+ Doa Rutin
                                    </Badge>
                                </div>
                            </div>
                        </div>

                        {/* Bento Card 3: Digital Monitoring TELAGA (Span 6) */}
                        <div className="group relative overflow-hidden rounded-3xl border border-sky-200/70 bg-gradient-to-br from-sky-500/10 via-white/80 to-sky-50/40 p-6 shadow-sm backdrop-blur-xl transition-all duration-300 hover:shadow-xl lg:col-span-6 dark:border-sky-900/40 dark:from-sky-950/30 dark:via-slate-900/80 dark:to-slate-900/80">
                            <div className="flex items-center justify-between">
                                <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-sky-400 to-sky-600 text-white shadow-sm">
                                    <Activity className="h-6 w-6" />
                                </div>
                                <Badge
                                    variant="pastel-info"
                                    className="font-bold"
                                >
                                    TELAGA v2 Connected
                                </Badge>
                            </div>
                            <h3 className="mt-4 text-xl font-black text-neutral-900 dark:text-white">
                                Pantauan Tumbuh Kembang Digital
                            </h3>
                            <p className="mt-2 text-xs leading-relaxed text-neutral-600 dark:text-neutral-400">
                                Orang tua dapat memantau presensi harian,
                                laporan capaian pembelajaran anak, catatan makan
                                & tidur, serta mutasi tabungan secara transparan
                                dari gawai.
                            </p>
                            <div className="mt-4 flex flex-wrap gap-2">
                                <span className="rounded-xl border border-sky-200 bg-sky-50/80 px-3 py-1 text-xs font-bold text-sky-700 dark:border-sky-800 dark:bg-sky-950/60 dark:text-sky-300">
                                    Buku Penghubung Digital
                                </span>
                                <span className="rounded-xl border border-sky-200 bg-sky-50/80 px-3 py-1 text-xs font-bold text-sky-700 dark:border-sky-800 dark:bg-sky-950/60 dark:text-sky-300">
                                    Notifikasi WhatsApp & Web
                                </span>
                                <span className="rounded-xl border border-sky-200 bg-sky-50/80 px-3 py-1 text-xs font-bold text-sky-700 dark:border-sky-800 dark:bg-sky-950/60 dark:text-sky-300">
                                    Rapor Narasi Kurikulum
                                </span>
                            </div>
                        </div>

                        {/* Bento Card 4: Karakter & Toilet Training Mandiri (Span 6) */}
                        <div className="group relative overflow-hidden rounded-3xl border border-emerald-200/70 bg-gradient-to-br from-emerald-500/10 via-white/80 to-emerald-50/40 p-6 shadow-sm backdrop-blur-xl transition-all duration-300 hover:shadow-xl lg:col-span-6 dark:border-emerald-900/40 dark:from-emerald-950/30 dark:via-slate-900/80 dark:to-slate-900/80">
                            <div className="flex items-center justify-between">
                                <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-400 to-emerald-600 text-white shadow-sm">
                                    <ShieldCheck className="h-6 w-6" />
                                </div>
                                <Badge
                                    variant="pastel-success"
                                    className="font-bold"
                                >
                                    Habit Formation
                                </Badge>
                            </div>
                            <h3 className="mt-4 text-xl font-black text-neutral-900 dark:text-white">
                                Kemandirian & Adab Islami
                            </h3>
                            <p className="mt-2 text-xs leading-relaxed text-neutral-600 dark:text-neutral-400">
                                Membiasakan budaya tertib, toilet training
                                mandiri, adab makan dengan tangan kanan dan doa,
                                merapikan mainan, serta interaksi santun tanpa
                                kekerasan.
                            </p>
                            <div className="mt-4 flex flex-wrap gap-2">
                                <span className="rounded-xl border border-emerald-200 bg-emerald-50/80 px-3 py-1 text-xs font-bold text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                                    Toilet Training Mandiri
                                </span>
                                <span className="rounded-xl border border-emerald-200 bg-emerald-50/80 px-3 py-1 text-xs font-bold text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                                    Adab Berbagi & Minta Maaf
                                </span>
                                <span className="rounded-xl border border-emerald-200 bg-emerald-50/80 px-3 py-1 text-xs font-bold text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                                    Disiplin Merapikan Benda
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {/* 3. Fasilitas & Layanan Lingkungan Nyaman */}
            <section id="fasilitas" className="py-20 md:py-24">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="grid grid-cols-1 items-center gap-12 lg:grid-cols-12">
                        {/* Fasilitas Kiri */}
                        <div className="space-y-6 lg:col-span-6">
                            <Badge
                                variant="pastel-success"
                                className="rounded-full border border-emerald-300 px-3 py-1 font-bold"
                            >
                                Sarana & Prasarana Standar Ramah Anak
                            </Badge>
                            <h2 className="text-3xl font-black tracking-tight text-neutral-900 sm:text-4xl dark:text-white">
                                Lingkungan Aman, Higienis & Menstimulasi Tumbuh
                                Kembang
                            </h2>
                            <p className="leading-relaxed text-neutral-600 dark:text-neutral-300">
                                Keamanan fisik dan kenyamanan psikologis anak
                                adalah prioritas utama kami. Gedung sekolah
                                ramah anak dengan sirkulasi udara bersih,
                                pencahayaan alami optimal, serta pemantauan
                                menyeluruh.
                            </p>

                            <div className="grid grid-cols-1 gap-4 pt-2 sm:grid-cols-2">
                                <div className="group rounded-2xl border border-sky-100 bg-white/80 p-4 backdrop-blur-md transition-all hover:border-sky-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-800/80">
                                    <div className="flex items-center gap-2.5">
                                        <CheckCircle2 className="h-5 w-5 text-sky-500" />
                                        <span className="text-sm font-extrabold text-neutral-900 dark:text-white">
                                            Ruang Kelas Sejuk Ber-AC
                                        </span>
                                    </div>
                                    <p className="mt-1 text-xs text-neutral-500 dark:text-neutral-400">
                                        Pencahayaan terang & sanitasi rutin
                                        harian.
                                    </p>
                                </div>

                                <div className="group rounded-2xl border border-sky-100 bg-white/80 p-4 backdrop-blur-md transition-all hover:border-sky-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-800/80">
                                    <div className="flex items-center gap-2.5">
                                        <CheckCircle2 className="h-5 w-5 text-sky-500" />
                                        <span className="text-sm font-extrabold text-neutral-900 dark:text-white">
                                            Playground Edukatif
                                        </span>
                                    </div>
                                    <p className="mt-1 text-xs text-neutral-500 dark:text-neutral-400">
                                        Lantai lembut peredam benturan ramah
                                        balita.
                                    </p>
                                </div>

                                <div className="group rounded-2xl border border-sky-100 bg-white/80 p-4 backdrop-blur-md transition-all hover:border-sky-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-800/80">
                                    <div className="flex items-center gap-2.5">
                                        <CheckCircle2 className="h-5 w-5 text-sky-500" />
                                        <span className="text-sm font-extrabold text-neutral-900 dark:text-white">
                                            Toilet Standar PAUD
                                        </span>
                                    </div>
                                    <p className="mt-1 text-xs text-neutral-500 dark:text-neutral-400">
                                        Sanitair ramah postur anak & lantai
                                        anti-slip.
                                    </p>
                                </div>

                                <div className="group rounded-2xl border border-sky-100 bg-white/80 p-4 backdrop-blur-md transition-all hover:border-sky-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-800/80">
                                    <div className="flex items-center gap-2.5">
                                        <CheckCircle2 className="h-5 w-5 text-sky-500" />
                                        <span className="text-sm font-extrabold text-neutral-900 dark:text-white">
                                            UKS & Tumbuh Kembang
                                        </span>
                                    </div>
                                    <p className="mt-1 text-xs text-neutral-500 dark:text-neutral-400">
                                        Pemeriksaan berat/tinggi badan &
                                        konsultasi.
                                    </p>
                                </div>
                            </div>
                        </div>

                        {/* Interactive Feature highlight: TELAGA Portal Mockup */}
                        <div className="relative lg:col-span-6">
                            <div className="glow-ambient-sky relative overflow-hidden rounded-4xl bg-gradient-to-br from-sky-600 via-sky-700 to-indigo-800 p-8 text-white shadow-2xl">
                                <div className="pointer-events-none absolute -top-16 -right-16 h-64 w-64 rounded-full bg-white/10 blur-3xl" />
                                <div className="pointer-events-none absolute -bottom-16 -left-16 h-64 w-64 rounded-full bg-amber-400/20 blur-3xl" />

                                <div className="relative z-10 space-y-5">
                                    <div className="flex items-center justify-between">
                                        <Badge
                                            variant="outline"
                                            className="border-white/30 bg-white/10 font-bold text-white backdrop-blur-md"
                                        >
                                            Portal Wali Murid Terpadu
                                        </Badge>
                                        <span className="flex items-center gap-1.5 text-xs font-semibold text-sky-200">
                                            <span className="h-2 w-2 animate-ping rounded-full bg-emerald-400" />
                                            Live Sinkronisasi
                                        </span>
                                    </div>

                                    <h3 className="text-2xl font-black sm:text-3xl">
                                        Pantau Perkembangan Buah Hati Kapan Saja
                                    </h3>

                                    <p className="text-sm leading-relaxed text-sky-100/90">
                                        Setiap wali murid memiliki akses portal
                                        terenkripsi untuk melihat presensi,
                                        agenda kelas harian, pembayaran SPP,
                                        serta catatan perkembangan anak secara
                                        langsung tanpa repot.
                                    </p>

                                    {/* Glass mini mock card */}
                                    <div className="space-y-3 rounded-2xl border border-white/20 bg-white/15 p-4.5 text-xs backdrop-blur-md">
                                        <div className="flex items-center justify-between">
                                            <span className="font-semibold text-sky-100">
                                                Status Kedatangan Hari Ini
                                            </span>
                                            <Badge
                                                variant="pastel-success"
                                                className="text-[11px] font-bold"
                                            >
                                                Hadir &bull; 07.25 WIB
                                            </Badge>
                                        </div>
                                        <div className="flex items-center justify-between border-t border-white/10 pt-2.5">
                                            <span className="font-semibold text-sky-100">
                                                Saldo Tabungan Sekolah Siswa
                                            </span>
                                            <span className="font-mono font-bold text-amber-200">
                                                Rp 450.000,00
                                            </span>
                                        </div>
                                        <div className="flex items-center justify-between border-t border-white/10 pt-2.5">
                                            <span className="font-semibold text-sky-100">
                                                Rapor Capaian Pembelajaran
                                                (LCPA)
                                            </span>
                                            <span className="font-bold text-emerald-300">
                                                Siap Unduh PDF
                                            </span>
                                        </div>
                                    </div>

                                    <div className="pt-2">
                                        <Link href={login()}>
                                            <Button
                                                variant="pill"
                                                size="default"
                                                className="bg-white font-extrabold text-sky-700 shadow-md transition-all hover:bg-sky-50"
                                            >
                                                Masuk ke Portal Wali Murid
                                                <ArrowRight className="ml-1.5 h-4 w-4" />
                                            </Button>
                                        </Link>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {/* 4. Alur PPDB Cerdas 4 Langkah */}
            <section
                id="ppdb"
                className="relative border-t border-sky-200/60 bg-white/80 py-20 backdrop-blur-xl dark:border-slate-800/80 dark:bg-slate-900/60"
            >
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    {/* Section Header */}
                    <div className="mx-auto mb-16 max-w-2xl space-y-3 text-center">
                        <div className="inline-flex items-center gap-1.5 rounded-full border border-amber-300 bg-amber-50 px-3.5 py-1 text-xs font-bold text-amber-800 dark:border-amber-700 dark:bg-amber-950/60 dark:text-amber-300">
                            <Calendar className="h-3.5 w-3.5 text-amber-600 dark:text-amber-400" />
                            <span>Gelombang 1 &bull; Kuota Terbatas</span>
                        </div>
                        <h2 className="text-3xl font-black tracking-tight text-neutral-900 sm:text-4xl dark:text-white">
                            Alur Pendaftaran Mudah & Transparan
                        </h2>
                        <p className="text-sm font-medium text-neutral-600 dark:text-neutral-400">
                            Hanya 4 tahapan ringkas untuk mendaftarkan ananda
                            tercinta di lingkungan belajar ceria RA Al Kautsar.
                        </p>
                    </div>

                    {/* 4-Step Cards with Glowing Step Number */}
                    <div className="grid grid-cols-1 gap-6 md:grid-cols-4">
                        {/* Step 1 */}
                        <div className="group relative rounded-3xl border border-sky-100 bg-[#FAF9F6] p-6 text-center transition-all duration-300 hover:-translate-y-1 hover:border-sky-300 hover:shadow-lg dark:border-slate-800 dark:bg-slate-800/80">
                            <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-tr from-sky-500 to-sky-600 text-lg font-black text-white shadow-md transition-transform group-hover:scale-110">
                                1
                            </div>
                            <h4 className="mt-4 text-base font-extrabold text-neutral-900 dark:text-white">
                                Registrasi Akun Wali
                            </h4>
                            <p className="mt-2 text-xs leading-relaxed text-neutral-600 dark:text-neutral-400">
                                Buat akun wali murid dengan email aktif untuk
                                memulai proses formulir online yang fleksibel.
                            </p>
                        </div>

                        {/* Step 2 */}
                        <div className="group relative rounded-3xl border border-sky-100 bg-[#FAF9F6] p-6 text-center transition-all duration-300 hover:-translate-y-1 hover:border-sky-300 hover:shadow-lg dark:border-slate-800 dark:bg-slate-800/80">
                            <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-tr from-sky-500 to-sky-600 text-lg font-black text-white shadow-md transition-transform group-hover:scale-110">
                                2
                            </div>
                            <h4 className="mt-4 text-base font-extrabold text-neutral-900 dark:text-white">
                                Pengisian Biodata & Berkas
                            </h4>
                            <p className="mt-2 text-xs leading-relaxed text-neutral-600 dark:text-neutral-400">
                                Lengkapi identitas calon murid, riwayat
                                kesehatan, dan unggah Akta Kelahiran serta Kartu
                                Keluarga.
                            </p>
                        </div>

                        {/* Step 3 */}
                        <div className="group relative rounded-3xl border border-sky-100 bg-[#FAF9F6] p-6 text-center transition-all duration-300 hover:-translate-y-1 hover:border-sky-300 hover:shadow-lg dark:border-slate-800 dark:bg-slate-800/80">
                            <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-tr from-sky-500 to-sky-600 text-lg font-black text-white shadow-md transition-transform group-hover:scale-110">
                                3
                            </div>
                            <h4 className="mt-4 text-base font-extrabold text-neutral-900 dark:text-white">
                                Observasi Ceria
                            </h4>
                            <p className="mt-2 text-xs leading-relaxed text-neutral-600 dark:text-neutral-400">
                                Sesi temu santai dan bermain ramah anak untuk
                                mengenalkan guru dan suasana kelas tanpa tes
                                calistung.
                            </p>
                        </div>

                        {/* Step 4 */}
                        <div className="group relative rounded-3xl border border-sky-100 bg-[#FAF9F6] p-6 text-center transition-all duration-300 hover:-translate-y-1 hover:border-sky-300 hover:shadow-lg dark:border-slate-800 dark:bg-slate-800/80">
                            <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-tr from-sky-500 to-sky-600 text-lg font-black text-white shadow-md transition-transform group-hover:scale-110">
                                4
                            </div>
                            <h4 className="mt-4 text-base font-extrabold text-neutral-900 dark:text-white">
                                Seragam & Belajar Gembira
                            </h4>
                            <p className="mt-2 text-xs leading-relaxed text-neutral-600 dark:text-neutral-400">
                                Konfirmasi penerimaan resmi, pembagian seragam
                                batik sekolah, dan siap melangkah dengan riang!
                            </p>
                        </div>
                    </div>

                    {/* Aurora CTA Banner with Tactile Button */}
                    <div className="glow-ambient-amber mt-14 flex flex-col items-center justify-between gap-6 rounded-4xl bg-gradient-to-r from-amber-500 via-amber-400 to-yellow-400 p-8 shadow-xl md:flex-row md:p-10">
                        <div className="space-y-2 text-center md:text-left">
                            <div className="inline-flex items-center gap-1.5 rounded-full bg-neutral-900/10 px-3 py-1 text-xs font-black text-neutral-900">
                                <Award className="h-3.5 w-3.5 text-neutral-900" />
                                <span>Pendaftaran Gelombang Pertama</span>
                            </div>
                            <h3 className="text-2xl font-black tracking-tight text-neutral-950 sm:text-3xl">
                                Kuota Setiap Sentra Terbatas!
                            </h3>
                            <p className="max-w-xl text-sm font-semibold text-neutral-900">
                                Amankan kursi terbaik bagi ananda tercinta untuk
                                tahun ajaran 2026/2027 dan nikmati fasilitas
                                pendidikan unggulan.
                            </p>
                        </div>
                        <div className="flex shrink-0 items-center gap-3">
                            <Link href={daftar()}>
                                <Button
                                    variant="tactile"
                                    size="lg"
                                    className="rounded-2xl bg-neutral-950 px-8 py-6 text-base font-black text-white shadow-lg transition-transform hover:scale-105 hover:bg-neutral-900"
                                >
                                    <Sparkles className="mr-2 h-5 w-5 text-amber-300" />
                                    Daftar Sekarang
                                </Button>
                            </Link>
                        </div>
                    </div>
                </div>
            </section>
        </PublicLayout>
    );
}
