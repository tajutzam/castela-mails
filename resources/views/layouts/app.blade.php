<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Castela Mail' }} · Castela</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f8f9fb] font-sans text-slate-800 antialiased">
    <div class="min-h-screen lg:flex">
        @auth
        <aside class="flex w-full shrink-0 flex-col border-b border-slate-200 bg-white lg:min-h-screen lg:w-[250px] lg:border-r lg:border-b-0">
            <a href="{{ route('home') }}" class="flex items-center gap-3 px-6 py-5">
                <span class="grid size-10 place-items-center rounded-2xl bg-indigo-600 text-white shadow-lg shadow-indigo-200/70">
                    <svg viewBox="0 0 24 24" fill="none" class="size-5" aria-hidden="true"><path d="M4 7.5 12 13l8-5.5M5.5 5h13A1.5 1.5 0 0 1 20 6.5v11a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 17.5v-11A1.5 1.5 0 0 1 5.5 5Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
                <span><span class="block font-display text-lg font-extrabold tracking-tight text-slate-900">castela<span class="text-indigo-600">.</span></span><span class="block text-[11px] font-semibold uppercase tracking-[.16em] text-slate-400">Mail workspace</span></span>
            </a>

            @auth
                <div class="mx-4 mt-3 rounded-2xl border border-slate-100 bg-slate-50 p-3.5">
                    <div class="flex items-center gap-3">
                        <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-indigo-100 text-xs font-bold text-indigo-700">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                        <span class="min-w-0"><span class="block truncate text-sm font-bold text-slate-800">{{ auth()->user()->name }}</span><span class="block truncate text-xs text-slate-500">{{ auth()->user()->email }}</span></span>
                    </div>
                    @if(auth()->user()->isAdmin())<span class="mt-3 inline-flex rounded-full bg-indigo-100 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-indigo-700">Administrator</span>@endif
                </div>
                <nav class="flex flex-row gap-1 overflow-x-auto px-4 py-5 lg:flex-col" aria-label="Navigasi utama">
                    @if(auth()->user()->isAdmin())
                        <span class="hidden px-3 pb-2 text-[10px] font-bold uppercase tracking-[.16em] text-slate-400 lg:block">Workspace</span>
                        <a href="{{ route('admin.mailboxes.index') }}" class="flex shrink-0 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold {{ request()->routeIs('admin.mailboxes.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}">
                            <svg viewBox="0 0 24 24" fill="none" class="size-[18px]" aria-hidden="true"><path d="M4 7.5A2.5 2.5 0 0 1 6.5 5h11A2.5 2.5 0 0 1 20 7.5v9a2.5 2.5 0 0 1-2.5 2.5h-11A2.5 2.5 0 0 1 4 16.5v-9Z" stroke="currentColor" stroke-width="1.7"/><path d="M4.5 14h4l1.5 2h4l1.5-2h4" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
                            Mailboxes
                        </a>
                    @else
                        <span class="hidden px-3 pb-2 text-[10px] font-bold uppercase tracking-[.16em] text-slate-400 lg:block">Email</span>
                        <a href="{{ route('inbox.dashboard') }}" class="flex shrink-0 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold {{ request()->routeIs('inbox.dashboard') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}">
                            <svg viewBox="0 0 24 24" fill="none" class="size-[18px]" aria-hidden="true"><path d="M4 4h6.5v7H4V4Zm9.5 0H20v4h-6.5V4ZM4 14h6.5v6H4v-6Zm9.5-3H20v9h-6.5v-9Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
                            Dashboard
                        </a>
                        <a href="{{ route('inbox.index') }}" class="flex shrink-0 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold {{ request()->routeIs('inbox.index', 'inbox.show') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}">
                            <svg viewBox="0 0 24 24" fill="none" class="size-[18px]" aria-hidden="true"><path d="M4 7.5 12 13l8-5.5M5.5 5h13A1.5 1.5 0 0 1 20 6.5v11a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 17.5v-11A1.5 1.5 0 0 1 5.5 5Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <span class="flex min-w-0 flex-1 items-center justify-between gap-2">Inbox<span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold tabular-nums text-slate-500">{{ $mailboxCounts['inbox'] ?? 0 }}</span></span>
                        </a>
                        <a href="{{ route('inbox.spam') }}" class="flex shrink-0 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold {{ request()->routeIs('inbox.spam') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}">
                            <svg viewBox="0 0 24 24" fill="none" class="size-[18px]" aria-hidden="true"><path d="M12 3.5 21 19H3L12 3.5Zm0 6v4.5m0 3h.01" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <span class="flex min-w-0 flex-1 items-center justify-between gap-2">Spam<span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold tabular-nums text-slate-500">{{ $mailboxCounts['spam'] ?? 0 }}</span></span>
                        </a>
                        <a href="{{ route('inbox.archive') }}" class="flex shrink-0 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold {{ request()->routeIs('inbox.archive') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}">
                            <svg viewBox="0 0 24 24" fill="none" class="size-[18px]" aria-hidden="true"><path d="M4 5h16v4H4zM5 9v10h14V9M9 13h6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <span class="flex min-w-0 flex-1 items-center justify-between gap-2">Arsip<span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold tabular-nums text-slate-500">{{ $mailboxCounts['archive'] ?? 0 }}</span></span>
                        </a>
                    @endif
                </nav>
                <div class="mt-auto hidden border-t border-slate-100 p-4 lg:block">
                    <div class="mb-4 rounded-xl bg-indigo-50/80 p-3.5"><div class="flex items-center gap-2 text-xs font-bold text-indigo-800"><span class="size-2 rounded-full bg-emerald-500"></span>Mode demo aktif</div><p class="mt-1.5 text-[11px] leading-relaxed text-indigo-700/75">Mailbox hosting belum terhubung. Data inbox saat ini adalah contoh.</p></div>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-500 transition hover:bg-rose-50 hover:text-rose-600"><svg viewBox="0 0 24 24" fill="none" class="size-[18px]" aria-hidden="true"><path d="M10 5H6.5A1.5 1.5 0 0 0 5 6.5v11A1.5 1.5 0 0 0 6.5 19H10m4-3 4-4-4-4m4 4H9" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>Keluar</button></form>
                </div>
            @endauth
        </aside>
        @endauth
        <main class="min-w-0 flex-1">
            @guest
                <div class="border-b border-slate-200 bg-white px-5 py-4 sm:px-8 lg:px-10">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-3">
                        <span class="grid size-10 place-items-center rounded-2xl bg-indigo-600 text-white shadow-lg shadow-indigo-200/70">
                            <svg viewBox="0 0 24 24" fill="none" class="size-5" aria-hidden="true"><path d="M4 7.5 12 13l8-5.5M5.5 5h13A1.5 1.5 0 0 1 20 6.5v11a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 17.5v-11A1.5 1.5 0 0 1 5.5 5Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </span>
                        <span><span class="block font-display text-lg font-extrabold tracking-tight text-slate-900">castela<span class="text-indigo-600">.</span></span><span class="block text-[11px] font-semibold uppercase tracking-[.16em] text-slate-400">Mail workspace</span></span>
                    </a>
                </div>
            @endguest
            @auth
                <header class="flex items-center justify-between border-b border-slate-200/80 bg-white/80 px-5 py-3.5 sm:px-8 lg:px-10">
                    <div><p class="text-xs font-medium text-slate-400">{{ now()->translatedFormat('l, d F Y') }}</p><p class="mt-0.5 text-sm font-bold text-slate-700">{{ auth()->user()->isAdmin() ? 'Admin workspace' : auth()->user()->email }}</p></div>
                    <div class="flex items-center gap-3"><span class="hidden items-center gap-2 rounded-full border border-emerald-100 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 sm:flex"><span class="size-1.5 rounded-full bg-emerald-500"></span>Demo environment</span><span class="grid size-9 place-items-center rounded-full bg-indigo-100 text-xs font-bold text-indigo-700">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span></div>
                </header>
            @endauth
            <div class="mx-auto w-full max-w-[1440px] p-5 sm:p-8 lg:px-10 lg:py-9">
                @if(session('status'))<div class="mb-6 flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800"><span class="grid size-6 place-items-center rounded-full bg-emerald-100">✓</span>{{ session('status') }}</div>@endif
                @yield('content')
            </div>
            @auth
                <div class="px-5 pb-5 lg:hidden"><form method="POST" action="{{ route('logout') }}">@csrf<button class="text-sm font-semibold text-slate-500">Keluar dari akun</button></form></div>
            @endauth
        </main>
    </div>
</body>
</html>
