import { Link } from '@inertiajs/react';
import AppLayout from '../../../Components/AppLayout';
import Icon from '../../../Components/Icon';
import MailboxForm from '../../../Components/MailboxForm';

export default function Create({ cpanelEnabled, emailDomain }) {
    return (
        <AppLayout title="Tambah mailbox">
            <div className="mx-auto max-w-3xl">
                <Link href="/admin/mailboxes" className="mb-6 inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-indigo-700">
                    <Icon name="chevronLeft" />
                    Kembali ke mailbox
                </Link>

                <div className="rounded-2xl border border-slate-200 bg-white">
                    <div className="flex items-center gap-3 border-b border-slate-100 px-6 py-5">
                        <span className="grid size-10 place-items-center rounded-xl bg-indigo-50 text-indigo-600">
                            <Icon name="plus" />
                        </span>
                        <div>
                            <h2 className="text-sm font-bold text-slate-800">Informasi akun</h2>
                            <p className="text-xs text-slate-400">Detail yang dipakai untuk masuk</p>
                        </div>
                    </div>
                    <div className="p-6 sm:p-8">
                        <MailboxForm action="/admin/mailboxes" method="post" submitLabel="Buat mailbox" cpanelEnabled={cpanelEnabled} emailDomain={emailDomain} />
                    </div>
                </div>

                <div className="mt-5 rounded-xl border border-indigo-100 bg-indigo-50/70 p-4 text-xs leading-5 text-indigo-900/80">
                    <strong className="font-bold">Akses akun:</strong> mailbox Google dihubungkan pemiliknya melalui OAuth resmi Google; password utama atau kode verifikasi Google tidak diminta. Mailbox cPanel tetap memakai konfigurasi server.
                </div>
            </div>
        </AppLayout>
    );
}
