import { useEffect } from 'react';
import { router } from '@inertiajs/react';
import AppLayout from '../../Components/AppLayout';
import Icon from '../../Components/Icon';

export default function MagicLoginConfirmation({ action }) {
    useEffect(() => {
        router.post(action, {}, { preserveState: false });
    }, [action]);

    return (
        <AppLayout title="Masuk ke mailbox">
            <div className="mx-auto flex min-h-[calc(100vh-13rem)] max-w-md items-center">
                <div className="w-full rounded-[28px] border border-slate-200 bg-white p-7 text-center shadow-xl shadow-slate-200/50 sm:p-9">
                    <span className="mx-auto grid size-14 place-items-center rounded-2xl bg-indigo-50 text-indigo-600">
                        <Icon name="link" className="size-6" />
                    </span>
                    <h1 className="mt-5 font-display text-2xl font-extrabold tracking-tight text-slate-900">Sedang masuk...</h1>
                    <p className="mt-2 text-sm leading-6 text-slate-500">Tunggu sebentar, kamu akan langsung diarahkan ke mailbox.</p>
                    <p className="mt-5 text-xs text-slate-400">Jika link tidak valid atau sudah dipakai, kamu akan menerima pemberitahuan.</p>
                </div>
            </div>
        </AppLayout>
    );
}
