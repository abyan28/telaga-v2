import { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import {
    Users,
    UserPlus,
    Search,
    CheckCircle2,
    AlertTriangle,
    Plus,
    Trash2,
    ChevronLeft,
    ChevronRight,
    Mail,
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import InputError from '@/components/input-error';
import { lihat, undang, ubah_status } from '@/routes/identitas/pengguna';
import { beri, cabut } from '@/routes/identitas/role';
import type { Meta } from '@/types/shared';

type PenggunaItem = {
    id_pengguna: number;
    nama: string;
    email: string | null;
    status_akun: 'aktif' | 'ditangguhkan' | 'dinonaktifkan';
    email_terverifikasi: boolean;
    role: Array<{ kode: string; nama: string }>;
};

type RoleItem = {
    kode: string;
    nama: string;
};

type Props = {
    data: PenggunaItem[];
    meta: Meta;
    filter: {
        q?: string;
        status?: string;
        role?: string;
    };
    izin: {
        dapat_undang: boolean;
        dapat_ubah_status: boolean;
        dapat_kelola_role: boolean;
    };
    role_tersedia: RoleItem[];
};

export default function PenggunaIndex({
    data,
    meta,
    filter,
    izin,
    role_tersedia,
}: Props) {
    const [searchQuery, setSearchQuery] = useState(filter?.q ?? '');
    const [statusFilter, setStatusFilter] = useState(filter?.status ?? 'semua');
    const [roleFilter, setRoleFilter] = useState(filter?.role ?? 'semua');

    // Dialog state: Undang Staf
    const [isUndangOpen, setIsUndangOpen] = useState(false);
    const formUndang = useForm({
        nama_lengkap: '',
        email: '',
        kode_role:
            role_tersedia.find((r) => r.kode !== 'wali_murid')?.kode ?? '',
    });

    // Dialog state: Ubah Status
    const [selectedUserStatus, setSelectedUserStatus] =
        useState<PenggunaItem | null>(null);
    const formStatus = useForm({
        status_akun: 'aktif' as 'aktif' | 'ditangguhkan' | 'dinonaktifkan',
        alasan: '',
    });

    // Dialog state: Kelola Role
    const [selectedUserRole, setSelectedUserRole] =
        useState<PenggunaItem | null>(null);
    const [roleToAdd, setRoleToAdd] = useState('');
    const [processingRole, setProcessingRole] = useState(false);

    // Apply Filter Search
    const applyFilters = (
        newQ?: string,
        newStatus?: string,
        newRole?: string,
    ) => {
        const query: Record<string, string> = {};
        const qVal = newQ !== undefined ? newQ : searchQuery;
        const sVal = newStatus !== undefined ? newStatus : statusFilter;
        const rVal = newRole !== undefined ? newRole : roleFilter;

        if (qVal) query.q = qVal;
        if (sVal && sVal !== 'semua') query.status = sVal;
        if (rVal && rVal !== 'semua') query.role = rVal;

        router.get(lihat().url, query, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const handleSearchSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        applyFilters(searchQuery);
    };

    // Submit Undang Staf
    const handleUndangSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        formUndang.post(undang().url, {
            preserveScroll: true,
            onSuccess: () => {
                setIsUndangOpen(false);
                formUndang.reset();
            },
        });
    };

    // Open Ubah Status Dialog
    const handleOpenStatus = (item: PenggunaItem) => {
        setSelectedUserStatus(item);
        formStatus.setData({
            status_akun: item.status_akun,
            alasan: '',
        });
    };

    // Submit Ubah Status
    const handleStatusSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (!selectedUserStatus) return;

        formStatus.patch(
            ubah_status({ pengguna: selectedUserStatus.id_pengguna }).url,
            {
                preserveScroll: true,
                onSuccess: () => {
                    setSelectedUserStatus(null);
                    formStatus.reset();
                },
            },
        );
    };

    // Role Actions
    const handleBeriRole = (e: React.FormEvent) => {
        e.preventDefault();
        if (!selectedUserRole || !roleToAdd) return;

        setProcessingRole(true);
        router.post(
            beri({ pengguna: selectedUserRole.id_pengguna }).url,
            { kode_role: roleToAdd },
            {
                preserveScroll: true,
                onFinish: () => {
                    setProcessingRole(false);
                    setRoleToAdd('');
                    // Refresh current modal data if updated in page
                    const updated = data.find(
                        (p) => p.id_pengguna === selectedUserRole.id_pengguna,
                    );
                    if (updated) setSelectedUserRole(updated);
                },
            },
        );
    };

    const handleCabutRole = (kodeRole: string) => {
        if (!selectedUserRole) return;

        setProcessingRole(true);
        router.delete(
            cabut({
                pengguna: selectedUserRole.id_pengguna,
                role: kodeRole as unknown as number,
            }).url,
            {
                preserveScroll: true,
                onFinish: () => {
                    setProcessingRole(false);
                    const updated = data.find(
                        (p) => p.id_pengguna === selectedUserRole.id_pengguna,
                    );
                    if (updated) setSelectedUserRole(updated);
                },
            },
        );
    };

    const statusBadge = (status: string) => {
        switch (status) {
            case 'aktif':
                return <Badge variant="pastel-success">Aktif</Badge>;
            case 'ditangguhkan':
                return <Badge variant="pastel-warning">Ditangguhkan</Badge>;
            case 'dinonaktifkan':
                return <Badge variant="destructive">Dinonaktifkan</Badge>;
            default:
                return <Badge variant="outline">{status}</Badge>;
        }
    };

    return (
        <div className="mx-auto max-w-7xl space-y-6 px-4 py-6 font-sans sm:px-6">
            <Head title="Kelola Pengguna & Hak Akses" />

            {/* Header */}
            <div className="flex flex-col gap-4 border-b border-sky-100 pb-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800">
                <div className="flex items-center gap-3">
                    <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-100 text-sky-600 shadow-xs dark:bg-sky-950/60 dark:text-sky-400">
                        <Users className="h-6 w-6" />
                    </div>
                    <div>
                        <h1 className="text-2xl font-extrabold tracking-tight text-neutral-900 dark:text-white">
                            Kelola Akun & Hak Akses
                        </h1>
                        <p className="text-xs text-neutral-500 dark:text-neutral-400">
                            Pengelolaan akun pengguna, status keaktifan, dan
                            penetapan role staf & wali murid
                        </p>
                    </div>
                </div>

                {izin?.dapat_undang && (
                    <Button
                        variant="tactile"
                        onClick={() => setIsUndangOpen(true)}
                        className="shrink-0 rounded-2xl font-bold"
                    >
                        <UserPlus className="mr-2 h-4 w-4" />
                        Undang Staf Baru
                    </Button>
                )}
            </div>

            {/* Filter & Search Bar */}
            <div className="shadow-soft-xs flex flex-col items-center gap-3 rounded-3xl border border-sky-100 bg-white p-4 md:flex-row dark:border-slate-800 dark:bg-slate-900">
                <form
                    onSubmit={handleSearchSubmit}
                    className="flex w-full flex-1 items-center gap-2"
                >
                    <div className="relative flex-1">
                        <Search className="absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-neutral-400" />
                        <Input
                            type="search"
                            value={searchQuery}
                            onChange={(e) => setSearchQuery(e.target.value)}
                            placeholder="Cari nama atau email pengguna..."
                            className="w-full rounded-2xl border-neutral-200 pl-10 text-xs sm:text-sm dark:border-slate-700"
                        />
                    </div>
                    <Button
                        type="submit"
                        variant="outline"
                        size="sm"
                        className="shrink-0 rounded-2xl text-xs font-bold"
                    >
                        Cari
                    </Button>
                </form>

                <div className="flex w-full shrink-0 items-center gap-2 md:w-auto">
                    <div className="w-1/2 md:w-40">
                        <Select
                            value={statusFilter}
                            onValueChange={(val) => {
                                setStatusFilter(val);
                                applyFilters(undefined, val, undefined);
                            }}
                        >
                            <SelectTrigger className="rounded-2xl border-neutral-200 text-xs dark:border-slate-700">
                                <SelectValue placeholder="Semua Status" />
                            </SelectTrigger>
                            <SelectContent className="rounded-2xl">
                                <SelectItem value="semua">
                                    Semua Status
                                </SelectItem>
                                <SelectItem value="aktif">Aktif</SelectItem>
                                <SelectItem value="ditangguhkan">
                                    Ditangguhkan
                                </SelectItem>
                                <SelectItem value="dinonaktifkan">
                                    Dinonaktifkan
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div className="w-1/2 md:w-44">
                        <Select
                            value={roleFilter}
                            onValueChange={(val) => {
                                setRoleFilter(val);
                                applyFilters(undefined, undefined, val);
                            }}
                        >
                            <SelectTrigger className="rounded-2xl border-neutral-200 text-xs dark:border-slate-700">
                                <SelectValue placeholder="Semua Role" />
                            </SelectTrigger>
                            <SelectContent className="rounded-2xl">
                                <SelectItem value="semua">
                                    Semua Role
                                </SelectItem>
                                {role_tersedia.map((r) => (
                                    <SelectItem key={r.kode} value={r.kode}>
                                        {r.nama}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>
                </div>
            </div>

            {/* Table / List */}
            {data.length === 0 ? (
                <EmptyState
                    icon={Users}
                    title="Tidak Ada Pengguna"
                    description="Tidak ditemukan pengguna yang sesuai dengan kriteria filter pencarian."
                />
            ) : (
                <div className="shadow-soft-xs overflow-hidden rounded-3xl border border-sky-100 bg-white dark:border-slate-800 dark:bg-slate-900">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-xs sm:text-sm">
                            <thead className="border-b border-sky-100 bg-[#FAF9F6] text-[11px] font-bold tracking-wider text-neutral-500 uppercase dark:border-slate-800 dark:bg-slate-800/60">
                                <tr>
                                    <th className="px-4 py-3.5 sm:px-6">
                                        Nama & Email
                                    </th>
                                    <th className="px-4 py-3.5">Status Akun</th>
                                    <th className="px-4 py-3.5">
                                        Role & Hak Akses
                                    </th>
                                    <th className="px-4 py-3.5 text-right">
                                        Aksi Kelola
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-neutral-100 dark:divide-slate-800">
                                {data.map((user) => (
                                    <tr
                                        key={user.id_pengguna}
                                        className="transition-colors hover:bg-sky-50/30 dark:hover:bg-slate-800/40"
                                    >
                                        <td className="px-4 py-4 sm:px-6">
                                            <div className="font-bold text-neutral-900 dark:text-white">
                                                {user.nama}
                                            </div>
                                            <div className="mt-0.5 flex items-center gap-1.5 text-xs text-neutral-500 dark:text-neutral-400">
                                                <Mail className="h-3 w-3 text-neutral-400" />
                                                <span>
                                                    {user.email ||
                                                        'Tanpa Email'}
                                                </span>
                                            </div>
                                        </td>
                                        <td className="px-4 py-4">
                                            <div className="flex flex-col items-start gap-1">
                                                {statusBadge(user.status_akun)}
                                                {user.email_terverifikasi ? (
                                                    <span className="flex items-center gap-1 text-[10px] font-semibold text-emerald-600 dark:text-emerald-400">
                                                        <CheckCircle2 className="h-3 w-3" />{' '}
                                                        Terverifikasi
                                                    </span>
                                                ) : (
                                                    <span className="flex items-center gap-1 text-[10px] font-semibold text-amber-600 dark:text-amber-400">
                                                        <AlertTriangle className="h-3 w-3" />{' '}
                                                        Belum Verifikasi
                                                    </span>
                                                )}
                                            </div>
                                        </td>
                                        <td className="px-4 py-4">
                                            <div className="flex max-w-xs flex-wrap gap-1.5">
                                                {user.role.length > 0 ? (
                                                    user.role.map((r) => (
                                                        <Badge
                                                            key={r.kode}
                                                            variant="pastel-info"
                                                            className="text-[11px] font-semibold"
                                                        >
                                                            {r.nama}
                                                        </Badge>
                                                    ))
                                                ) : (
                                                    <span className="text-xs text-neutral-400 italic">
                                                        Tanpa Role
                                                    </span>
                                                )}
                                            </div>
                                        </td>
                                        <td className="px-4 py-4 text-right">
                                            <div className="flex items-center justify-end gap-2">
                                                {izin?.dapat_kelola_role && (
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() =>
                                                            setSelectedUserRole(
                                                                user,
                                                            )
                                                        }
                                                        className="rounded-xl border-sky-200 text-xs font-semibold hover:bg-sky-50 dark:border-slate-700 dark:hover:bg-slate-800"
                                                    >
                                                        Role
                                                    </Button>
                                                )}

                                                {izin?.dapat_ubah_status && (
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() =>
                                                            handleOpenStatus(
                                                                user,
                                                            )
                                                        }
                                                        className="rounded-xl border-neutral-200 text-xs font-semibold hover:bg-neutral-100 dark:border-slate-700 dark:hover:bg-slate-800"
                                                    >
                                                        Status
                                                    </Button>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    {/* Pagination */}
                    {meta && meta.total > meta.per_halaman && (
                        <div className="flex items-center justify-between border-t border-neutral-100 p-4 text-xs text-neutral-500 dark:border-slate-800">
                            <div>
                                Menampilkan halaman{' '}
                                <strong className="font-mono">
                                    {meta.halaman}
                                </strong>{' '}
                                dari total{' '}
                                <strong className="font-mono">
                                    {meta.total}
                                </strong>{' '}
                                akun
                            </div>
                            <div className="flex items-center gap-2">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    disabled={meta.halaman <= 1}
                                    onClick={() =>
                                        router.get(lihat().url, {
                                            ...filter,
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
                                        router.get(lihat().url, {
                                            ...filter,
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

            {/* Dialog 1: Undang Staf Baru */}
            <Dialog open={isUndangOpen} onOpenChange={setIsUndangOpen}>
                <DialogContent className="max-w-md rounded-3xl">
                    <DialogHeader>
                        <DialogTitle className="text-xl font-extrabold">
                            Undang Staf / Guru Baru
                        </DialogTitle>
                        <DialogDescription className="text-xs">
                            Kirimkan undangan resmi via email. Penerima akan
                            diminta membuat kata sandi pertama kali.
                        </DialogDescription>
                    </DialogHeader>

                    <form
                        onSubmit={handleUndangSubmit}
                        className="space-y-4 pt-2"
                    >
                        <div className="space-y-1.5">
                            <Label
                                htmlFor="nama_lengkap"
                                className="text-xs font-bold"
                            >
                                Nama Lengkap
                            </Label>
                            <Input
                                id="nama_lengkap"
                                value={formUndang.data.nama_lengkap}
                                onChange={(e) =>
                                    formUndang.setData(
                                        'nama_lengkap',
                                        e.target.value,
                                    )
                                }
                                required
                                placeholder="Nama lengkap staf / pendidik"
                                className="rounded-2xl"
                            />
                            <InputError
                                message={formUndang.errors.nama_lengkap}
                            />
                        </div>

                        <div className="space-y-1.5">
                            <Label
                                htmlFor="email"
                                className="text-xs font-bold"
                            >
                                Alamat Email Staf
                            </Label>
                            <Input
                                id="email"
                                type="email"
                                value={formUndang.data.email}
                                onChange={(e) =>
                                    formUndang.setData('email', e.target.value)
                                }
                                required
                                placeholder="staf@ra-alkautsar.sch.id"
                                className="rounded-2xl"
                            />
                            <InputError message={formUndang.errors.email} />
                        </div>

                        <div className="space-y-1.5">
                            <Label
                                htmlFor="kode_role"
                                className="text-xs font-bold"
                            >
                                Role Awal
                            </Label>
                            <Select
                                value={formUndang.data.kode_role}
                                onValueChange={(val) =>
                                    formUndang.setData('kode_role', val)
                                }
                            >
                                <SelectTrigger className="rounded-2xl">
                                    <SelectValue placeholder="Pilih role staf" />
                                </SelectTrigger>
                                <SelectContent className="rounded-2xl">
                                    {role_tersedia
                                        .filter((r) => r.kode !== 'wali_murid')
                                        .map((r) => (
                                            <SelectItem
                                                key={r.kode}
                                                value={r.kode}
                                            >
                                                {r.nama}
                                            </SelectItem>
                                        ))}
                                </SelectContent>
                            </Select>
                            <InputError message={formUndang.errors.kode_role} />
                        </div>

                        <DialogFooter className="pt-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setIsUndangOpen(false)}
                                className="rounded-2xl"
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                variant="tactile"
                                disabled={formUndang.processing}
                                className="rounded-2xl font-bold"
                            >
                                {formUndang.processing && (
                                    <Spinner className="mr-2 h-4 w-4" />
                                )}
                                Kirim Undangan
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Dialog 2: Ubah Status Akun */}
            <Dialog
                open={Boolean(selectedUserStatus)}
                onOpenChange={() => setSelectedUserStatus(null)}
            >
                <DialogContent className="max-w-md rounded-3xl">
                    <DialogHeader>
                        <DialogTitle className="text-xl font-extrabold">
                            Ubah Status Akun
                        </DialogTitle>
                        <DialogDescription className="text-xs">
                            Pengguna:{' '}
                            <strong className="text-neutral-900 dark:text-white">
                                {selectedUserStatus?.nama}
                            </strong>{' '}
                            ({selectedUserStatus?.email})
                        </DialogDescription>
                    </DialogHeader>

                    <form
                        onSubmit={handleStatusSubmit}
                        className="space-y-4 pt-2"
                    >
                        <div className="space-y-1.5">
                            <Label
                                htmlFor="status_akun"
                                className="text-xs font-bold"
                            >
                                Status Akun
                            </Label>
                            <Select
                                value={formStatus.data.status_akun}
                                onValueChange={(
                                    val:
                                        | 'aktif'
                                        | 'ditangguhkan'
                                        | 'dinonaktifkan',
                                ) => formStatus.setData('status_akun', val)}
                            >
                                <SelectTrigger className="rounded-2xl">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent className="rounded-2xl">
                                    <SelectItem value="aktif">
                                        Aktif (Dapat Login & Akses)
                                    </SelectItem>
                                    <SelectItem value="ditangguhkan">
                                        Ditangguhkan (Sesi Dicabut Sementara)
                                    </SelectItem>
                                    <SelectItem value="dinonaktifkan">
                                        Dinonaktifkan (Blokir Penuh)
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError
                                message={formStatus.errors.status_akun}
                            />
                        </div>

                        <div className="space-y-1.5">
                            <Label
                                htmlFor="alasan"
                                className="text-xs font-bold"
                            >
                                Alasan Perubahan Status{' '}
                                <span className="text-rose-500">*wajib</span>
                            </Label>
                            <Input
                                id="alasan"
                                value={formStatus.data.alasan}
                                onChange={(e) =>
                                    formStatus.setData('alasan', e.target.value)
                                }
                                required
                                placeholder="Contoh: Pegawai mutasi / cuti / pelanggaran keamanan"
                                className="rounded-2xl"
                            />
                            <p className="text-[11px] text-neutral-400">
                                Alasan perubahan status akan disimpan ke catatan
                                audit keamanan (audit log).
                            </p>
                            <InputError message={formStatus.errors.alasan} />
                        </div>

                        <DialogFooter className="pt-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setSelectedUserStatus(null)}
                                className="rounded-2xl"
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                variant="tactile"
                                disabled={
                                    formStatus.processing ||
                                    !formStatus.data.alasan.trim()
                                }
                                className="rounded-2xl font-bold"
                            >
                                {formStatus.processing && (
                                    <Spinner className="mr-2 h-4 w-4" />
                                )}
                                Terapkan Perubahan
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Dialog 3: Kelola Role Akun */}
            <Dialog
                open={Boolean(selectedUserRole)}
                onOpenChange={() => setSelectedUserRole(null)}
            >
                <DialogContent className="max-w-md rounded-3xl">
                    <DialogHeader>
                        <DialogTitle className="text-xl font-extrabold">
                            Kelola Role Akun
                        </DialogTitle>
                        <DialogDescription className="text-xs">
                            Pengguna:{' '}
                            <strong className="text-neutral-900 dark:text-white">
                                {selectedUserRole?.nama}
                            </strong>
                        </DialogDescription>
                    </DialogHeader>

                    <div className="space-y-4 pt-2">
                        {/* List Role Saat Ini */}
                        <div className="space-y-2">
                            <Label className="text-xs font-bold">
                                Role Aktif Saat Ini
                            </Label>
                            <div className="space-y-1.5">
                                {selectedUserRole?.role &&
                                selectedUserRole.role.length > 0 ? (
                                    selectedUserRole.role.map((r) => (
                                        <div
                                            key={r.kode}
                                            className="flex items-center justify-between rounded-2xl border border-neutral-100 bg-neutral-50 p-2.5 dark:border-slate-700 dark:bg-slate-800"
                                        >
                                            <span className="text-xs font-bold text-neutral-800 dark:text-white">
                                                {r.nama}
                                            </span>
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                disabled={processingRole}
                                                onClick={() =>
                                                    handleCabutRole(r.kode)
                                                }
                                                className="h-7 rounded-xl px-2 text-rose-600 hover:bg-rose-50 hover:text-rose-700 dark:hover:bg-rose-950/40"
                                            >
                                                <Trash2 className="mr-1 h-3.5 w-3.5" />
                                                Cabut
                                            </Button>
                                        </div>
                                    ))
                                ) : (
                                    <p className="text-xs text-neutral-400 italic">
                                        Belum memiliki role apa pun.
                                    </p>
                                )}
                            </div>
                        </div>

                        {/* Tambah Role Baru */}
                        <form
                            onSubmit={handleBeriRole}
                            className="space-y-2 border-t border-neutral-100 pt-2 dark:border-slate-800"
                        >
                            <Label
                                htmlFor="pilih_role"
                                className="text-xs font-bold"
                            >
                                Tambahkan Role Baru
                            </Label>
                            <div className="flex items-center gap-2">
                                <Select
                                    value={roleToAdd}
                                    onValueChange={setRoleToAdd}
                                >
                                    <SelectTrigger
                                        id="pilih_role"
                                        className="flex-1 rounded-2xl text-xs"
                                    >
                                        <SelectValue placeholder="Pilih role untuk ditambahkan" />
                                    </SelectTrigger>
                                    <SelectContent className="rounded-2xl">
                                        {role_tersedia
                                            .filter(
                                                (rt) =>
                                                    !selectedUserRole?.role.some(
                                                        (r) =>
                                                            r.kode === rt.kode,
                                                    ),
                                            )
                                            .map((rt) => (
                                                <SelectItem
                                                    key={rt.kode}
                                                    value={rt.kode}
                                                >
                                                    {rt.nama}
                                                </SelectItem>
                                            ))}
                                    </SelectContent>
                                </Select>

                                <Button
                                    type="submit"
                                    variant="tactile"
                                    size="sm"
                                    disabled={!roleToAdd || processingRole}
                                    className="shrink-0 rounded-2xl font-bold"
                                >
                                    {processingRole ? (
                                        <Spinner className="h-4 w-4" />
                                    ) : (
                                        <Plus className="mr-1 h-4 w-4" />
                                    )}
                                    Tambah
                                </Button>
                            </div>
                        </form>
                    </div>

                    <DialogFooter className="pt-2">
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setSelectedUserRole(null)}
                            className="rounded-2xl"
                        >
                            Selesai
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    );
}
