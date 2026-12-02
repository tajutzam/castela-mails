import { useEffect, useState } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import AppLayout from '../../../Components/AppLayout';
import Icon from '../../../Components/Icon';
import { useToast } from '../../../Components/Toast';

const actionClass = 'rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-200';

function MagicLinkDurationForm({ mailbox }) {
    const { errors } = usePage().props;
    const [duration, setDuration] = useState(10);
    const [unit, setUnit] = useState('minutes');

    const submit = (event) => {
        event.preventDefault();
        router.post(`/admin/mailboxes/${mailbox.id}/magic-link`, { duration, unit }, { preserveScroll: true });
    };

    return (
        <form onSubmit={submit} className="flex w-full flex-wrap items-center justify-end gap-2 rounded-xl border border-indigo-100 bg-indigo-50/60 p-3">
            <span className="text-xs font-semibold text-slate-600">Berlaku selama</span>
            <input
                type="number"
                min="1"
                value={duration}
                onChange={(event) => setDuration(event.target.value)}
                required
                className="w-20 rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs text-slate-800 outline-none focus:border-indigo-400"
            />
            <select
                value={unit}
                onChange={(event) => setUnit(event.target.value)}
                className="rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs text-slate-800 outline-none focus:border-indigo-400"
            >
                <option value="minutes">Menit</option>
                <option value="hours">Jam</option>
                <option value="days">Hari</option>
            </select>
            <button type="submit" className="rounded-lg bg-indigo-600 px-3 py-2 text-xs font-bold text-white transition hover:bg-indigo-700">
                Buat link
            </button>
            {errors.duration && <p className="w-full text-right text-xs font-semibold text-rose-600">{errors.duration}</p>}
        </form>
    );
}

