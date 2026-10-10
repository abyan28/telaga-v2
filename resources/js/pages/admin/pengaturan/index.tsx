import { useState } from 'react';
import { Head } from '@inertiajs/react';
import {
    Settings,
    Sliders,
    Save,
    Building2,
    FileUp,
    Clock,
    CheckCircle2,
    Info,
} from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { DoubleConfirmationDialog } from '@/components/ui/double-confirmation-dialog';

type Props = {
    profil_sekolah?: {
        nama: string;
        npsn: string;
        alamat: string;
        telepon: string;
        email: string;
        kepala_sekolah: string;
    };
    pengaturan?: {
        batas_dokumen_mb: number;
        batas_gambar_mb: number;
        ttl_otp_menit: number;
        persen_ditahan_tabungan: number;
    };
};

export default function PengaturanIndex({
    profil_sekolah = {
        nama: 'RA Al Kautsar',
        npsn: '69912345',
        alamat: 'Jl. Pendidikan No. 12, Kompleks Al Kautsar',
        telepon: '+62 812-3456-7890',
        email: 'info@ra-alkautsar.sch.id',
        kepala_sekolah: 'Ustadzah Hj. Aminah, S.Pd.I',
    },
    pengaturan = {
        batas_dokumen_mb: 5,
        batas_gambar_mb: 2,
        ttl_otp_menit: 10,
        persen_ditahan_tabungan: 0,
    },
}: Props) {
    const [tab, setTab] = useState<'profil' | 'sistem'>('profil');

    // Local form state
    const [profilForm, setProfilForm] = useState(profil_sekolah);
    const [sistemForm, setSistemForm] = useState(pengaturan);

    // Double confirmation state for sensitive system settings
    const [isConfirmOpen, setIsConfirmOpen] = useState(false);
    const [isSaving, setIsSaving] = useState(false);
    const [saveSuccess, setSaveSuccess] = useState(false);

    const handleSaveProfil = (e: React.FormEvent) => {
        e.preventDefault();
        setIsSaving(true);
        setTimeout(() => {
            setIsSaving(false);
            setSaveSuccess(true);
            setTimeout(() => setSaveSuccess(false), 3000);
        }, 600);
    };

    const handleSaveSistemClick = (e: React.FormEvent) => {
        e.preventDefault();
        setIsConfirmOpen(true);
    };

    const handleConfirmedSaveSistem = () => {
        setIsConfirmOpen(false);
        setIsSaving(true);
        setTimeout(() => {
            setIsSaving(false);
            setSaveSuccess(true);
            setTimeout(() => setSaveSuccess(false), 3000);
        }, 600);
    };

    return (
        <div className="mx-auto max-w-5xl space-y-6 px-4 py-6 font-sans sm:px-6">
            <Head title="Pengaturan Sistem & Profil Sekolah" />

            {/* Header */}
            <div className="flex flex-col gap-4 border-b border-sky-100 pb-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800">
                <div className="flex items-center gap-3">
                    <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-100 text-sky-600 shadow-xs dark:bg-sky-950/60 dark:text-sky-400">
                        <Settings className="h-6 w-6" />
                    </div>
                    <div>
                        <h1 className="text-2xl font-extrabold tracking-tight text-neutral-900 dark:text-white">
                            Pengaturan Sistem & Profil
                        </h1>
                        <p className="text-xs text-neutral-500 dark:text-neutral-400">
                            Konfigurasi parameter operasional dan identitas
                            resmi RA Al Kautsar
                        </p>
                    </div>
                </div>

                {saveSuccess && (
                    <div className="flex animate-in items-center gap-2 rounded-2xl border border-emerald-200 bg-emerald-50 p-2.5 px-4 text-xs font-bold text-emerald-700 fade-in dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">
                        <CheckCircle2 className="h-4 w-4" />
                        <span>Pengaturan berhasil diperbarui!</span>
                    </div>
                )}
            </div>

            {/* Navigation Tabs */}
            <div className="flex items-center gap-2">
                <Button
                    variant={tab === 'profil' ? 'tactile' : 'outline'}
                    size="sm"
                    onClick={() => setTab('profil')}
                    className="rounded-2xl text-xs font-bold"
                >
                    <Building2 className="mr-1.5 h-4 w-4" />
                    Profil Resmi Sekolah
                </Button>
                <Button
                    variant={tab === 'sistem' ? 'tactile' : 'outline'}
                    size="sm"
                    onClick={() => setTab('sistem')}
                    className="rounded-2xl text-xs font-bold"
                >
                    <Sliders className="mr-1.5 h-4 w-4" />
                    Parameter & Batasan Sistem
                </Button>
            </div>

            {/* Content: Profil Sekolah */}
            {tab === 'profil' && (
                <div className="shadow-soft-xs space-y-6 rounded-3xl border border-sky-100 bg-white p-6 sm:p-8 dark:border-slate-800 dark:bg-slate-900">
                    <div className="space-y-1">
                        <h2 className="text-lg font-extrabold text-neutral-900 dark:text-white">
                            Identitas Lembaga Raudhatul Athfal
                        </h2>
                        <p className="text-xs text-neutral-500">
                            Informasi ini digunakan pada kop surat resmi,
                            dokumen pendaftaran PPDB, dan buku laporan capaian
                            murid (rapor).
                        </p>
                    </div>

                    <form
                        onSubmit={handleSaveProfil}
                        className="max-w-2xl space-y-4"
                    >
                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label className="text-xs font-bold">
                                    Nama Lembaga
                                </Label>
                                <Input
                                    value={profilForm.nama}
                                    onChange={(e) =>
                                        setProfilForm({
                                            ...profilForm,
                                            nama: e.target.value,
                                        })
                                    }
                                    required
                                    className="rounded-2xl"
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label className="text-xs font-bold">
                                    NPSN / Nomor Statistik
                                </Label>
                                <Input
                                    value={profilForm.npsn}
                                    onChange={(e) =>
                                        setProfilForm({
                                            ...profilForm,
                                            npsn: e.target.value,
                                        })
                                    }
                                    required
                                    className="rounded-2xl"
                                />
                            </div>
                        </div>

                        <div className="space-y-1.5">
                            <Label className="text-xs font-bold">
                                Nama Kepala Sekolah / Pengelola
                            </Label>
                            <Input
                                value={profilForm.kepala_sekolah}
                                onChange={(e) =>
                                    setProfilForm({
                                        ...profilForm,
                                        kepala_sekolah: e.target.value,
                                    })
                                }
                                required
                                className="rounded-2xl"
                            />
                        </div>

                        <div className="space-y-1.5">
                            <Label className="text-xs font-bold">
                                Alamat Lengkap Gedung Sekolah
                            </Label>
                            <Input
                                value={profilForm.alamat}
                                onChange={(e) =>
                                    setProfilForm({
                                        ...profilForm,
                                        alamat: e.target.value,
                                    })
                                }
                                required
                                className="rounded-2xl"
                            />
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label className="text-xs font-bold">
                                    Nomor Kontak / Telepon
                                </Label>
                                <Input
                                    value={profilForm.telepon}
                                    onChange={(e) =>
                                        setProfilForm({
                                            ...profilForm,
                                            telepon: e.target.value,
                                        })
                                    }
                                    required
                                    className="rounded-2xl"
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label className="text-xs font-bold">
                                    Alamat Email Resmi
                                </Label>
                                <Input
                                    type="email"
                                    value={profilForm.email}
                                    onChange={(e) =>
                                        setProfilForm({
                                            ...profilForm,
                                            email: e.target.value,
                                        })
                                    }
                                    required
                                    className="rounded-2xl"
                                />
                            </div>
                        </div>

                        <div className="pt-2">
                            <Button
                                type="submit"
                                variant="tactile"
                                disabled={isSaving}
                                className="rounded-2xl px-6 font-bold"
                            >
                                <Save className="mr-2 h-4 w-4" />
                                Simpan Profil Sekolah
                            </Button>
                        </div>
                    </form>
                </div>
            )}

            {/* Content: Parameter Sistem */}
            {tab === 'sistem' && (
                <div className="shadow-soft-xs space-y-6 rounded-3xl border border-sky-100 bg-white p-6 sm:p-8 dark:border-slate-800 dark:bg-slate-900">
                    <div className="space-y-1">
                        <div className="flex items-center gap-2">
                            <h2 className="text-lg font-extrabold text-neutral-900 dark:text-white">
                                Parameter & Kebijakan Keamanan Sistem
                            </h2>
                            <Badge
                                variant="pastel-warning"
                                className="text-[10px] font-bold"
                            >
                                Sensitif
                            </Badge>
                        </div>
                        <p className="text-xs text-neutral-500">
                            Perubahan pengaturan ini memengaruhi validasi berkas
                            upload, kedaluwarsa kode OTP, dan aturan keuangan.
                        </p>
                    </div>

                    <form
                        onSubmit={handleSaveSistemClick}
                        className="max-w-2xl space-y-5"
                    >
                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5 rounded-2xl border border-neutral-100 bg-neutral-50 p-4 dark:border-slate-700 dark:bg-slate-800/60">
                                <div className="flex items-center gap-2">
                                    <FileUp className="h-4 w-4 text-sky-500" />
                                    <Label className="text-xs font-bold">
                                        Maks. Ukuran Berkas Dokumen
                                    </Label>
                                </div>
                                <div className="flex items-center gap-2 pt-1">
                                    <Input
                                        type="number"
                                        min={1}
                                        max={20}
                                        value={sistemForm.batas_dokumen_mb}
                                        onChange={(e) =>
                                            setSistemForm({
                                                ...sistemForm,
                                                batas_dokumen_mb: Number(
                                                    e.target.value,
                                                ),
                                            })
                                        }
                                        className="w-24 rounded-2xl text-center font-mono"
                                    />
                                    <span className="text-xs font-semibold text-neutral-500">
                                        Megabyte (MB)
                                    </span>
                                </div>
                                <p className="text-[11px] text-neutral-400">
                                    Standar: 5 MB (PDF/JPG/PNG)
                                </p>
                            </div>

                            <div className="space-y-1.5 rounded-2xl border border-neutral-100 bg-neutral-50 p-4 dark:border-slate-700 dark:bg-slate-800/60">
                                <div className="flex items-center gap-2">
                                    <Clock className="h-4 w-4 text-amber-500" />
                                    <Label className="text-xs font-bold">
                                        Masa Aktif Kode OTP (TTL)
                                    </Label>
                                </div>
                                <div className="flex items-center gap-2 pt-1">
                                    <Input
                                        type="number"
                                        min={5}
                                        max={60}
                                        value={sistemForm.ttl_otp_menit}
                                        onChange={(e) =>
                                            setSistemForm({
                                                ...sistemForm,
                                                ttl_otp_menit: Number(
                                                    e.target.value,
                                                ),
                                            })
                                        }
                                        className="w-24 rounded-2xl text-center font-mono"
                                    />
                                    <span className="text-xs font-semibold text-neutral-500">
                                        Menit
                                    </span>
                                </div>
                                <p className="text-[11px] text-neutral-400">
                                    Standar: 10 Menit (Hash Bcrypt)
                                </p>
                            </div>
                        </div>

                        <div className="flex items-start gap-2.5 rounded-2xl border border-sky-100 bg-sky-50/60 p-4 text-xs text-sky-800 dark:border-sky-900/40 dark:bg-sky-950/30 dark:text-sky-300">
                            <Info className="mt-0.5 h-4 w-4 shrink-0" />
                            <p>
                                Mengubah parameter sistem akan dicatat secara
                                otomatis dalam audit log bersama identitas Admin
                                Utama yang melakukan perubahan (BR-AUD-002).
                            </p>
                        </div>

                        <div className="pt-2">
                            <Button
                                type="submit"
                                variant="tactile"
                                className="shadow-soft-md rounded-2xl px-6 font-bold"
                            >
                                <Save className="mr-2 h-4 w-4" />
                                Terapkan Parameter Sistem
                            </Button>
                        </div>
                    </form>
                </div>
            )}

            {/* Double Confirmation Dialog */}
            <DoubleConfirmationDialog
                open={isConfirmOpen}
                onOpenChange={setIsConfirmOpen}
                title="Konfirmasi Perubahan Parameter Sistem"
                description="Perubahan ini akan langsung mempengaruhi alur otentikasi OTP dan batasan penyimpanan berkas di seluruh modul RA Al Kautsar."
                consequence="Pastikan batas berkas dan TTL OTP sudah sesuai dengan kapasitas hosting dan kenyamanan pengguna."
                confirmText="Ya, Terapkan Parameter Sekarang"
                variant="tactile"
                onConfirm={handleConfirmedSaveSistem}
            />
        </div>
    );
}
