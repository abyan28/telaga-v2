import { Link, usePage } from '@inertiajs/react';
import { Bell, LayoutGrid, Settings, UserCheck, Users } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import type { PropsBersama } from '@/types/shared';

export function AppSidebar() {
    const { isCurrentUrl } = useCurrentUrl();
    const { auth, notifikasi, tahun_ajaran_aktif } =
        usePage<PropsBersama>().props;
    const izin = auth?.izin || [];

    const canManageUsers = izin.includes('identitas.pengguna.lihat');
    const canReviewMatching = izin.includes('identitas.orang.tinjau_kecocokan');
    const canViewNotifications = izin.includes('komunikasi.notifikasi.lihat');

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            size="lg"
                            asChild
                            className="rounded-2xl"
                        >
                            <Link href="/dashboard" prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>

                {tahun_ajaran_aktif && (
                    <div className="mt-1 flex items-center justify-between rounded-xl border border-sky-100 bg-sky-50 px-3 py-1.5 text-xs group-data-[collapsible=icon]:hidden dark:border-sky-900/50 dark:bg-sky-950/60">
                        <span className="truncate font-extrabold text-sky-800 dark:text-sky-300">
                            {tahun_ajaran_aktif.nama}
                        </span>
                        <span className="rounded-full bg-emerald-100 px-1.5 py-0.5 text-[10px] font-bold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                            Aktif
                        </span>
                    </div>
                )}
            </SidebarHeader>

            <SidebarContent>
                {/* Group: Ringkasan */}
                <SidebarGroup className="px-2 py-1">
                    <SidebarGroupLabel className="text-[10px] font-black tracking-wider text-muted-foreground uppercase">
                        Ringkasan
                    </SidebarGroupLabel>
                    <SidebarMenu>
                        <SidebarMenuItem>
                            <SidebarMenuButton
                                asChild
                                isActive={isCurrentUrl('/dashboard')}
                                tooltip={{ children: 'Beranda' }}
                                className="rounded-xl font-bold"
                            >
                                <Link href="/dashboard" prefetch>
                                    <LayoutGrid className="size-4" />
                                    <span>Beranda</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    </SidebarMenu>
                </SidebarGroup>

                {/* Group: Administrasi & Akses */}
                {(canManageUsers || canReviewMatching) && (
                    <SidebarGroup className="px-2 py-1">
                        <SidebarGroupLabel className="text-[10px] font-black tracking-wider text-muted-foreground uppercase">
                            Identitas & Akses
                        </SidebarGroupLabel>
                        <SidebarMenu>
                            {canManageUsers && (
                                <SidebarMenuItem>
                                    <SidebarMenuButton
                                        asChild
                                        isActive={isCurrentUrl(
                                            '/admin/pengguna',
                                        )}
                                        tooltip={{
                                            children: 'Kelola Pengguna',
                                        }}
                                        className="rounded-xl font-bold"
                                    >
                                        <Link href="/admin/pengguna" prefetch>
                                            <Users className="size-4" />
                                            <span>Kelola Pengguna</span>
                                        </Link>
                                    </SidebarMenuButton>
                                </SidebarMenuItem>
                            )}

                            {canReviewMatching && (
                                <SidebarMenuItem>
                                    <SidebarMenuButton
                                        asChild
                                        isActive={isCurrentUrl(
                                            '/admin/kecocokan-orang',
                                        )}
                                        tooltip={{
                                            children: 'Tinjauan Kecocokan',
                                        }}
                                        className="rounded-xl font-bold"
                                    >
                                        <Link
                                            href="/admin/kecocokan-orang"
                                            prefetch
                                        >
                                            <UserCheck className="size-4" />
                                            <span>Tinjauan Kecocokan</span>
                                        </Link>
                                    </SidebarMenuButton>
                                </SidebarMenuItem>
                            )}
                        </SidebarMenu>
                    </SidebarGroup>
                )}

                {/* Group: Komunikasi */}
                {canViewNotifications && (
                    <SidebarGroup className="px-2 py-1">
                        <SidebarGroupLabel className="text-[10px] font-black tracking-wider text-muted-foreground uppercase">
                            Komunikasi
                        </SidebarGroupLabel>
                        <SidebarMenu>
                            <SidebarMenuItem>
                                <SidebarMenuButton
                                    asChild
                                    isActive={isCurrentUrl('/notifikasi')}
                                    tooltip={{ children: 'Notifikasi' }}
                                    className="flex items-center justify-between rounded-xl font-bold"
                                >
                                    <Link href="/notifikasi" prefetch>
                                        <div className="flex items-center gap-2">
                                            <Bell className="size-4" />
                                            <span>Notifikasi</span>
                                        </div>
                                        {notifikasi &&
                                            notifikasi.belum_dibaca > 0 && (
                                                <span className="rounded-full bg-amber-200 px-1.5 py-0.5 text-[10px] font-black text-amber-900 dark:bg-amber-900 dark:text-amber-200">
                                                    {notifikasi.belum_dibaca}
                                                </span>
                                            )}
                                    </Link>
                                </SidebarMenuButton>
                            </SidebarMenuItem>
                        </SidebarMenu>
                    </SidebarGroup>
                )}

                {/* Group: Pengaturan */}
                <SidebarGroup className="px-2 py-1">
                    <SidebarGroupLabel className="text-[10px] font-black tracking-wider text-muted-foreground uppercase">
                        Akun & Profil
                    </SidebarGroupLabel>
                    <SidebarMenu>
                        <SidebarMenuItem>
                            <SidebarMenuButton
                                asChild
                                isActive={isCurrentUrl('/settings/profile')}
                                tooltip={{ children: 'Pengaturan Akun' }}
                                className="rounded-xl font-bold"
                            >
                                <Link href="/settings/profile" prefetch>
                                    <Settings className="size-4" />
                                    <span>Pengaturan Akun</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    </SidebarMenu>
                </SidebarGroup>
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
