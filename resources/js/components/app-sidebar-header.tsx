import { Link, usePage } from '@inertiajs/react';
import { Bell, Search } from 'lucide-react';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';
import type { PropsBersama } from '@/types/shared';

export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    const { notifikasi, auth } = usePage<PropsBersama>().props;
    const canViewNotifications = auth?.izin?.includes(
        'komunikasi.notifikasi.lihat',
    );

    return (
        <header className="sticky top-0 z-20 flex h-16 shrink-0 items-center justify-between gap-3 border-b border-sidebar-border/50 bg-card/60 px-4 backdrop-blur-sm transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-14 md:px-6">
            <div className="flex min-w-0 items-center gap-3">
                <SidebarTrigger className="-ml-1" />
                <Breadcrumbs breadcrumbs={breadcrumbs} />
            </div>

            <div className="flex shrink-0 items-center gap-3">
                {/* Search Bar Input Mockup */}
                <div className="relative hidden w-64 items-center lg:flex">
                    <Search className="absolute top-2.5 left-3 h-4 w-4 text-muted-foreground" />
                    <input
                        type="text"
                        placeholder="Cari murid, data, fitur..."
                        className="w-full rounded-xl border border-border bg-muted/60 py-1.5 pr-3 pl-9 text-xs font-medium focus:bg-background focus:ring-2 focus:ring-ring focus:outline-none"
                    />
                </div>

                {/* Notifications Bell */}
                {canViewNotifications && (
                    <Link
                        href="/notifikasi"
                        className="relative rounded-xl p-2 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                        title="Notifikasi"
                    >
                        <Bell className="h-4 w-4" />
                        {notifikasi && notifikasi.belum_dibaca > 0 && (
                            <span className="absolute top-1.5 right-1.5 flex h-2 w-2 animate-pulse rounded-full bg-amber-500 ring-2 ring-background" />
                        )}
                    </Link>
                )}
            </div>
        </header>
    );
}
