import { Form, Head, usePage } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { edit, update } from '@/routes/profile';
import type { PropsBersama } from '@/types/shared';
import type { Auth } from '@/types';
import { AlertTriangle } from 'lucide-react';

export default function Profile() {
    const { auth } = usePage<PropsBersama & { auth: Auth }>().props;
    const currentEmail = auth?.pengguna?.email ?? auth?.user?.email ?? '';

    return (
        <>
            <Head title="Pengaturan Profil" />

            <div className="max-w-xl space-y-6">
                <Heading
                    variant="small"
                    title="Alamat Email Akun"
                    description="Perbarui alamat email resmi Anda. Perubahan email akan memicu verifikasi ulang OTP."
                />

                <div className="flex items-start gap-2.5 rounded-2xl border border-amber-200 bg-amber-50/80 p-4 text-xs text-amber-800 dark:border-amber-800 dark:bg-amber-950/30 dark:text-amber-300">
                    <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0" />
                    <p>
                        Jika Anda mengubah alamat email, akun Anda akan
                        memerlukan verifikasi ulang kode OTP sebelum dapat
                        kembali mengakses seluruh modul portal.
                    </p>
                </div>

                <Form
                    {...update.form()}
                    options={{
                        preserveScroll: true,
                    }}
                    className="space-y-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="space-y-1.5">
                                <Label
                                    htmlFor="email"
                                    className="text-xs font-bold text-neutral-700 dark:text-neutral-300"
                                >
                                    Alamat Email
                                </Label>

                                <Input
                                    id="email"
                                    type="email"
                                    className="rounded-2xl border-neutral-200 dark:border-slate-700"
                                    defaultValue={currentEmail}
                                    name="email"
                                    required
                                    autoComplete="username"
                                    placeholder="nama@email.com"
                                />

                                <InputError message={errors.email} />
                            </div>

                            <div className="flex items-center gap-4">
                                <Button
                                    type="submit"
                                    variant="tactile"
                                    className="rounded-2xl px-6 font-bold"
                                    disabled={processing}
                                    data-test="update-profile-button"
                                >
                                    {processing && (
                                        <Spinner className="mr-2 h-4 w-4" />
                                    )}
                                    Simpan Perubahan
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

Profile.layout = {
    breadcrumbs: [
        {
            title: 'Pengaturan Profil',
            href: edit(),
        },
    ],
};
