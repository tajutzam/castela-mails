import { useForm, usePage } from '@inertiajs/react';
import AppLayout from '../../Components/AppLayout';
import Icon from '../../Components/Icon';

const features = [
    { title: 'Inbox rapi', icon: 'inbox', tone: 'bg-violet-50 text-violet-600' },
    { title: 'Privat', icon: 'shield', tone: 'bg-emerald-50 text-emerald-600' },
    { title: 'Selalu siap', icon: 'clock', tone: 'bg-amber-50 text-amber-600' },
];

export default function Login() {
    const { props } = usePage();
    const { data, setData, post, processing, errors, setError, clearErrors } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    const submit = (event) => {
        event.preventDefault();
        post('/login', { onFinish: () => setData('password', '') });
    };

    const startGoogleLogin = (event) => {
        const emailInput = document.getElementById('email');

        if (!data.email.trim()) {
            event.preventDefault();
            setError('email', 'Masukkan alamat email yang didaftarkan sebelum melanjutkan dengan Google.');
            emailInput?.focus();

            return;
        }

        if (emailInput && !emailInput.checkValidity()) {
            event.preventDefault();
            emailInput.reportValidity();
        }
    };

    const emailError = errors.email ?? props.errors?.email;

    return (
        <AppLayout title="Masuk">
            <div className="grid min-h-[calc(100vh-10rem)] items-center gap-10 lg:grid-cols-[1fr_440px] lg:gap-16">
                <section className="mx-auto w-full max-w-xl py-8 lg:py-0">
                    <div className="mb-8 inline-flex items-center gap-2 rounded-full border border-indigo-100 bg-indigo-50 px-3 py-1.5 text-xs font-bold text-indigo-700">
                        <span className="size-2 rounded-full bg-indigo-500" />
                        MAIL, MADE SIMPLE
                    </div>
                    <h1 className="font-display text-4xl font-extrabold leading-[1.12] tracking-tight text-slate-900 sm:text-5xl">
                        Semua pesan,
                        <br />
                        <span className="text-indigo-600">satu tempat.</span>
                    </h1>
                    <p className="mt-5 max-w-md text-base leading-7 text-slate-500">
                        Ruang kerja email yang tenang dan rapi. Masuk untuk membuka kotak masuk kamu.
                    </p>

                    <div className="mt-10 grid max-w-md grid-cols-3 gap-3">
                        {features.map((feature) => (
                            <div key={feature.title} className="rounded-2xl border border-slate-200 bg-white p-4">
                                <div className={`mb-3 grid size-9 place-items-center rounded-xl ${feature.tone}`}>
                                    <Icon name={feature.icon} />
                                </div>
                                <p className="text-xs font-bold text-slate-800">{feature.title}</p>
                            </div>
                        ))}
                    </div>
                </section>

                <section className="mx-auto w-full max-w-md rounded-[28px] border border-slate-200 bg-white p-6 shadow-xl shadow-slate-200/50 sm:p-9">
                    <div className="mb-8">
                        <h2 className="font-display text-2xl font-extrabold tracking-tight text-slate-900">Selamat datang 👋</h2>
                        <p className="mt-2 text-sm text-slate-500">Masukkan detail akun untuk melanjutkan.</p>
                    </div>

                    <form onSubmit={submit} className="space-y-5">
                        <div>
                            <label htmlFor="email" className="mb-2 block text-sm font-semibold text-slate-700">
                                Alamat email
                            </label>
                            <div className="relative">
                                <Icon name="mail" className="pointer-events-none absolute left-4 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                                <input
                                    id="email"
                                    name="email"
                                    type="email"
                                    value={data.email}
                                    onChange={(event) => {
                                        setData('email', event.target.value);
                                        clearErrors('email');
                                    }}
                                    required
                                    autoFocus
                                    autoComplete="username"
                                    placeholder="nama@email.com"
                                    className="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm text-slate-900 outline-none transition focus:border-indigo-400 focus:ring-4 focus:ring-indigo-100"
                                />
                            </div>
                            {emailError && <p className="mt-2 text-xs font-medium text-rose-600">{emailError}</p>}
                        </div>

                        <div>
                            <label htmlFor="password" className="mb-2 block text-sm font-semibold text-slate-700">
                                Kata sandi
                            </label>
                            <div className="relative">
                                <Icon name="shield" className="pointer-events-none absolute left-4 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                                <input
                                    id="password"
                                    name="password"
                                    type="password"
                                    value={data.password}
                                    onChange={(event) => setData('password', event.target.value)}
                                    required
                                    autoComplete="current-password"
                                    placeholder="Masukkan kata sandi"
                                    className="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm text-slate-900 outline-none transition focus:border-indigo-400 focus:ring-4 focus:ring-indigo-100"
                                />
                            </div>
                        </div>

                        <label className="flex items-center gap-2 text-sm text-slate-500">
                            <input
                                name="remember"
                                type="checkbox"
                                checked={data.remember}
                                onChange={(event) => setData('remember', event.target.checked)}
                                className="size-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                            />
                            Ingat saya
                        </label>

                        <button
                            type="submit"
                            disabled={processing}
                            className="flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-indigo-200 transition hover:bg-indigo-700 disabled:opacity-60"
                        >
                            Masuk ke inbox
                            <Icon name="arrowRight" />
                        </button>
                    </form>

                    <div className="my-6 flex items-center gap-3 text-xs font-medium text-slate-400">
                        <span className="h-px flex-1 bg-slate-200" />
                        ATAU
                        <span className="h-px flex-1 bg-slate-200" />
                    </div>

                    <a
                        href={`/google/login?email=${encodeURIComponent(data.email)}`}
                        onClick={startGoogleLogin}
                        className="flex w-full items-center justify-center gap-3 rounded-xl border border-slate-200 bg-white px-5 py-3.5 text-sm font-bold text-slate-700 transition hover:bg-slate-50"
                    >
                        <svg viewBox="0 0 24 24" aria-hidden="true" className="size-5">
                            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 0 1-2.2 3.32v2.77h3.57c2.08-1.92 3.27-4.74 3.27-8.1Z" />
                            <path fill="#34A853" d="M12 23c2.97 0 5.46-.99 7.28-2.65l-3.57-2.77c-.99.66-2.25 1.06-3.71 1.06-2.86 0-5.28-1.93-6.15-4.53H2.16v2.84A11 11 0 0 0 12 23Z" />
                            <path fill="#FBBC05" d="M5.85 14.11a6.6 6.6 0 0 1 0-4.22V7.05H2.16a11 11 0 0 0 0 9.9l3.69-2.84Z" />
                            <path fill="#EA4335" d="M12 5.36c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.06 14.97 1 12 1a11 11 0 0 0-9.84 6.05l3.69 2.84C6.72 7.29 9.14 5.36 12 5.36Z" />
                        </svg>
                        Masuk dengan Google
                    </a>
                    <p className="mt-3 text-center text-xs leading-5 text-slate-400">
                        Masukkan email yang didaftarkan admin terlebih dahulu. Kamu akan memilih dan menyetujui akses di halaman resmi Google.
                    </p>
                </section>
            </div>
        </AppLayout>
    );
}
