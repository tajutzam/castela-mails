@extends('layouts.app', ['title' => $isArchived ? 'Arsip' : ($isSpam ? 'Spam' : 'Kotak masuk')])

@section('content')
<div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
    <div>
        <div class="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-[.16em] text-indigo-600"><span class="size-2 rounded-full bg-indigo-500"></span>Personal inbox</div>
        <h1 class="font-display text-3xl font-extrabold tracking-tight text-slate-900">{{ $isArchived ? 'Arsip' : ($isSpam ? 'Spam' : 'Kotak masuk') }}<span class="text-indigo-600">.</span></h1>
        <p class="mt-2 text-sm text-slate-500">Halo, {{ auth()->user()->name }}. {{ $isArchived ? 'Email yang kamu arsipkan.' : ($isSpam ? 'Pesan yang terdeteksi sebagai spam ada di sini.' : 'Ini pesan yang masuk ke akun kamu.') }}</p>
    </div>
    <div class="flex flex-wrap items-center gap-2.5">
        @if(!$isArchived && !$isSpam && auth()->user()->mailbox_provider === 'google' && auth()->user()->google_connected_at === null)
            <a href="{{ route('google-mailbox.redirect') }}" class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-3 text-sm font-bold text-white hover:bg-indigo-700">Hubungkan akun Google</a>
        @endif
        @if(!$isArchived && !$isSpam && ($isLiveMailbox || (auth()->user()->mailbox_provider === 'google' && auth()->user()->google_connected_at !== null)))
            <form method="POST" action="{{ auth()->user()->mailbox_provider === 'google' ? route('google-mailbox.sync') : route('inbox.sync') }}">
                @csrf
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-slate-100 px-4 py-3 text-sm font-bold text-slate-700 transition hover:bg-slate-200">
                    <svg viewBox="0 0 24 24" fill="none" class="size-[18px]"><path d="M4 12a8 8 0 0 1 13.66-5.66L20 8.5M20 4v4.5h-4.5M20 12a8 8 0 0 1-13.66 5.66L4 15.5M4 20v-4.5h4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Refresh inbox
                </button>
            </form>
        @endif
    </div>
</div>

@if(session('status'))
    <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800">
        {{ session('status') }}
    </div>
@endif

@if($errors->any())
    <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-800">
        {{ $errors->first() }}
    </div>
@endif

@if(!empty($syncError))
    <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-medium text-amber-800">
        {{ $syncError }}
    </div>
@endif

