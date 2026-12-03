import { Link } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '../../../Components/AppLayout';
import Icon from '../../../Components/Icon';
import { useToast } from '../../../Components/Toast';

export default function MagicLink({ mailbox, url, expiresAt, durationLabel }) {
    const [copied, setCopied] = useState(false);
    const toast = useToast();

    const copyLink = () => {
        navigator.clipboard.writeText(url).then(() => {
            toast.success('Link login berhasil disalin.');
            setCopied(true);
            setTimeout(() => setCopied(false), 1800);
        });
    };

    return (
        <AppLayout title="Link login dibuat">
            <div className="mx-auto max-w-2xl">
                <Link href="/admin/mailboxes" className="mb-6 inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-indigo-700">
                    <Icon name="chevronLeft" />
                    Kembali ke mailbox
                </Link>

                <div className="rounded-2xl border border-slate-200 bg-white">
                    <div className="border-b border-slate-100 px-6 py-6">
                        <h1 className="font-display text-2xl font-extrabold text-slate-900">Link login siap dibagikan</h1>
                        <p className="mt-2 text-sm text-slate-500">
                            Link dibuat untuk {mailbox.name} · {mailbox.email}
                        </p>
                    </div>

                    <div className="space-y-5 p-6 sm:p-8">
                        <div className="rounded-xl border border-amber-200 bg-amber-50 p-4">
                            <p className="text-sm font-bold text-amber-900">Berlaku sampai {expiresAt}</p>
                            <p className="mt-1 text-xs leading-5 text-amber-800">
                                Link ini bisa dipakai berulang kali sampai masa berlaku {durationLabel} berakhir. Link sebelumnya untuk mailbox ini sudah dicabut. Bagikan secara
                                pribadi kepada pemilik mailbox.
                            </p>
                        </div>

                        <div>
                            <label htmlFor="magic-link" className="mb-2 block text-sm font-semibold text-slate-700">
                                Link login
                            </label>
                            <div className="flex flex-col gap-2 sm:flex-row">
                                <input
                                    id="magic-link"
                                    readOnly
                                    value={url}
                                    className="min-w-0 flex-1 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-600 outline-none"
                                />
                                <button
                                    type="button"
                                    onClick={copyLink}
                                    className="shrink-0 rounded-xl bg-indigo-600 px-4 py-3 text-sm font-bold text-white transition hover:bg-indigo-700"
                                >
                                    {copied ? 'Tersalin!' : 'Salin link'}
                                </button>
                            </div>
                        </div>

                        <p className="text-xs leading-5 text-slate-400">
                            Token tidak disimpan dalam bentuk asli di database. Jika halaman ini ditutup, buat link baru dari daftar mailbox.
                        </p>

                        <Link
                            href="/admin/mailboxes"
                            className="inline-flex rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                        >
                            Selesai
                        </Link>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
