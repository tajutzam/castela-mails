import { useEffect, useState } from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
import Icon from './Icon';
import SyncProgressModal from './SyncProgressModal';

const SIDEBAR_STORAGE_KEY = 'castela-sidebar-collapsed';

const navigationClass = (isActive, isCollapsed) =>
    `flex shrink-0 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold ${
        isActive ? 'bg-indigo-50 text-indigo-700' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800'
    } ${isCollapsed ? 'lg:justify-center lg:px-0' : ''}`;

const labelClass = (isCollapsed) => (isCollapsed ? 'lg:hidden' : '');

function Brand({ isCollapsed = false }) {
    return (
        <Link href="/" className="inline-flex items-center gap-3">
            <span className="grid size-10 shrink-0 place-items-center rounded-2xl bg-indigo-600 text-white shadow-lg shadow-indigo-200/70">
                <Icon name="mail" className="size-5" />
            </span>
            <span className={labelClass(isCollapsed)}>
                <span className="block font-display text-lg font-extrabold tracking-tight text-slate-900">
                    castela<span className="text-indigo-600">.</span>
                </span>
                <span className="block text-[11px] font-semibold uppercase tracking-[.16em] text-slate-400">Mail workspace</span>
            </span>
        </Link>
    );
}

function SidebarLink({ href, icon, label, count, isActive, isCollapsed }) {
    return (
        <Link
            href={href}
            title={count === undefined ? label : `${label} (${count})`}
            className={`${navigationClass(isActive, isCollapsed)} ${isCollapsed ? 'relative' : ''}`}
        >
            <Icon name={icon} />
            <span className={`min-w-0 flex-1 items-center justify-between gap-2 ${isCollapsed ? 'hidden lg:flex' : 'flex'}`}>
                <span>{label}</span>
                {count !== undefined && (
                    <span className="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold tabular-nums text-slate-500">{count}</span>
                )}
            </span>
            {count !== undefined && isCollapsed && (
                <span className="absolute -right-1 -top-1 hidden min-w-4 rounded-full bg-indigo-100 px-1 text-center text-[9px] font-bold tabular-nums text-indigo-700 lg:block">
                    {count}
                </span>
            )}
        </Link>
    );
}

function Sidebar({ user, mailboxCounts, url, isCollapsed, isMobileOpen, onCloseMobile }) {
    const isInboxActive = url === '/inbox' || url.startsWith('/inbox/');

    return (
        <aside
            className={`fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] shrink-0 flex-col border-r border-slate-200 bg-white transition-[transform,width] duration-300 ease-out ${
                isMobileOpen ? 'translate-x-0' : '-translate-x-full'
            } lg:sticky lg:top-0 lg:z-auto lg:h-screen lg:translate-x-0 ${isCollapsed ? 'lg:w-20' : 'lg:w-72'}`}
        >
            <div className={`flex items-center justify-between px-6 py-6 ${isCollapsed ? 'lg:justify-center lg:px-3' : ''}`}>
                <Brand isCollapsed={isCollapsed} />
                <button
                    type="button"
                    onClick={onCloseMobile}
                    className="grid size-9 shrink-0 place-items-center rounded-xl text-slate-500 hover:bg-slate-100 lg:hidden"
                    aria-label="Tutup sidebar"
                >
                    <Icon name="close" className="size-5" />
                </button>
            </div>

            <div className={`mx-4 mt-3 rounded-2xl border border-slate-100 bg-slate-50 p-3.5 ${isCollapsed ? 'lg:mx-2 lg:p-2' : ''}`}>
                <div className={`flex items-center gap-3 ${isCollapsed ? 'lg:justify-center' : ''}`}>
                    <span className="grid size-9 shrink-0 place-items-center rounded-xl bg-indigo-100 text-xs font-bold text-indigo-700">
                        {user.name.charAt(0).toUpperCase()}
                    </span>
                    <span className={`min-w-0 ${labelClass(isCollapsed)}`}>
                        <span className="block truncate text-sm font-bold text-slate-800">{user.name}</span>
                        <span className="block truncate text-xs text-slate-500">{user.email}</span>
                    </span>
                </div>
                {user.isAdmin && (
                    <span
                        className={`mt-3 inline-flex rounded-full bg-indigo-100 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-indigo-700 ${labelClass(isCollapsed)}`}
                    >
                        Administrator
                    </span>
                )}
            </div>

            <nav className="flex flex-col gap-1 overflow-y-auto px-4 py-5" aria-label="Navigasi utama">
                {user.isAdmin && (
                    <>
                        <span
                            className={`px-3 pb-2 text-[10px] font-bold uppercase tracking-[.16em] text-slate-400 ${labelClass(isCollapsed)}`}
                        >
                            Workspace
                        </span>
                        <SidebarLink
                            href="/admin/mailboxes"
                            icon="mail"
                            label="Mailboxes"
                            isActive={url.startsWith('/admin/mailboxes')}
                            isCollapsed={isCollapsed}
                        />
                    </>
                )}
                <SidebarLink href="/dashboard" icon="dashboard" label="Dashboard" isActive={url === '/dashboard'} isCollapsed={isCollapsed} />
                <SidebarLink href="/inbox" icon="inbox" label="Inbox" count={mailboxCounts?.inbox} isActive={isInboxActive} isCollapsed={isCollapsed} />
                <SidebarLink href="/spam" icon="spam" label="Spam" count={mailboxCounts?.spam} isActive={url === '/spam'} isCollapsed={isCollapsed} />
                <SidebarLink href="/archive" icon="archive" label="Arsip" count={mailboxCounts?.archive} isActive={url === '/archive'} isCollapsed={isCollapsed} />
            </nav>

            <div className="mt-auto space-y-3 p-4">
                <div className={`rounded-2xl border border-indigo-100 bg-indigo-50/70 p-4 ${labelClass(isCollapsed)}`}>
                    <p className="mt-1.5 text-[11px] leading-relaxed text-indigo-700/75">
                        Kamu masuk sebagai <span className="font-semibold">{user.name}</span> ({user.email}).
                    </p>
                </div>
                <Link
                    href="/logout"
                    method="post"
                    as="button"
                    title="Keluar"
                    className={`flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-500 transition hover:bg-rose-50 hover:text-rose-600 ${
                        isCollapsed ? 'lg:justify-center lg:px-0' : ''
                    }`}
                >
                    <Icon name="logout" />
                    <span className={labelClass(isCollapsed)}>Keluar</span>
                </Link>
            </div>
        </aside>
    );
}

