import { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import {
    GitMerge,
    CheckCircle2,
    XCircle,
    ChevronLeft,
    ChevronRight,
} from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import EmptyState from '@/components/ui/empty-state';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogDescription,
    DialogFooter,
} from '@/components/ui/dialog';
import { tinjau_kecocokan, tautkan, biarkan } from '@/routes/identitas/orang';
import type { Meta } from '@/types/shared';

type KecocokanItem = {
    id_kecocokan_orang: number;
    status: 'menunggu' | 'ditautkan' | 'dibiarkan';
    alasan: 'nama_sama' | 'email_kontak_sama';
    orang_baru: {
        id_orang: number;
        nama: string;
        email: string | null;
    };
    kandidat: {
        id_orang: number;
        nama: string;
        punya_akun: boolean;
        sebagai: string[];
    };
};

type Props = {
    data: KecocokanItem[];
    meta: Meta;
    filter: {
        status?: string;
    };
    izin: Record<string, boolean>;
};

export default function KecocokanOrangIndex({
    data,
    meta,
    filter,
    _izin,
}: Props & { _izin?: Record<string, boolean> }) {
    const currentStatusFilter = filter?.status ?? 'menunggu';

    // State for action dialog
    const [actionItem, setActionItem] = useState<{
        item: KecocokanItem;
        type: 'tautkan' | 'biarkan';
    } | null>(null);
    const [catatan, setCatatan] = useState('');
    const [processing, setProcessing] = useState(false);

    const handleFilterChange = (status: string) => {
        router.get(
            tinjau_kecocokan().url,
            { status },
            { preserveState: true, preserveScroll: true },
        );
    };

    const handleExecuteAction = () => {
        if (!actionItem) return;

        setProcessing(true);
        const url =
            actionItem.type === 'tautkan'
                ? tautkan({ kecocokan: actionItem.item.id_kecocokan_orang }).url
                : biarkan({ kecocokan: actionItem.item.id_kecocokan_orang })
                      .url;

        router.post(
            url,
            { catatan: catatan.trim() || undefined },
            {
                preserveScroll: true,
                onFinish: () => {
                    setProcessing(false);
                    setActionItem(null);
                    setCatatan('');
                },
            },
        );
    };

    const getAlasanLabel = (alasan: string) => {
        switch (alasan) {
            case 'nama_sama':
                return 'Kemiripan Nama Lengkap';
            case 'email_kontak_sama':
                return 'Alamat Email / Kontak Sama';
            default:
                return alasan;
        }
    };

    const getStatusBadge = (status: string) => {
        switch (status) {
            case 'menunggu':
                return (
                    <Badge variant="pastel-warning">Menunggu Tinjauan</Badge>
                );
            case 'ditautkan':
                return (
                    <Badge variant="pastel-success">Ditautkan (Gabung)</Badge>
                );
            case 'dibiarkan':
                return <Badge variant="outline">Dibiarkan Terpisah</Badge>;
            default:
                return <Badge variant="outline">{status}</Badge>;
        }
    };

    return (
        <div className="mx-auto max-w-7xl space-y-6 px-4 py-6 font-sans sm:px-6">
            <Head title="Tinjauan Kecocokan Orang" />

            {/* Header */}
            <div className="flex flex-col gap-4 border-b border-sky-100 pb-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800">
                <div className="flex items-center gap-3">
                    <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-100 text-sky-600 shadow-xs dark:bg-sky-950/60 dark:text-sky-400">
                        <GitMerge className="h-6 w-6" />
                    </div>
                    <div>
                        <h1 className="text-2xl font-extrabold tracking-tight text-neutral-900 dark:text-white">
                            Tinjauan Kecocokan Identitas
                        </h1>
                        <p className="text-xs text-neutral-500 dark:text-neutral-400">
                            Pencegahan duplikasi data master orang saat
                            registrasi mandiri wali murid atau staf baru
                        </p>
                    </div>
                </div>
            </div>

            {/* Filter Pills */}
            <div className="flex items-center gap-2">
                <Button
                    variant={
                        currentStatusFilter === 'menunggu'
                            ? 'tactile'
                            : 'outline'
                    }
                    size="sm"
                    onClick={() => handleFilterChange('menunggu')}
                    className="rounded-2xl text-xs font-bold"
                >
                    Menunggu (
                    {currentStatusFilter === 'menunggu'
                        ? (meta?.total ?? data.length)
                        : '...'}
                    )
                </Button>
                <Button
                    variant={
                        currentStatusFilter === 'ditautkan'
                            ? 'tactile'
                            : 'outline'
                    }
                    size="sm"
                    onClick={() => handleFilterChange('ditautkan')}
                    className="rounded-2xl text-xs font-bold"
                >
                    Sudah Ditautkan
                </Button>
                <Button
                    variant={
                        currentStatusFilter === 'dibiarkan'
                            ? 'tactile'
                            : 'outline'
                    }
                    size="sm"
                    onClick={() => handleFilterChange('dibiarkan')}
                    className="rounded-2xl text-xs font-bold"
                >
                    Dibiarkan Terpisah
                </Button>
            </div>

            {/* List Cards */}
            {data.length === 0 ? (
                <EmptyState
                    icon={GitMerge}
                    title="Antrean Tinjauan Bersih"
                    description={
                        currentStatusFilter === 'menunggu'
                            ? 'Tidak ada potensi duplikasi identitas yang menunggu verifikasi saat ini.'
                            : 'Tidak ada riwayat kecocokan untuk filter yang dipilih.'
                    }
                />
            ) : (
                <div className="space-y-4">
                    {data.map((item) => (
                        <div
                            key={item.id_kecocokan_orang}
                            className="shadow-soft-xs space-y-4 rounded-3xl border border-sky-100 bg-white p-5 sm:p-6 dark:border-slate-800 dark:bg-slate-900"
                        >
                            <div className="flex flex-col gap-2 border-b border-neutral-100 pb-3 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800">
                                <div className="flex items-center gap-2">
                                    <Badge variant="pastel-info">
                                        {getAlasanLabel(item.alasan)}
                                    </Badge>
                                    <span className="text-xs text-neutral-400">
                                        ID Antrean #{item.id_kecocokan_orang}
                                    </span>
                                </div>
                                <div>{getStatusBadge(item.status)}</div>
                            </div>

                            {/* Comparison Columns */}
                            <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                                {/* Orang Baru */}
                                <div className="space-y-2 rounded-2xl border border-amber-200/60 bg-amber-50/50 p-4 dark:border-slate-700 dark:bg-slate-800/60">
                                    <div className="text-[11px] font-bold tracking-wider text-amber-700 uppercase dark:text-amber-400">
                                        Identitas Pendaftar Baru
                                    </div>
                                    <div className="text-base font-extrabold text-neutral-900 dark:text-white">
                                        {item.orang_baru.nama}
                                    </div>
                                    <div className="font-mono text-xs text-neutral-600 dark:text-neutral-300">
                                        {item.orang_baru.email || 'Tanpa Email'}
                                    </div>
                                    <div className="text-[11px] text-neutral-400">
                                        ID Orang: #{item.orang_baru.id_orang}
                                    </div>
                                </div>

                                {/* Kandidat Duplikat */}
                                <div className="space-y-2 rounded-2xl border border-sky-200/60 bg-sky-50/50 p-4 dark:border-slate-700 dark:bg-slate-800/60">
                                    <div className="text-[11px] font-bold tracking-wider text-sky-700 uppercase dark:text-sky-400">
                                        Kandidat di Database Master
                                    </div>
                                    <div className="text-base font-extrabold text-neutral-900 dark:text-white">
                                        {item.kandidat.nama}
                                    </div>
                                    <div className="flex flex-wrap gap-1.5 pt-0.5">
                                        {item.kandidat.sebagai.map((s, idx) => (
                                            <Badge
                                                key={idx}
                                                variant="pastel-peach"
                                                className="text-[10px]"
                                            >
                                                {s}
                                            </Badge>
                                        ))}
                                        {item.kandidat.punya_akun && (
                                            <Badge
                                                variant="pastel-success"
                                                className="text-[10px]"
                                            >
                                                Memiliki Akun
                                            </Badge>
                                        )}
                                    </div>
                                    <div className="text-[11px] text-neutral-400">
                                        ID Orang Master: #
                                        {item.kandidat.id_orang}
                                    </div>
                                </div>
                            </div>

                            {/* Actions for Pending Status */}
                            {item.status === 'menunggu' && (
                                <div className="flex flex-col items-center justify-end gap-2.5 pt-2 sm:flex-row">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            setActionItem({
                                                item,
                                                type: 'biarkan',
                                            })
                                        }
                                        className="w-full rounded-2xl border-neutral-300 text-xs font-semibold sm:w-auto dark:border-slate-700"
                                    >
                                        <XCircle className="mr-1.5 h-4 w-4 text-neutral-500" />
                                        Biarkan Terpisah (Orang Berbeda)
                                    </Button>

                                    <Button
                                        variant="tactile"
                                        size="sm"
                                        onClick={() =>
                                            setActionItem({
                                                item,
                                                type: 'tautkan',
                                            })
                                        }
                                        className="w-full rounded-2xl text-xs font-bold sm:w-auto"
                                    >
                                        <CheckCircle2 className="mr-1.5 h-4 w-4 text-white" />
                                        Tautkan / Gabungkan Identitas
                                    </Button>
                                </div>
                            )}
                        </div>
                    ))}

                    {/* Pagination */}
                    {meta && meta.total > meta.per_halaman && (
                        <div className="flex items-center justify-between rounded-3xl border border-sky-100 bg-white p-4 text-xs text-neutral-500 dark:border-slate-800 dark:bg-slate-900">
                            <div>
                                Halaman{' '}
                                <strong className="font-mono">
                                    {meta.halaman}
                                </strong>{' '}
                                dari{' '}
                                <strong className="font-mono">
                                    {meta.total}
                                </strong>{' '}
                                antrean
                            </div>
                            <div className="flex items-center gap-2">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    disabled={meta.halaman <= 1}
                                    onClick={() =>
                                        router.get(tinjau_kecocokan().url, {
                                            status: currentStatusFilter,
                                            page: meta.halaman - 1,
                                        })
                                    }
                                    className="rounded-xl"
                                >
                                    <ChevronLeft className="h-3.5 w-3.5" />
                                </Button>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    disabled={
                                        meta.halaman * meta.per_halaman >=
                                        meta.total
                                    }
                                    onClick={() =>
                                        router.get(tinjau_kecocokan().url, {
                                            status: currentStatusFilter,
                                            page: meta.halaman + 1,
                                        })
                                    }
                                    className="rounded-xl"
                                >
                                    <ChevronRight className="h-3.5 w-3.5" />
                                </Button>
                            </div>
                        </div>
                    )}
                </div>
            )}

            {/* Action Confirmation Modal */}
            <Dialog
                open={Boolean(actionItem)}
                onOpenChange={() => setActionItem(null)}
            >
                <DialogContent className="max-w-md rounded-3xl">
                    <DialogHeader>
                        <DialogTitle className="text-xl font-extrabold">
                            {actionItem?.type === 'tautkan'
                                ? 'Konfirmasi Penautan Identitas'
                                : 'Konfirmasi Pemisahan Identitas'}
                        </DialogTitle>
                        <DialogDescription className="text-xs">
                            {actionItem?.type === 'tautkan'
                                ? 'Pendaftar baru akan digabungkan ke profil orang master yang sudah ada. Rekam riwayat lama akan tetap utuh.'
                                : 'Pendaftar baru akan diakui sebagai orang yang berbeda (entitas terpisah).'}
                        </DialogDescription>
                    </DialogHeader>

                    <div className="space-y-3 pt-2">
                        <div className="space-y-1.5">
                            <Label
                                htmlFor="catatan_aksi"
                                className="text-xs font-bold"
                            >
                                Catatan Admin (Opsional)
                            </Label>
                            <Input
                                id="catatan_aksi"
                                value={catatan}
                                onChange={(e) => setCatatan(e.target.value)}
                                placeholder="Contoh: Sudah dikonfirmasi langsung ke wali murid"
                                className="rounded-2xl"
                            />
                        </div>
                    </div>

                    <DialogFooter className="pt-2">
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setActionItem(null)}
                            className="rounded-2xl"
                        >
                            Batal
                        </Button>
                        <Button
                            type="button"
                            variant="tactile"
                            disabled={processing}
                            onClick={handleExecuteAction}
                            className="rounded-2xl font-bold"
                        >
                            {processing && <Spinner className="mr-2 h-4 w-4" />}
                            {actionItem?.type === 'tautkan'
                                ? 'Ya, Tautkan Sekarang'
                                : 'Ya, Biarkan Terpisah'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    );
}
