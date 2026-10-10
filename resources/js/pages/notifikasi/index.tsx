import { Head, Link, router } from '@inertiajs/react';
import {
    Bell,
    CheckCheck,
    Clock,
    ArrowRight,
    CheckCircle2,
    AlertCircle,
    Info,
    Sparkles,
} from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import EmptyState from '@/components/ui/empty-state';
import { lihat, baca, baca_semua } from '@/routes/komunikasi/notifikasi';
import type { Meta } from '@/types/shared';

type NotifikasiItem = {
    id_notifikasi: number;
    jenis: string;
    judul: string;
    isi: string;
    tautan: string | null;
    dibaca: boolean;
    waktu: string;
};

type Props = {
    data: NotifikasiItem[];
    meta: Meta;
    filter: {
        hanya_belum_dibaca?: boolean | string;
    };
    izin: Record<string, boolean>;
    belum_dibaca: number;
};

export default function NotifikasiIndex({
    data,
    meta,
    filter,
    _izin,
    belum_dibaca,
}: Props & { _izin?: Record<string, boolean> }) {
    const isFilterUnread = Boolean(filter?.hanya_belum_dibaca);

    const handleTandaiSemuaDibaca = () => {
        router.post(baca_semua().url, {}, { preserveScroll: true });
    };

    const handleTandaiDibaca = (id: number) => {
        router.post(baca({ notifikasi: id }).url, {}, { preserveScroll: true });
    };

    const handleToggleFilter = (unreadOnly: boolean) => {
        router.get(lihat().url, unreadOnly ? { hanya_belum_dibaca: '1' } : {}, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const getIcon = (jenis: string) => {
        switch (jenis) {
            case 'sukses':
                return <CheckCircle2 className="h-5 w-5 text-emerald-500" />;
            case 'peringatan':
                return <AlertCircle className="h-5 w-5 text-amber-500" />;
            case 'dokumen':
                return <Sparkles className="h-5 w-5 text-purple-500" />;
            default:
                return <Info className="h-5 w-5 text-sky-500" />;
        }
    };

    return (
        <div className="mx-auto max-w-4xl space-y-6 px-4 py-6 sm:px-6">
            <Head title="Pusat Notifikasi" />

            {/* Header & Quick Action */}
            <div className="flex flex-col gap-4 border-b border-sky-100 pb-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800">
                <div className="flex items-center gap-3">
                    <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-100 text-sky-600 shadow-xs dark:bg-sky-950/60 dark:text-sky-400">
                        <Bell className="h-6 w-6" />
                    </div>
                    <div>
                        <div className="flex items-center gap-2">
                            <h1 className="text-2xl font-extrabold tracking-tight text-neutral-900 dark:text-white">
                                Pusat Notifikasi
                            </h1>
                            {belum_dibaca > 0 && (
                                <Badge
                                    variant="pastel-warning"
                                    className="font-bold"
                                >
                                    {belum_dibaca} Baru
                                </Badge>
                            )}
                        </div>
                        <p className="text-xs text-neutral-500 dark:text-neutral-400">
                            Informasi kegiatan sekolah, pengumuman, dan
                            konfirmasi sistem
                        </p>
                    </div>
                </div>

                <div className="flex shrink-0 items-center gap-2">
                    {belum_dibaca > 0 && (
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={handleTandaiSemuaDibaca}
                            className="rounded-2xl border-sky-200 text-xs font-semibold hover:bg-sky-50 dark:border-slate-700 dark:hover:bg-slate-800"
                        >
                            <CheckCheck className="mr-1.5 h-4 w-4 text-sky-600" />
                            Tandai Semua Dibaca
                        </Button>
                    )}
                </div>
            </div>

            {/* Filter Pills */}
            <div className="flex items-center gap-2">
                <Button
                    variant={!isFilterUnread ? 'tactile' : 'outline'}
                    size="sm"
                    onClick={() => handleToggleFilter(false)}
                    className="rounded-2xl text-xs"
                >
                    Semua ({meta?.total ?? data.length})
                </Button>
                <Button
                    variant={isFilterUnread ? 'tactile' : 'outline'}
                    size="sm"
                    onClick={() => handleToggleFilter(true)}
                    className="rounded-2xl text-xs"
                >
                    Belum Dibaca ({belum_dibaca})
                </Button>
            </div>

            {/* List */}
            {data.length === 0 ? (
                <EmptyState
                    icon={Bell}
                    title="Tidak Ada Notifikasi"
                    description={
                        isFilterUnread
                            ? 'Hebat! Semua notifikasi telah Anda baca.'
                            : 'Belum ada riwayat notifikasi baru untuk akun Anda saat ini.'
                    }
                />
            ) : (
                <div className="space-y-3">
                    {data.map((item) => (
                        <div
                            key={item.id_notifikasi}
                            className={`rounded-3xl border p-4 transition-all sm:p-5 ${
                                !item.dibaca
                                    ? 'shadow-soft-xs border-sky-200/90 bg-sky-50/50 dark:border-slate-700 dark:bg-slate-800/80'
                                    : 'border-neutral-100 bg-white dark:border-slate-800/80 dark:bg-slate-900'
                            }`}
                        >
                            <div className="flex items-start gap-3.5">
                                <div className="mt-0.5 shrink-0 rounded-2xl border border-neutral-100 bg-white p-2 shadow-2xs dark:border-slate-700 dark:bg-slate-800">
                                    {getIcon(item.jenis)}
                                </div>

                                <div className="min-w-0 flex-1 space-y-1">
                                    <div className="flex items-center justify-between gap-2">
                                        <h3 className="truncate text-sm font-bold text-neutral-900 dark:text-white">
                                            {item.judul}
                                        </h3>
                                        <div className="flex shrink-0 items-center gap-1.5 text-[11px] text-neutral-400">
                                            <Clock className="h-3 w-3" />
                                            <span>{item.waktu}</span>
                                        </div>
                                    </div>

                                    <p className="text-xs leading-relaxed text-neutral-600 dark:text-neutral-300">
                                        {item.isi}
                                    </p>

                                    <div className="flex items-center justify-between gap-2 pt-2">
                                        {item.tautan ? (
                                            <Link
                                                href={item.tautan}
                                                className="inline-flex items-center gap-1 text-xs font-bold text-sky-600 hover:underline dark:text-sky-400"
                                            >
                                                <span>Buka Tautan Terkait</span>
                                                <ArrowRight className="h-3.5 w-3.5" />
                                            </Link>
                                        ) : (
                                            <span />
                                        )}

                                        {!item.dibaca && (
                                            <button
                                                onClick={() =>
                                                    handleTandaiDibaca(
                                                        item.id_notifikasi,
                                                    )
                                                }
                                                className="text-[11px] font-semibold text-neutral-500 underline hover:text-sky-600 dark:hover:text-sky-400"
                                            >
                                                Tandai Dibaca
                                            </button>
                                        )}
                                    </div>
                                </div>
                            </div>
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}