<div class="mb-5 grid gap-4 sm:grid-cols-3">
    <div class="rounded-2xl border border-slate-200 bg-white p-5"><div class="flex items-center justify-between"><span class="text-sm font-medium text-slate-500">Total email</span><span class="grid size-9 place-items-center rounded-xl bg-indigo-50 text-indigo-600"><svg viewBox="0 0 24 24" fill="none" class="size-5"><path d="M4 7.5 12 13l8-5.5M5.5 5h13A1.5 1.5 0 0 1 20 6.5v11a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 17.5v-11A1.5 1.5 0 0 1 5.5 5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg></span></div><p class="mt-3 font-display text-2xl font-extrabold text-slate-900">{{ $messages->total() }}</p></div>
    <div class="rounded-2xl border border-indigo-100 bg-indigo-50/70 p-5"><div class="flex items-center justify-between"><span class="text-sm font-medium text-indigo-800">Belum dibaca</span><span class="grid size-9 place-items-center rounded-xl bg-white text-indigo-600"><svg viewBox="0 0 24 24" fill="none" class="size-5"><path d="M4 7.5 12 13l8-5.5M5.5 5h13A1.5 1.5 0 0 1 20 6.5v11a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 17.5v-11A1.5 1.5 0 0 1 5.5 5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M7 9h.01" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg></span></div><p class="mt-3 font-display text-2xl font-extrabold text-indigo-900">{{ $unreadCount }}</p></div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5"><div class="flex items-center justify-between"><span class="text-sm font-medium text-slate-500">Alamat email</span><span class="grid size-9 place-items-center rounded-xl bg-emerald-50 text-emerald-600"><svg viewBox="0 0 24 24" fill="none" class="size-5"><path d="M12 3 5 6v5c0 4.5 3 7.5 7 10 4-2.5 7-5.5 7-10V6l-7-3Z" stroke="currentColor" stroke-width="1.7"/><path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span></div><p class="mt-3 truncate text-sm font-bold text-slate-800">{{ auth()->user()->email }}</p></div>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
        <div class="flex items-center gap-3">
            <span class="grid size-9 place-items-center rounded-xl bg-indigo-50 text-indigo-600"><svg viewBox="0 0 24 24" fill="none" class="size-5"><path d="M4 7.5 12 13l8-5.5M5.5 5h13A1.5 1.5 0 0 1 20 6.5v11a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 17.5v-11A1.5 1.5 0 0 1 5.5 5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg></span>
            <div><h2 class="text-sm font-bold text-slate-800">{{ $isArchived ? 'Arsip' : ($isSpam ? 'Spam' : 'Inbox') }}</h2><p class="text-xs text-slate-400">{{ $isArchived ? 'Email tersimpan, dapat dipulihkan kapan saja' : 'Pesan terbaru terlebih dahulu' }}</p></div>
        </div>
        <span class="inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-semibold {{ $isLiveMailbox ? 'border-emerald-100 bg-emerald-50 text-emerald-800' : 'border-amber-100 bg-amber-50 text-amber-800' }}">
            <span class="size-1.5 rounded-full {{ $isLiveMailbox ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
            {{ $isLiveMailbox ? 'IMAP cPanel aktif' : 'Pesan contoh' }}
        </span>
    </div>
    @if($messages->isEmpty())
        <div class="px-6 py-16 text-center"><span class="mx-auto grid size-14 place-items-center rounded-2xl bg-slate-100 text-slate-400"><svg viewBox="0 0 24 24" fill="none" class="size-7"><path d="M4 7.5 12 13l8-5.5M5.5 5h13A1.5 1.5 0 0 1 20 6.5v11a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 17.5v-11A1.5 1.5 0 0 1 5.5 5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg></span><h3 class="mt-4 text-sm font-bold text-slate-800">{{ $isArchived ? 'Arsip masih kosong' : ($isSpam ? 'Tidak ada email spam' : 'Inbox masih kosong') }}</h3><p class="mt-1 text-sm text-slate-500">{{ $isArchived ? 'Email yang diarsipkan akan muncul di sini.' : ($isSpam ? 'Pesan spam akan muncul di sini.' : 'Email baru akan muncul di sini.') }}</p></div>
    @else
        <div class="divide-y divide-slate-100">
        @foreach($messages as $message)
            @php
                $isSpam = ($message->is_spam ?? false) || str_starts_with($message->subject, '[SPAM]');
            @endphp
            <div class="group flex items-start gap-3 px-5 py-4 transition hover:bg-indigo-50/40 sm:items-center sm:gap-4 sm:px-6 {{ $message->read_at ? '' : 'bg-indigo-50/25' }}">
                <a href="{{ route('inbox.show', $message) }}" class="flex min-w-0 flex-1 items-start gap-3 sm:items-center sm:gap-4">
                <span class="relative mt-1 grid size-10 shrink-0 place-items-center rounded-full bg-gradient-to-br from-slate-100 to-slate-200 text-sm font-bold text-slate-600 sm:mt-0 {{ $message->read_at ? '' : 'from-indigo-100 to-violet-100 text-indigo-700' }}">
                    <img src="{{ route('inbox.avatar', $message) }}" alt="" class="size-full rounded-full object-cover" loading="lazy" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
                    <span hidden>{{ strtoupper(substr($message->from_name, 0, 1)) }}</span>
                    @if(!$message->read_at)<span class="absolute -right-0.5 -top-0.5 size-2.5 rounded-full border-2 border-white bg-indigo-500"></span>@endif
                </span>
                <span class="min-w-0 flex-1">
                    <span class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                        <span class="truncate text-sm {{ $message->read_at ? 'font-medium text-slate-700' : 'font-extrabold text-slate-900' }}">
                            {{ $message->from_name }} <span class="font-normal text-slate-400">&lt;{{ $message->from_email }}&gt;</span>
                            @if($isSpam)
                                <span class="ml-1.5 inline-flex items-center rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-bold uppercase text-rose-700">Spam</span>
                            @endif
                        </span>
                        <span class="shrink-0 text-[11px] {{ $message->read_at ? 'text-slate-400' : 'font-bold text-indigo-600' }}">{{ $message->received_at->diffForHumans() }}</span>
                    </span>
                    <span class="mt-1 block truncate text-sm {{ $message->read_at ? 'font-medium text-slate-600' : 'font-bold text-slate-800' }}">{{ $message->subject }}</span>
                    <span class="mt-1 block truncate text-xs text-slate-400">{{ $message->preview }}</span>
                </span>
                </a>
                <span class="flex shrink-0 items-center gap-1">
                    <form method="POST" action="{{ route($isArchived ? 'inbox.restore-message' : 'inbox.archive-message', $message) }}">
                        @csrf @method('PATCH')
                        <button type="submit" aria-label="{{ $isArchived ? 'Pulihkan email' : 'Arsipkan email' }}" title="{{ $isArchived ? 'Pulihkan dari arsip' : 'Arsipkan email' }}" class="grid size-9 place-items-center rounded-lg text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-700"><svg viewBox="0 0 24 24" fill="none" class="size-4"><path d="{{ $isArchived ? 'M4 7.5A2.5 2.5 0 0 1 6.5 5h11A2.5 2.5 0 0 1 20 7.5v9a2.5 2.5 0 0 1-2.5 2.5h-11A2.5 2.5 0 0 1 4 16.5v-9Zm.5 6.5h4l1.5 2h4l1.5-2h4' : 'M4 5h16v4H4zM5 9v10h14V9M9 13h6' }}" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
                    </form>
                    <svg viewBox="0 0 24 24" fill="none" class="hidden size-4 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-indigo-500 sm:block"><path d="m9 18 6-6-6-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
            </div>
        @endforeach
        </div>
        <div class="border-t border-slate-100 px-6 py-4">{{ $messages->links() }}</div>
    @endif
</div>

<div class="mt-5 flex items-start gap-3 rounded-xl border border-indigo-100 bg-indigo-50/70 p-4">
    <span class="mt-0.5 text-indigo-600">ⓘ</span>
    <p class="text-xs leading-5 text-indigo-800/80"><strong class="font-bold text-indigo-900">Privasi inbox:</strong> daftar dan isi pesan ini hanya dapat diakses oleh akun {{ auth()->user()->email }}. {{ $isLiveMailbox ? 'Terhubung langsung ke mailbox cPanel via IMAP.' : 'Koneksi mail hosting belum diaktifkan.' }}</p>
</div>
@endsection