export default function Index({ mailboxes, totalMessages, cpanelEnabled, emailDomain }) {
    const [magicLinkMailboxId, setMagicLinkMailboxId] = useState(null);
    const { errors } = usePage().props;
    const errorMessage = errors ? Object.values(errors)[0] : null;
    const toast = useToast();

    useEffect(() => {
        toast.error(errorMessage);
    }, [errorMessage, toast]);

    const deleteMailbox = (mailbox) => {
        if (confirm('Hapus mailbox ini beserta semua pesan demonya?')) {
            router.delete(`/admin/mailboxes/${mailbox.id}`);
        }
    };

    return (
        <AppLayout title="Mailboxes">
            <div className="mb-8 flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
                <div>
                    <div className="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-[.16em] text-indigo-600">
                        <span className="size-2 rounded-full bg-indigo-500" />
                        Administration
                    </div>
                    <h1 className="font-display text-3xl font-extrabold tracking-tight text-slate-900">Mailboxes</h1>
                    <p className="mt-2 text-sm text-slate-500">Kelola akun email dan akses kotak masuk untuk tim kamu.</p>
                </div>
                <div className="flex flex-wrap items-center gap-2.5">
                    {cpanelEnabled && (
                        <button
                            type="button"
                            onClick={() => router.post('/admin/mailboxes/sync-cpanel')}
                            className="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-slate-100 px-4 py-3 text-sm font-bold text-slate-700 transition hover:bg-slate-200"
                        >
                            <Icon name="refresh" />
                            Sync dari cPanel
                        </button>
                    )}
                    <Link
                        href="/admin/mailboxes/create"
                        className="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-800 px-4 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-slate-700"
                    >
                        <Icon name="plus" />
                        Tambah mailbox
                    </Link>
                </div>
            </div>


            <div className="mb-6 grid gap-4 sm:grid-cols-3">
                <div className="rounded-2xl border border-slate-200 bg-white p-5">
                    <div className="flex items-center justify-between">
                        <span className="text-sm font-medium text-slate-500">Total mailbox</span>
                        <span className="grid size-9 place-items-center rounded-xl bg-indigo-50 text-indigo-600">
                            <Icon name="inbox" />
                        </span>
                    </div>
                    <p className="mt-4 font-display text-3xl font-extrabold text-slate-900">{mailboxes.total}</p>
                    <p className="mt-1 text-xs text-slate-400">Akun email terdaftar</p>
                </div>
                <div className="rounded-2xl border border-slate-200 bg-white p-5">
                    <div className="flex items-center justify-between">
                        <span className="text-sm font-medium text-slate-500">Total pesan</span>
                        <span className="grid size-9 place-items-center rounded-xl bg-sky-50 text-sky-600">
                            <Icon name="mail" />
                        </span>
                    </div>
                    <p className="mt-4 font-display text-3xl font-extrabold text-slate-900">{totalMessages}</p>
                    <p className="mt-1 text-xs text-slate-400">Pesan di seluruh inbox</p>
                </div>
                <div
                    className={`rounded-2xl border p-5 ${cpanelEnabled ? 'border-emerald-100 bg-emerald-50/70' : 'border-amber-100 bg-amber-50/70'}`}
                >
                    <div className="flex items-center justify-between">
                        <span className={`text-sm font-medium ${cpanelEnabled ? 'text-emerald-800' : 'text-amber-800'}`}>Provisioning mailbox</span>
                        <span className={`grid size-9 place-items-center rounded-xl bg-white ${cpanelEnabled ? 'text-emerald-600' : 'text-amber-600'}`}>
                            <Icon name="checkCircle" />
                        </span>
                    </div>
                    <p className={`mt-4 font-display text-lg font-extrabold ${cpanelEnabled ? 'text-emerald-900' : 'text-amber-900'}`}>
                        {cpanelEnabled ? 'cPanel API aktif' : 'Demo lokal'}
                    </p>
                    <p className={`mt-1 text-xs ${cpanelEnabled ? 'text-emerald-800/70' : 'text-amber-800/70'}`}>
                        {cpanelEnabled ? emailDomain : 'Aktifkan cPanel untuk live'}
                    </p>
                </div>
            </div>

            <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                <div className="flex flex-col gap-2 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div>
                        <h2 className="text-sm font-bold text-slate-800">Semua akun</h2>
                        <p className="mt-1 text-xs text-slate-400">Setiap mailbox hanya dapat melihat inbox miliknya.</p>
                    </div>
                    <span className="inline-flex w-fit items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700">
                        <span className="size-1.5 rounded-full bg-emerald-500" />
                        Semua aktif
                    </span>
                </div>

                {mailboxes.data.length === 0 ? (
                    <div className="px-6 py-16 text-center">
                        <span className="mx-auto grid size-14 place-items-center rounded-2xl bg-slate-100 text-slate-400">
                            <Icon name="inbox" className="size-6" />
                        </span>
                        <h3 className="mt-4 text-sm font-bold text-slate-800">Belum ada mailbox</h3>
                        <p className="mt-1 text-sm text-slate-500">Tambahkan akun email pertama atau tarik akun yang sudah ada dari cPanel.</p>
                        <div className="mt-5 flex flex-wrap items-center justify-center gap-2.5">
                            {cpanelEnabled && (
                                <button
                                    type="button"
                                    onClick={() => router.post('/admin/mailboxes/sync-cpanel')}
                                    className="inline-flex rounded-xl border border-slate-200 bg-slate-100 px-4 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-200"
                                >
                                    Sync dari cPanel
                                </button>
                            )}
                            <Link
                                href="/admin/mailboxes/create"
                                className="inline-flex rounded-xl bg-slate-800 px-4 py-2.5 text-sm font-bold text-white hover:bg-slate-700"
                            >
                                Tambah mailbox
                            </Link>
                        </div>
                    </div>
                ) : (
                    <>
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[720px] text-left">
                                <thead className="bg-slate-50/80 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                    <tr>
                                        <th className="px-6 py-3.5">Akun</th>
                                        <th className="px-6 py-3.5">Pesan</th>
                                        <th className="px-6 py-3.5">Status</th>
                                        <th className="px-6 py-3.5">Dibuat</th>
                                        <th className="px-6 py-3.5 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {mailboxes.data.map((mailbox) => (
                                        <tr key={mailbox.id} className="transition hover:bg-slate-50/70">
                                            <td className="px-6 py-4">
                                                <div className="flex items-center gap-3">
                                                    <span className="grid size-10 place-items-center rounded-xl bg-gradient-to-br from-indigo-100 to-violet-100 text-sm font-bold text-indigo-700">
                                                        {mailbox.name.charAt(0).toUpperCase()}
                                                    </span>
                                                    <span>
                                                        <span className="block text-sm font-bold text-slate-800">{mailbox.name}</span>
                                                        <span className="mt-0.5 block text-xs text-slate-500">{mailbox.email}</span>
                                                    </span>
                                                </div>
                                            </td>
                                            <td className="px-6 py-4">
                                                <span className="text-sm font-semibold text-slate-700">{mailbox.message_count}</span>
                                                <span className="ml-1.5 text-xs text-slate-400">({mailbox.unread_count} belum dibaca)</span>
                                            </td>
                                            <td className="px-6 py-4">
                                                <span
                                                    className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ${
                                                        mailbox.provider === 'google'
                                                        ? mailbox.google_connected
                                                            ? 'bg-emerald-50 text-emerald-700'
                                                            : 'bg-sky-50 text-sky-700'
                                                        : mailbox.is_live
                                                          ? 'bg-emerald-50 text-emerald-700'
                                                          : 'bg-amber-50 text-amber-800'
                                                    }`}
                                                >
                                                    <span className={`size-1.5 rounded-full ${mailbox.provider === 'google' ? (mailbox.google_connected ? 'bg-emerald-500' : 'bg-sky-500') : mailbox.is_live ? 'bg-emerald-500' : 'bg-amber-500'}`} />
                                                    {mailbox.provider === 'google'
                                                        ? mailbox.google_connected ? 'Google terhubung' : 'Menunggu koneksi Google'
                                                        : mailbox.is_live ? 'Live cPanel' : 'Demo lokal'}
                                                </span>
                                            </td>
                                            <td className="px-6 py-4 text-xs text-slate-500">{mailbox.created_at}</td>
                                            <td className="px-6 py-4">
                                                <div className="flex flex-wrap items-center justify-end gap-2">
                                                    {mailbox.provider === 'google' && (
                                                        <a
                                                            href={`/admin/mailboxes/${mailbox.id}/google-login`}
                                                            className={actionClass}
                                                        >
                                                            Login dengan Google
                                                        </a>
                                                    )}
                                                    {mailbox.is_live && mailbox.provider === 'cpanel' && (
                                                        <button
                                                            type="button"
                                                            onClick={() => router.post(`/admin/mailboxes/${mailbox.id}/sync-inbox`)}
                                                            className={actionClass}
                                                        >
                                                            Sync Inbox
                                                        </button>
                                                    )}
                                                    <button
                                                        type="button"
                                                        onClick={() => setMagicLinkMailboxId(magicLinkMailboxId === mailbox.id ? null : mailbox.id)}
                                                        className={actionClass}
                                                    >
                                                        {mailbox.has_magic_link ? 'Link aktif' : 'Buat link'}
                                                    </button>
                                                    {mailbox.has_magic_link && (
                                                        <button
                                                            type="button"
                                                            onClick={() => router.delete(`/admin/mailboxes/${mailbox.id}/magic-link`)}
                                                            className={actionClass}
                                                        >
                                                            Cabut link
                                                        </button>
                                                    )}
                                                    {magicLinkMailboxId === mailbox.id && <MagicLinkDurationForm mailbox={mailbox} />}
<Link href={`/admin/mailboxes/${mailbox.id}/edit`} className={actionClass}>
                                                        Edit
                                                    </Link>
                                                    <button type="button" onClick={() => deleteMailbox(mailbox)} className={actionClass}>
                                                        Hapus
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                        {(mailboxes.prev_page_url || mailboxes.next_page_url) && (
                            <nav className="flex items-center justify-between border-t border-slate-100 px-6 py-4 text-sm">
                                {mailboxes.prev_page_url ? (
                                    <Link href={mailboxes.prev_page_url} className="font-semibold text-indigo-700 hover:text-indigo-900">
                                        ← Sebelumnya
                                    </Link>
                                ) : (
                                    <span />
                                )}
                                <span className="text-xs text-slate-400">
                                    Halaman {mailboxes.current_page} dari {mailboxes.last_page}
                                </span>
                                {mailboxes.next_page_url ? (
                                    <Link href={mailboxes.next_page_url} className="font-semibold text-indigo-700 hover:text-indigo-900">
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
                    <strong className="font-bold text-indigo-900">Info Sinkronisasi:</strong>{' '}
                    {cpanelEnabled
                        ? 'Gunakan tombol "Sync dari cPanel" untuk mengimpor akun email lama dari cPanel, lalu tombol "Sync Inbox" agar pesan masuk dapat ditarik.'
                        : 'Mode lokal aktif. Aktifkan konfigurasi cPanel di .env untuk provisioning dan sinkronisasi live.'}
                </p>
            </div>
        </AppLayout>
    );
}
