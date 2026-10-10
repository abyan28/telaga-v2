import { usePage } from '@inertiajs/react';
import type { PropsBersama } from '@/types/shared';
import { Sparkles } from 'lucide-react';

export default function AppLogo() {
    const { profil_sekolah } = usePage<PropsBersama>().props;
    const schoolName = profil_sekolah?.nama || 'RA AL KAUTSAR';

    return (
        <div className="flex items-center gap-2.5">
            <div className="flex aspect-square size-9 items-center justify-center rounded-2xl bg-gradient-to-tr from-sky-600 to-sky-400 text-white shadow-sm shadow-sky-200 dark:shadow-none">
                <Sparkles className="size-5" />
            </div>
            <div className="grid flex-1 text-left">
                <span className="truncate font-display text-sm leading-tight font-black tracking-tight text-foreground">
                    {schoolName}
                </span>
                <span className="truncate text-[10px] font-semibold tracking-wider text-muted-foreground uppercase">
                    TELAGA v2
                </span>
            </div>
        </div>
    );
}