function MagicLoginBanner({ expiresAt }) {
    if (!expiresAt) {
        return null;
    }

    return (
        <div className="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            Kamu masuk lewat link login. Link ini masih bisa dipakai untuk login sampai {expiresAt}.
        </div>
    );
}

export default function AppLayout({ title, children }) {
    const { auth, mailboxCounts, magicLoginExpiresAt, syncOnLogin } = usePage().props;
    const currentUrl = usePage().url.split('?')[0];
    const [isSidebarCollapsed, setIsSidebarCollapsed] = useState(
        () => typeof window !== 'undefined' && window.localStorage.getItem(SIDEBAR_STORAGE_KEY) === 'true',
    );
    const [isMobileSidebarOpen, setIsMobileSidebarOpen] = useState(false);
    const today = new Date().toLocaleDateString('id-ID', { weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' });

    useEffect(() => {
        window.localStorage.setItem(SIDEBAR_STORAGE_KEY, String(isSidebarCollapsed));
    }, [isSidebarCollapsed]);

    useEffect(() => {
        setIsMobileSidebarOpen(false);
    }, [currentUrl]);

    useEffect(() => {
        const handleEscape = (event) => {
            if (event.key === 'Escape') {
                setIsMobileSidebarOpen(false);
            }
        };

        document.addEventListener('keydown', handleEscape);

        return () => document.removeEventListener('keydown', handleEscape);
    }, []);

    return (
        <>
            <Head title={title} />

            <div className="flex min-h-screen flex-col lg:flex-row">
                {auth.user ? (
                    <>
                        {isMobileSidebarOpen && (
                            <button
                                type="button"
                                className="fixed inset-0 z-40 bg-slate-900/40 lg:hidden"
                                onClick={() => setIsMobileSidebarOpen(false)}
                                aria-label="Tutup sidebar"
                            />
                        )}
                        <Sidebar
                            user={auth.user}
                            mailboxCounts={mailboxCounts}
                            url={currentUrl}
                            isCollapsed={isSidebarCollapsed}
                            isMobileOpen={isMobileSidebarOpen}
                            onCloseMobile={() => setIsMobileSidebarOpen(false)}
                        />
                    </>
                ) : null}

                <main className="min-w-0 flex-1">
                    {!auth.user && (
                        <div className="border-b border-slate-200 bg-white px-5 py-4 sm:px-8 lg:px-10">
                            <Brand />
                        </div>
                    )}

                    {auth.user && (
                        <header className="flex items-center justify-between gap-4 border-b border-slate-200/80 bg-white/80 px-5 py-3.5 sm:px-8 lg:px-10">
                            <div className="flex min-w-0 items-center gap-3">
                                <button
                                    type="button"
                                    onClick={() => setIsMobileSidebarOpen(true)}
                                    className="grid size-10 shrink-0 place-items-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-50 lg:hidden"
                                    aria-label="Buka sidebar"
                                    aria-expanded={isMobileSidebarOpen}
                                >
                                    <Icon name="menu" className="size-5" />
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setIsSidebarCollapsed((collapsed) => !collapsed)}
                                    className="hidden size-10 shrink-0 place-items-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-50 lg:grid"
                                    aria-label={isSidebarCollapsed ? 'Buka sidebar' : 'Ciutkan sidebar'}
                                    title={isSidebarCollapsed ? 'Buka sidebar' : 'Ciutkan sidebar'}
                                    aria-expanded={!isSidebarCollapsed}
                                >
                                    <Icon name="panelLeft" className="size-5" />
                                </button>
                                <div className="min-w-0">
                                    <p className="truncate text-xs font-medium text-slate-400">{today}</p>
                                    <p className="mt-0.5 truncate text-sm font-bold text-slate-700">
                                        {auth.user.isAdmin ? 'Admin workspace' : auth.user.email}
                                    </p>
                                </div>
                            </div>
                            <div className="flex shrink-0 items-center gap-3">
                                <span className="hidden items-center gap-2 rounded-full border border-emerald-100 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 sm:flex">
                                    <span className="size-1.5 rounded-full bg-emerald-500" />
                                    {auth.user.isAdmin ? 'Administrator' : 'Pengguna'}
                                </span>
                                <span className="grid size-9 place-items-center rounded-full bg-indigo-100 text-xs font-bold text-indigo-700">
                                    {auth.user.name.charAt(0).toUpperCase()}
                                </span>
                            </div>
                        </header>
                    )}

                    <div className="mx-auto w-full max-w-[1440px] p-5 sm:p-8 lg:px-10 lg:py-9">
                        <MagicLoginBanner expiresAt={magicLoginExpiresAt} />
                        {children}
                    </div>
                </main>

                {syncOnLogin && <SyncProgressModal provider={auth.user.mailboxProvider} />}
            </div>
        </>
    );
}
