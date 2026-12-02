import { useEffect } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import AppLayout from '../../Components/AppLayout';
import Icon from '../../Components/Icon';
import MessageRow from '../../Components/MessageRow';
import { useToast } from '../../Components/Toast';

export default function Index({ messages, unreadCount, isSpam, isArchived, search, syncError }) {
    const { auth, errors } = usePage().props;
    const toast = useToast();
    const syncErrorMessage = errors?.sync ?? syncError;

    useEffect(() => {
        toast.error(syncErrorMessage);
    }, [syncErrorMessage, toast]);

    const isLiveMailbox = auth.user.isLiveMailbox;
    const isGoogleMailbox = auth.user.mailboxProvider === 'google';
    const isGoogleConnected = auth.user.googleConnected;
    const mailboxCanSync = (isLiveMailbox || isGoogleConnected) && !isArchived && !isSpam;
    const title = isArchived ? 'Arsip' : isSpam ? 'Spam' : 'Kotak masuk';
    const listUrl = isArchived ? '/archive' : isSpam ? '/spam' : '/inbox';

    return (
        <AppLayout title={title}>
            <div className="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <div className="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-[.16em] text-indigo-600">
                        <span className="size-2 rounded-full bg-indigo-500" />
                        Personal inbox
                    </div>
                    <h1 className="font-display text-3xl font-extrabold tracking-tight text-slate-900">
                        {title}
                        <span className="text-indigo-600">.</span>
                    </h1>
                    <p className="mt-2 text-sm text-slate-500">
                        Halo, {auth.user.name}. {isArchived ? 'Email yang kamu arsipkan.' : isSpam ? 'Pesan yang terdeteksi sebagai spam ada di sini.' : 'Ini pesan yang masuk ke akun kamu.'}
                    </p>
                </div>
                <div className="flex flex-wrap items-center gap-2.5">
                    {isGoogleMailbox && !isGoogleConnected && !isArchived && !isSpam && (
                        <a href="/google/connect" className="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-3 text-sm font-bold text-white transition hover:bg-indigo-700">
                            Hubungkan akun Google
                        </a>
                    )}
                    {mailboxCanSync && (
                        <button
                            type="button"
                            onClick={() => router.post(isGoogleMailbox ? '/google/sync' : '/inbox/sync')}
                            className="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-slate-100 px-4 py-3 text-sm font-bold text-slate-700 transition hover:bg-slate-200"
                        >
                            <Icon name="refresh" />
                            Refresh inbox
                        </button>
                    )}
                </div>
            </div>


            <div className="mb-5 grid gap-4 sm:grid-cols-3">
                <div className="rounded-2xl border border-slate-200 bg-white p-5">
                    <div className="flex items-center justify-between">
                        <span className="text-sm font-medium text-slate-500">Total email</span>
                        <span className="grid size-9 place-items-center rounded-xl bg-indigo-50 text-indigo-600">
                            <Icon name="inbox" />
                        </span>
                    </div>
                    <p className="mt-3 font-display text-3xl font-extrabold text-slate-900">{messages.total}</p>
                </div>
                <div className="rounded-2xl border border-indigo-100 bg-indigo-50/70 p-5">
                    <div className="flex items-center justify-between">
                        <span className="text-sm font-medium text-indigo-800">Belum dibaca</span>
                        <span className="grid size-9 place-items-center rounded-xl bg-white text-indigo-600">
                            <Icon name="mail" />
                        </span>
                    </div>
                    <p className="mt-3 font-display text-3xl font-extrabold text-indigo-900">{unreadCount}</p>
                </div>
                <div className="rounded-2xl border border-slate-200 bg-white p-5">
                    <div className="flex items-center justify-between">
                        <span className="text-sm font-medium text-slate-500">Alamat email</span>
                        <span className="grid size-9 place-items-center rounded-xl bg-emerald-50 text-emerald-600">
                            <Icon name="shield" />
                        </span>
                    </div>
                    <p className="mt-3 truncate text-sm font-bold text-slate-800">{auth.user.email}</p>
                </div>
            </div>

            <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div className="flex items-center gap-3">
                        <span className="grid size-9 place-items-center rounded-xl bg-indigo-50 text-indigo-600">
                            <Icon name={isArchived ? 'archive' : isSpam ? 'spam' : 'inbox'} />
                        </span>
                        <div>
                            <h2 className="text-sm font-bold text-slate-800">{title}</h2>
                            <p className="text-xs text-slate-400">{isArchived ? 'Email tersimpan tanpa menghapusnya' : 'Pesan terbaru terlebih dahulu'}</p>
                        </div>
                    </div>
                    <span
                        className={`inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-semibold ${
                            isLiveMailbox ? 'border-emerald-100 bg-emerald-50 text-emerald-800' : 'border-amber-100 bg-amber-50 text-amber-800'
                        }`}
                    >
                        <span className={`size-1.5 rounded-full ${isLiveMailbox ? 'bg-emerald-500' : 'bg-amber-500'}`} />
                        {isGoogleMailbox ? (isGoogleConnected ? 'Gmail terhubung' : 'Google belum terhubung') : isLiveMailbox ? 'IMAP cPanel aktif' : 'Pesan contoh'}
                    </span>
                </div>

                <div className="border-b border-slate-100 px-5 py-4 sm:px-6">
                    <form action={listUrl} method="get" className="flex flex-col gap-2 sm:flex-row">
                        <label htmlFor="inbox-search" className="sr-only">Cari email</label>
                        <div className="relative min-w-0 flex-1">
                            <Icon name="search" className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                            <input
                                id="inbox-search"
                                name="search"
                                type="search"
                                maxLength={100}
                                defaultValue={search}
                                placeholder="Cari pengirim, subjek, atau isi email..."
                                className="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-10 pr-3 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-100"
                            />
                        </div>
                        <div className="flex gap-2">
                            <button type="submit" className="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-indigo-700">
                                Cari
                            </button>
                            {search && (
                                <Link href={listUrl} className="inline-flex items-center justify-center rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                                    Hapus
                                </Link>
                            )}
                        </div>
                    </form>
                    {search && <p className="mt-2 text-xs text-slate-500">Hasil pencarian untuk “{search}” · {messages.total} email</p>}
                </div>

                {messages.data.length === 0 ? (
                    <div className="px-6 py-16 text-center">
                        <span className="mx-auto grid size-14 place-items-center rounded-2xl bg-slate-100 text-slate-400">
                            <Icon name={search ? 'search' : 'inbox'} className="size-6" />
                        </span>
                        <h3 className="mt-4 text-sm font-bold text-slate-800">
                            {search ? 'Email tidak ditemukan' : isArchived ? 'Arsip masih kosong' : isSpam ? 'Tidak ada email spam' : 'Inbox masih kosong'}
                        </h3>
                        <p className="mt-1 text-sm text-slate-500">
                            {search ? 'Coba kata kunci lain atau periksa ejaan pencarian.' : isArchived ? 'Email yang diarsipkan akan muncul di sini.' : isSpam ? 'Pesan spam akan muncul di sini.' : 'Email baru akan muncul di sini.'}
                        </p>
                    </div>
                ) : (
                    <>
                        <div className="divide-y divide-slate-100">
                            {messages.data.map((message) => (
                                <MessageRow key={message.id} message={message} isArchived={isArchived} />
                            ))}
                        </div>
                        {(messages.prev_page_url || messages.next_page_url) && (
                            <nav className="flex items-center justify-between border-t border-slate-100 px-6 py-4 text-sm">
                                {messages.prev_page_url ? (
                                    <Link href={messages.prev_page_url} preserveScroll className="font-semibold text-indigo-700 hover:text-indigo-900">
                                        ← Sebelumnya
                                    </Link>
                                ) : (
                                    <span />
                                )}
                                <span className="text-xs text-slate-400">
                                    Halaman {messages.current_page} dari {messages.last_page}
                                </span>
                                {messages.next_page_url ? (
                                    <Link href={messages.next_page_url} preserveScroll className="font-semibold text-indigo-700 hover:text-indigo-900">
                                        Berikutnya →
                                    </Link>
                                ) : (
                                    <span />
                                )}
                            </nav>
                        )}
                    </>
                )}
            </div>

            <div className="mt-5 flex items-start gap-3 rounded-xl border border-indigo-100 bg-indigo-50/70 p-4">
                <span className="mt-0.5 text-indigo-600">ⓘ</span>
                <p className="text-xs leading-5 text-indigo-800/80">
                    <strong className="font-bold text-indigo-900">Privasi inbox:</strong> daftar dan isi pesan ini hanya dapat diakses oleh akun{' '}
                    {auth.user.email}.
                </p>
            </div>
        </AppLayout>
    );
}
