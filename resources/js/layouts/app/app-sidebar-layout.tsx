import { usePage } from '@inertiajs/react';
import { AlertCircle, CheckCircle2, Info } from 'lucide-react';
import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import type { AppLayoutProps } from '@/types';
import type { PropsBersama } from '@/types/shared';

export default function AppSidebarLayout({
    children,
    breadcrumbs = [],
}: AppLayoutProps) {
    const { flash } = usePage<PropsBersama>().props;

    return (
        <AppShell variant="sidebar">
            <AppSidebar />
            <AppContent
                variant="sidebar"
                className="min-w-0 overflow-x-clip bg-background"
            >
                <AppSidebarHeader breadcrumbs={breadcrumbs} />

                {/* Flash Messages Global Alert */}
                {flash?.sukses && (
                    <div className="mx-4 mt-4 flex items-center gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 p-3.5 text-xs font-bold text-emerald-800 shadow-xs md:mx-6 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200">
                        <CheckCircle2 className="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                        <span>{flash.sukses}</span>
                    </div>
                )}

                {flash?.galat && (
                    <div className="mx-4 mt-4 flex items-center gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 p-3.5 text-xs font-bold text-rose-800 shadow-xs md:mx-6 dark:border-rose-800 dark:bg-rose-950/60 dark:text-rose-200">
                        <AlertCircle className="h-4 w-4 shrink-0 text-rose-600 dark:text-rose-400" />
                        <span>{flash.galat}</span>
                    </div>
                )}

                {flash?.info && (
                    <div className="mx-4 mt-4 flex items-center gap-2.5 rounded-2xl border border-sky-200 bg-sky-50 p-3.5 text-xs font-bold text-sky-800 shadow-xs md:mx-6 dark:border-sky-800 dark:bg-sky-950/60 dark:text-sky-200">
                        <Info className="h-4 w-4 shrink-0 text-sky-600 dark:text-sky-400" />
                        <span>{flash.info}</span>
                    </div>
                )}

                <div className="p-4 md:p-6">{children}</div>
            </AppContent>
        </AppShell>
    );
}
