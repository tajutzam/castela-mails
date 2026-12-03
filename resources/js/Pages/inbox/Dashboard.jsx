import { useEffect } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import AppLayout from '../../Components/AppLayout';
import { useToast } from '../../Components/Toast';
import Icon from '../../Components/Icon';

const formatReceivedAt = (value) => new Date(value).toLocaleString('id-ID', {
    timeZone: 'Asia/Jakarta',
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
});

export default function Dashboard({ inboxTotal, unreadCount, spamCount, archivedCount, recentMessages, syncError }) {
    const toast = useToast();

    useEffect(() => {
        toast.error(syncError);
    }, [syncError, toast]);

    const { auth, magicLoginUsed, magicLoginExpiresAt } = usePage().props;
    const canSync = auth.user.isLiveMailbox || (auth.user.mailboxProvider === 'google' && auth.user.googleConnected);

    return (
        <AppLayout title="Dashboard">
            <div className="mb-5 flex flex-col justify-between gap-3 sm:mb-8 sm:flex-row sm:items-end">
                <div>
                    <div className="mb-2 hidden items-center gap-2 text-xs font-bold uppercase tracking-[.16em] text-indigo-600 sm:mb-3 sm:flex">
                        <span className="size-2 rounded-full bg-indigo-500" />
                        Dashboard
                    </div>
                    <h1 className="font-display text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
                        Halo, {auth.user.name}
                        <span className="text-indigo-600">.</span>
                    </h1>
                    <p className="mt-1 text-xs text-slate-500 sm:mt-2 sm:text-sm">Ringkasan aktivitas email di akun kamu.</p>
                </div>
                {auth.user.mailboxProvider === 'google' && !auth.user.googleConnected && (
                    <a href="/google/connect" className="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-indigo-700">
                        Hubungkan akun Google
                    </a>
                )}
                <div className="flex w-full items-center justify-between gap-2.5 sm:w-auto sm:flex-wrap sm:justify-start">
                    {canSync && (
                        <button type="button" onClick={() => router.post(auth.user.mailboxProvider === 'google' ? '/google/sync' : '/inbox/sync')} className="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-bold text-slate-700 transition hover:bg-slate-50">
                            <Icon name="refresh" /> Refresh inbox
                        </button>
                    )}
                    {magicLoginUsed && magicLoginExpiresAt && (
                        <span className="ml-auto inline-flex whitespace-nowrap rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 sm:ml-0">
                            s.d. {magicLoginExpiresAt}
                        </span>
                    )}
                </div>
            </div>


            <div className="mb-5 grid grid-cols-2 gap-2.5 sm:mb-6 sm:grid-cols-2 sm:gap-4 xl:grid-cols-5">
                <Link href="/inbox" className="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-indigo-200">
                    <span className="text-xs font-medium text-slate-500 sm:text-sm">Inbox</span>
                    <p className="mt-2 font-display text-xl font-extrabold text-slate-900 sm:mt-3 sm:text-2xl">{inboxTotal}</p>
                </Link>
                <Link href="/inbox" className="rounded-2xl border border-indigo-100 bg-indigo-50/70 p-5 transition hover:border-indigo-200">
                    <span className="text-xs font-medium text-indigo-800 sm:text-sm">Belum dibaca</span>
                    <p className="mt-2 font-display text-xl font-extrabold text-indigo-900 sm:mt-3 sm:text-2xl">{unreadCount}</p>
                </Link>
                <Link href="/spam" className="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-indigo-200">
                    <span className="text-xs font-medium text-slate-500 sm:text-sm">Spam</span>
                    <p className="mt-2 font-display text-xl font-extrabold text-slate-900 sm:mt-3 sm:text-2xl">{spamCount}</p>
                </Link>
                <Link href="/archive" className="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-indigo-200">
                    <span className="text-xs font-medium text-slate-500 sm:text-sm">Arsip</span>
                    <p className="mt-2 font-display text-xl font-extrabold text-slate-900 sm:mt-3 sm:text-2xl">{archivedCount}</p>
                </Link>
                <div className="col-span-2 rounded-2xl border border-slate-200 bg-white p-4 sm:col-span-1 sm:p-5">
                    <span className="text-xs font-medium text-slate-500 sm:text-sm">Alamat email</span>
                    <p className="mt-2 truncate text-xs font-bold text-slate-800 sm:mt-3 sm:text-sm">{auth.user.email}</p>
                </div>
            </div>

            <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                <div className="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div>
                        <h2 className="text-sm font-bold text-slate-800">Email terbaru</h2>
                        <p className="text-xs text-slate-400">5 email terakhir di inbox</p>
                    </div>
                    <Link href="/inbox" className="text-sm font-semibold text-indigo-600 hover:text-indigo-700">
                        Lihat semua
                    </Link>
                </div>

                {recentMessages.length === 0 ? (
                    <div className="px-6 py-12 text-center text-sm text-slate-500">Belum ada email. Email baru akan muncul di sini.</div>
                ) : (
                    <div className="divide-y divide-slate-100">
                        {recentMessages.map((message) => (
                            <div key={message.id} className="flex items-center justify-between gap-4 px-5 py-4 transition hover:bg-indigo-50/40 sm:px-6">
                                <Link href={message.url} className="min-w-0 flex-1">
                                    <p className={`truncate text-sm ${message.is_read ? 'font-medium text-slate-700' : 'font-bold text-slate-900'}`}>
                                        {message.subject}
                                    </p>
                                    <p className="truncate text-xs text-slate-500">
                                        {message.from_name} · {message.preview}
                                    </p>
                                </Link>
                                <span className="shrink-0 text-xs text-slate-400">{formatReceivedAt(message.received_human)}</span>
                                <button
                                    type="button"
                                    onClick={() => router.patch(`/inbox/${message.id}/archive`)}
                                    aria-label="Arsipkan email"
                                    title="Arsipkan email"
                                    className="grid size-9 shrink-0 place-items-center rounded-lg text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-700"
                                >
                                    <Icon name="archive" />
                                </button>
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
