import { useEffect } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import AppLayout from '../../Components/AppLayout';
import Avatar from '../../Components/Avatar';
import Icon from '../../Components/Icon';
import { useToast } from '../../Components/Toast';

export default function Show({ message }) {
    const { auth, errors } = usePage().props;
    const toast = useToast();
    const errorMessage = errors?.message;

    useEffect(() => {
        toast.error(errorMessage);
    }, [errorMessage, toast]);

    const isLiveMailbox = auth.user.isLiveMailbox;
    const isSpam = message.is_spam;

    return (
        <AppLayout title={message.subject}>
            <div className="mx-auto max-w-4xl">
                <Link href="/inbox" className="mb-5 inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-indigo-700">
                    <Icon name="chevronLeft" />
                    Kembali ke inbox
                </Link>

                {!isLiveMailbox && (
                    <div className="mb-5 flex items-start gap-3 rounded-xl border border-amber-100 bg-amber-50/70 px-4 py-3">
                        <Icon name="info" className="mt-0.5 size-4 shrink-0 text-amber-600" />
                        <p className="text-xs leading-5 text-amber-900/80">Tampilan ini berisi data demo lokal. Email asli dari hosting belum diambil.</p>
                    </div>
                )}

                <article className="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                    <header className="border-b border-slate-100 px-5 py-6 sm:px-7">
                        <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                            <div className="min-w-0">
                                <div className="mb-3 flex flex-wrap items-center gap-2">
                                    <span
                                        className={`inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-bold ${
                                            isLiveMailbox ? 'bg-emerald-50 text-emerald-700' : 'bg-indigo-50 text-indigo-700'
                                        }`}
                                    >
                                        <span className={`size-1.5 rounded-full ${isLiveMailbox ? 'bg-emerald-500' : 'bg-indigo-500'}`} />
                                        {isLiveMailbox ? 'Pesan masuk' : 'Email demo'}
                                    </span>
                                    {isSpam && (
                                        <span className="inline-flex items-center rounded-full bg-rose-100 px-3 py-1 text-xs font-bold text-rose-700">
                                            Terdeteksi spam
                                        </span>
                                    )}
                                </div>
                                <h1 className="break-words font-display text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-3xl">
                                    {message.subject}
                                </h1>
                            </div>
                            <button
                                type="button"
                                onClick={() => router.patch(`/inbox/${message.id}/unread`)}
                                className="inline-flex shrink-0 items-center gap-2 self-start rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
                            >
                                <Icon name="mail" className="size-3.5" />
                                Tandai belum dibaca
                            </button>
                        </div>

                        <div className="mt-5 flex items-center gap-3">
                            <Avatar name={message.from_name} src={message.avatar_url} highlighted className="size-11 text-sm" />
                            <div className="min-w-0 flex-1">
                                <p className="truncate text-sm font-bold text-slate-900">
                                    {message.from_name} <span className="font-normal text-slate-500">&lt;{message.from_email}&gt;</span>
                                </p>
                                <p className="truncate text-xs text-slate-500">Kepada {auth.user.email}</p>
                            </div>
                            <time dateTime={message.received_iso} className="shrink-0 text-xs text-slate-400">
                                {message.received_at}
                            </time>
                        </div>
                    </header>

                    {message.otp_code && (
                        <div className="flex flex-col gap-3 border-b border-violet-100 bg-violet-50/70 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-7">
                            <div>
                                <p className="text-[11px] font-bold uppercase tracking-[.16em] text-violet-700">Kode verifikasi</p>
                                <p className="mt-1 font-display text-2xl font-extrabold tracking-[.2em] text-slate-900">{message.otp_code}</p>
                            </div>
                            <button
                                type="button"
                                onClick={() => navigator.clipboard.writeText(message.otp_code)}
                                className="self-start rounded-xl bg-white px-4 py-2 text-sm font-bold text-violet-700 shadow-sm ring-1 ring-violet-200 transition hover:bg-violet-50 sm:self-center"
                            >
                                Salin kode
                            </button>
                        </div>
                    )}

                    {message.email_document ? (
                        <iframe
                            title="Isi email"
                            sandbox="allow-popups allow-popups-to-escape-sandbox"
                            referrerPolicy="no-referrer"
                            srcDoc={message.email_document}
                            className="h-[32rem] w-full border-0 bg-white sm:h-[40rem]"
                        />
                    ) : (
                        <div className="min-h-48 whitespace-pre-line break-words px-5 py-6 text-sm leading-7 text-slate-700 sm:px-7 sm:py-8">
                            {message.body}
                        </div>
                    )}
                </article>

                <div className="mt-5 flex items-start gap-3 rounded-xl border border-indigo-100 bg-indigo-50/70 p-4">
                    <span className="mt-0.5 text-indigo-600">ⓘ</span>
                    <p className="text-xs leading-5 text-indigo-800/80">
                        <strong className="font-bold text-indigo-900">Privasi inbox:</strong> daftar dan isi pesan ini hanya dapat diakses oleh akun{' '}
                        {auth.user.email}.
                    </p>
                </div>
            </div>
        </AppLayout>
    );
}
