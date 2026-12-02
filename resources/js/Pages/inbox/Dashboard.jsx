import { useEffect } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import AppLayout from '../../Components/AppLayout';
import { useToast } from '../../Components/Toast';
import Icon from '../../Components/Icon';

export default function Dashboard({ inboxTotal, unreadCount, spamCount, archivedCount, recentMessages, syncError }) {
    const toast = useToast();

    useEffect(() => {
        toast.error(syncError);
    }, [syncError, toast]);

    const { auth } = usePage().props;
    const canSync = auth.user.isLiveMailbox || (auth.user.mailboxProvider === 'google' && auth.user.googleConnected);

    return (
        <AppLayout title="Dashboard">
            <div className="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <div className="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-[.16em] text-indigo-600">
                        <span className="size-2 rounded-full bg-indigo-500" />
                        Dashboard
                    </div>
                    <h1 className="font-display text-3xl font-extrabold tracking-tight text-slate-900">
                        Halo, {auth.user.name}
                        <span className="text-indigo-600">.</span>
                    </h1>
                    <p className="mt-2 text-sm text-slate-500">Ringkasan aktivitas email di akun kamu.</p>
                </div>
                {auth.user.mailboxProvider === 'google' && !auth.user.googleConnected && (
                    <a href="/google/connect" className="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-indigo-700">
                        Hubungkan akun Google
                    </a>
                )}
                {canSync && (
                    <button type="button" onClick={() => router.post(auth.user.mailboxProvider === 'google' ? '/google/sync' : '/inbox/sync')} className="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-bold text-slate-700 transition hover:bg-slate-50">
                        <Icon name="refresh" /> Refresh inbox
                    </button>
                )}
            </div>


            <div className="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                <Link href="/inbox" className="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-indigo-200">
                    <span className="text-sm font-medium text-slate-500">Inbox</span>
                    <p className="mt-3 font-display text-2xl font-extrabold text-slate-900">{inboxTotal}</p>
                </Link>
                <Link href="/inbox" className="rounded-2xl border border-indigo-100 bg-indigo-50/70 p-5 transition hover:border-indigo-200">
                    <span className="text-sm font-medium text-indigo-800">Belum dibaca</span>
                    <p className="mt-3 font-display text-2xl font-extrabold text-indigo-900">{unreadCount}</p>
                </Link>
                <Link href="/spam" className="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-indigo-200">
                    <span className="text-sm font-medium text-slate-500">Spam</span>
                    <p className="mt-3 font-display text-2xl font-extrabold text-slate-900">{spamCount}</p>
                </Link>
                <Link href="/archive" className="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-indigo-200">
                    <span className="text-sm font-medium text-slate-500">Arsip</span>
                    <p className="mt-3 font-display text-2xl font-extrabold text-slate-900">{archivedCount}</p>
                </Link>
                <div className="rounded-2xl border border-slate-200 bg-white p-5">
                    <span className="text-sm font-medium text-slate-500">Alamat email</span>
                    <p className="mt-3 truncate text-sm font-bold text-slate-800">{auth.user.email}</p>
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
                                <span className="shrink-0 text-xs text-slate-400">{message.received_human}</span>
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
