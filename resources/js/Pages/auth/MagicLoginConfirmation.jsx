import { router } from '@inertiajs/react';
import AppLayout from '../../Components/AppLayout';
import Icon from '../../Components/Icon';

export default function MagicLoginConfirmation({ mailbox, expiresAt, action }) {
    const confirm = (event) => {
        event.preventDefault();
        router.post(action);
    };

    return (
        <AppLayout title="Konfirmasi login">
            <div className="mx-auto flex min-h-[calc(100vh-13rem)] max-w-md items-center">
                <div className="w-full rounded-[28px] border border-slate-200 bg-white p-7 text-center shadow-xl shadow-slate-200/50 sm:p-9">
                    <span className="mx-auto grid size-14 place-items-center rounded-2xl bg-indigo-50 text-indigo-600">
                        <Icon name="link" className="size-6" />
                    </span>
                    <div className="mt-6 inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700">
                        <span className="size-1.5 rounded-full bg-emerald-500" />
                        Link valid · kedaluwarsa {expiresAt}
                    </div>
                    <h1 className="mt-4 font-display text-2xl font-extrabold tracking-tight text-slate-900">Konfirmasi untuk masuk</h1>
                    <p className="mt-2 text-sm leading-6 text-slate-500">
                        Kamu akan masuk sebagai <strong className="text-slate-700">{mailbox.email}</strong>. Link ini bisa dipakai untuk masuk sampai waktu kedaluwarsanya.
                    </p>
                    <form onSubmit={confirm} className="mt-7">
                        <button
                            type="submit"
                            className="flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-indigo-200 transition hover:bg-indigo-700"
                        >
                            Konfirmasi &amp; masuk
                            <Icon name="arrowRight" />
                        </button>
                    </form>
                    <p className="mt-5 text-xs text-slate-400">Jika kamu tidak meminta link ini, abaikan halaman ini.</p>
                </div>
            </div>
        </AppLayout>
    );
}
