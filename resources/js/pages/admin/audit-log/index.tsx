import { useState } from 'react';
import { Head } from '@inertiajs/react';
import { ShieldCheck, Search, Clock, Lock, User, Laptop } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import EmptyState from '@/components/ui/empty-state';
import type { Meta } from '@/types/shared';

type AuditLogItem = {
    id_audit: number;
    peristiwa: string;
    modul: string;
    waktu: string;
    pelaku: string;
    alamat_ip: string;
    ringkasan: string;
};

type Props = {
    data?: AuditLogItem[];
    meta?: Meta;
    filter?: {
        modul?: string;
        q?: string;
    };
};

export default function AuditLogIndex({
    data = [
        {
            id_audit: 101,
            peristiwa: 'perubahan_status_pengguna',
            modul: 'identitas',
            waktu: '2026-10-10 09:30:12',
            pelaku: 'Admin Utama (admin@ra-alkautsar.sch.id)',
            alamat_ip: '192.168.1.10',
            ringkasan:
                'Mengubah status akun pengguna #4 menjadi aktif. Alasan: Verifikasi berkas selesai.',
        },
        {
            id_audit: 100,
            peristiwa: 'pemberian_role',
            modul: 'identitas',
            waktu: '2026-10-10 08:45:00',
            pelaku: 'Admin Utama (admin@ra-alkautsar.sch.id)',
            alamat_ip: '192.168.1.10',
            ringkasan: 'Memberikan role Guru Kelas kepada pengguna #7.',
        },
        {
            id_audit: 99,
            peristiwa: 'verifikasi_otp_berhasil',
            modul: 'auth',
            waktu: '2026-10-10 08:15:22',
            pelaku: 'Wali Murid Baru (wali@gmail.com)',
            alamat_ip: '180.252.12.44',
            ringkasan:
                'Verifikasi kode OTP pendaftaran email berhasil diselesaikan.',
        },
        {
            id_audit: 98,
            peristiwa: 'unggah_dokumen_privat',
            modul: 'dokumen',
            waktu: '2026-10-09 16:20:10',
            pelaku: 'Wali Murid (wali@gmail.com)',
            alamat_ip: '180.252.12.44',
            ringkasan:
                'Mengunggah versi baru dokumen Akta Kelahiran (id: #12, sha256 diverifikasi).',
        },
    ],
    _meta = { halaman: 1, per_halaman: 15, total: 4 },
    filter = {},
}: Props & { _meta?: Meta }) {
    const [searchQ, setSearchQ] = useState(filter?.q ?? '');
    const [modulFilter, setModulFilter] = useState(filter?.modul ?? 'semua');

    const filteredData = data.filter((item) => {
        const matchModul =
            modulFilter === 'semua' || item.modul === modulFilter;
        const matchQ =
            !searchQ ||
            item.ringkasan.toLowerCase().includes(searchQ.toLowerCase()) ||
            item.pelaku.toLowerCase().includes(searchQ.toLowerCase()) ||
            item.peristiwa.toLowerCase().includes(searchQ.toLowerCase());
        return matchModul && matchQ;
    });

    const getModulBadge = (modul: string) => {
        switch (modul) {
            case 'auth':
                return <Badge variant="pastel-warning">Auth / OTP</Badge>;
            case 'identitas':
                return <Badge variant="pastel-info">Identitas & Role</Badge>;
            case 'pengaturan':
                return <Badge variant="pastel-peach">Pengaturan</Badge>;
            case 'dokumen':
                return <Badge variant="pastel-success">Dokumen</Badge>;
            default:
                return <Badge variant="outline">{modul}</Badge>;
        }
    };

    return (
        <div className="mx-auto max-w-7xl space-y-6 px-4 py-6 font-sans sm:px-6">
            <Head title="Audit Log Keamanan" />

            {/* Header */}
            <div className="flex flex-col gap-4 border-b border-sky-100 pb-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800">
                <div className="flex items-center gap-3">
                    <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-600 shadow-xs dark:bg-emerald-950/60 dark:text-emerald-400">
                        <ShieldCheck className="h-6 w-6" />
                    </div>
                    <div>
                        <div className="flex items-center gap-2">
                            <h1 className="text-2xl font-extrabold tracking-tight text-neutral-900 dark:text-white">
                                Jejak Audit Keamanan (Audit Log)
                            </h1>
                            <Badge
                                variant="pastel-success"
                                className="text-[10px] font-bold"
                            >
                                Append-Only
                            </Badge>
                        </div>
                        <p className="text-xs text-neutral-500 dark:text-neutral-400">
                            Pencatatan peristiwa penting sistem tanpa modifikasi
                            atau penghapusan data (BR-AUD-001–003)
                        </p>
                    </div>
                </div>
            </div>

            {/* Compliance Banner */}
            <div className="flex items-start gap-3 rounded-3xl border border-emerald-200/80 bg-emerald-50/70 p-4 text-xs text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/30 dark:text-emerald-300">
                <Lock className="mt-0.5 h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                <div className="space-y-0.5">
                    <span className="font-bold">
                        Integritas Audit Terjamin:
                    </span>
                    <p className="text-[11px] leading-relaxed text-emerald-700 dark:text-emerald-300">
                        Tabel log audit tidak memiliki rute ubah (update) maupun
                        hapus (delete). Semua aktivitas autentikasi, perubahan
                        role, verifikasi OTP, dan mutasi pengaturan tercatat
                        permanen.
                    </p>
                </div>
            </div>

            {/* Filter & Search Bar */}
            <div className="shadow-soft-xs flex flex-col items-center gap-3 rounded-3xl border border-sky-100 bg-white p-4 sm:flex-row dark:border-slate-800 dark:bg-slate-900">
                <div className="relative w-full flex-1">
                    <Search className="absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-neutral-400" />
                    <Input
                        type="search"
                        value={searchQ}
                        onChange={(e) => setSearchQ(e.target.value)}
                        placeholder="Cari peristiwa, pelaku, atau ringkasan aktivitas..."
                        className="w-full rounded-2xl border-neutral-200 pl-10 text-xs sm:text-sm dark:border-slate-700"
                    />
                </div>

                <div className="w-full shrink-0 sm:w-52">
                    <Select value={modulFilter} onValueChange={setModulFilter}>
                        <SelectTrigger className="rounded-2xl border-neutral-200 text-xs dark:border-slate-700">
                            <SelectValue placeholder="Semua Modul" />
                        </SelectTrigger>
                        <SelectContent className="rounded-2xl">
                            <SelectItem value="semua">Semua Modul</SelectItem>
                            <SelectItem value="auth">Auth & OTP</SelectItem>
                            <SelectItem value="identitas">
                                Identitas & Role
                            </SelectItem>
                            <SelectItem value="pengaturan">
                                Pengaturan Sistem
                            </SelectItem>
                            <SelectItem value="dokumen">
                                Dokumen Privat
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>
            </div>

            {/* Audit Table */}
            {filteredData.length === 0 ? (
                <EmptyState
                    icon={ShieldCheck}
                    title="Tidak Ada Catatan Audit"
                    description="Tidak ditemukan riwayat audit yang cocok dengan filter pencarian."
                />
            ) : (
                <div className="shadow-soft-xs overflow-hidden rounded-3xl border border-sky-100 bg-white dark:border-slate-800 dark:bg-slate-900">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-xs sm:text-sm">
                            <thead className="border-b border-sky-100 bg-[#FAF9F6] text-[11px] font-bold tracking-wider text-neutral-500 uppercase dark:border-slate-800 dark:bg-slate-800/60">
                                <tr>
                                    <th className="px-4 py-3.5 sm:px-6">
                                        Waktu & Modul
                                    </th>
                                    <th className="px-4 py-3.5">
                                        Pelaku & IP Address
                                    </th>
                                    <th className="px-4 py-3.5">
                                        Peristiwa & Ringkasan Data
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-neutral-100 dark:divide-slate-800">
                                {filteredData.map((item) => (
                                    <tr
                                        key={item.id_audit}
                                        className="transition-colors hover:bg-sky-50/20 dark:hover:bg-slate-800/40"
                                    >
                                        <td className="px-4 py-4 align-top whitespace-nowrap sm:px-6">
                                            <div className="flex items-center gap-1.5 font-mono text-xs font-bold text-neutral-800 dark:text-neutral-200">
                                                <Clock className="h-3.5 w-3.5 text-neutral-400" />
                                                <span>{item.waktu}</span>
                                            </div>
                                            <div className="mt-1.5">
                                                {getModulBadge(item.modul)}
                                            </div>
                                        </td>
                                        <td className="px-4 py-4 align-top">
                                            <div className="flex items-center gap-1.5 text-xs font-bold text-neutral-900 dark:text-white">
                                                <User className="h-3.5 w-3.5 shrink-0 text-sky-500" />
                                                <span>{item.pelaku}</span>
                                            </div>
                                            <div className="mt-0.5 flex items-center gap-1 font-mono text-[11px] text-neutral-400">
                                                <Laptop className="h-3 w-3 text-neutral-400" />
                                                <span>{item.alamat_ip}</span>
                                            </div>
                                        </td>
                                        <td className="px-4 py-4 align-top">
                                            <div className="font-mono text-xs font-bold text-sky-700 dark:text-sky-300">
                                                {item.peristiwa}
                                            </div>
                                            <div className="mt-1 text-xs leading-relaxed text-neutral-600 dark:text-neutral-300">
                                                {item.ringkasan}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            )}
        </div>
    );
}
