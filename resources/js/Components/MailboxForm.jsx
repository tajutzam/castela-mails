import { Link, useForm } from '@inertiajs/react';
import Icon from './Icon';

const inputClass =
    'w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-100 read-only:bg-slate-50';

export default function MailboxForm({ action, method, mailbox = null, submitLabel, cpanelEnabled = false, emailDomain = 'your-domain.com' }) {
    const isEditing = mailbox !== null;
    const isProviderLocked = mailbox?.google_connected || mailbox?.is_live;

    const { data, setData, submit, processing, errors, reset } = useForm({
        provider: mailbox?.provider ?? 'cpanel',
        name: mailbox?.name ?? '',
        email: mailbox?.email ?? '',
        password: '',
        password_confirmation: '',
    });

    const handleSubmit = (event) => {
        event.preventDefault();
        submit(method, action, {
            onError: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <form onSubmit={handleSubmit} className="space-y-6">
            <div className="grid gap-5 sm:grid-cols-2">
                {!isEditing && (
                    <div className="sm:col-span-2">
                        <label htmlFor="provider" className="mb-2 block text-sm font-semibold text-slate-700">
                            Jenis mailbox
                        </label>
                        <select
                            id="provider"
                            name="provider"
                            value={data.provider}
                            onChange={(event) => setData('provider', event.target.value)}
                            required
                            className={inputClass}
                        >
                            <option value="cpanel">{cpanelEnabled ? 'cPanel' : 'Demo lokal'} — mailbox {emailDomain}</option>
                            <option value="google">Google — akun Gmail milik pengguna</option>
                        </select>
                        {errors.provider && <p className="mt-2 text-xs text-rose-600">{errors.provider}</p>}
                        <p className="mt-1.5 text-xs text-slate-400">
                            Google akan didaftarkan terlebih dahulu. Pemiliknya menghubungkan akun melalui OAuth resmi dari halaman masuk.
                        </p>
                    </div>
                )}

                <div className="sm:col-span-2">
                    <label htmlFor="name" className="mb-2 block text-sm font-semibold text-slate-700">
                        Nama mailbox
                    </label>
                    <input
                        id="name"
                        name="name"
                        value={data.name}
                        onChange={(event) => setData('name', event.target.value)}
                        required
                        maxLength={255}
                        placeholder="contoh: Tim Support"
                        className={inputClass}
                    />
                    {errors.name && <p className="mt-2 text-xs text-rose-600">{errors.name}</p>}
                </div>

                <div className="sm:col-span-2">
                    <label htmlFor="email" className="mb-2 block text-sm font-semibold text-slate-700">
                        Alamat mailbox
                    </label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value={data.email}
                        onChange={(event) => setData('email', event.target.value)}
                        required
                        maxLength={255}
                        readOnly={isProviderLocked}
                        placeholder={data.provider === 'cpanel' ? `nama@${emailDomain}` : 'nama@gmail.com'}
                        className={inputClass}
                    />
                    {errors.email && <p className="mt-2 text-xs text-rose-600">{errors.email}</p>}
                    <p className="mt-1.5 text-xs text-slate-400">
                        {isProviderLocked
                            ? 'Alamat mailbox yang sudah aktif atau terhubung tidak dapat diubah.'
                            : data.provider === 'cpanel'
                              ? 'Alamat ini akan dibuat pada domain cPanel yang dikonfigurasi.'
                              : 'Masukkan alamat Gmail yang akan dihubungkan oleh pemilik akun.'}
                    </p>
                </div>

                {data.provider !== 'google' && (
                    <>
                        <div>
                            <label htmlFor="password" className="mb-2 block text-sm font-semibold text-slate-700">
                                Password login aplikasi{isEditing ? ' (opsional)' : ''}
                            </label>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                value={data.password}
                                onChange={(event) => setData('password', event.target.value)}
                                required={!isEditing}
                                minLength={12}
                                autoComplete="new-password"
                                placeholder="Minimal 12 karakter"
                                className={inputClass}
                            />
                            {errors.password && <p className="mt-2 text-xs text-rose-600">{errors.password}</p>}
                        </div>

                        <div>
                            <label htmlFor="password_confirmation" className="mb-2 block text-sm font-semibold text-slate-700">
                                Konfirmasi password aplikasi
                            </label>
                            <input
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                value={data.password_confirmation}
                                onChange={(event) => setData('password_confirmation', event.target.value)}
                                required={!isEditing}
                                minLength={12}
                                autoComplete="new-password"
                                placeholder="Ulangi password aplikasi"
                                className={inputClass}
                            />
                        </div>
                    </>
                )}
            </div>

            <div className="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-between">
                <Link
                    href="/admin/mailboxes"
                    className="inline-flex items-center justify-center rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                >
                    Batal
                </Link>
                <button
                    type="submit"
                    disabled={processing}
                    className="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-indigo-200 transition hover:bg-indigo-700 disabled:opacity-60"
                >
                    {submitLabel}
                    <Icon name="arrowRight" />
                </button>
            </div>
        </form>
    );
}
