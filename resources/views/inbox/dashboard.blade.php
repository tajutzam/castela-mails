@extends('layouts.app', ['title' => 'Dashboard'])

@section('content')
<div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
    <div>
        <div class="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-[.16em] text-indigo-600"><span class="size-2 rounded-full bg-indigo-500"></span>Dashboard</div>
        <h1 class="font-display text-3xl font-extrabold tracking-tight text-slate-900">Halo, {{ auth()->user()->name }}<span class="text-indigo-600">.</span></h1>
        <p class="mt-2 text-sm text-slate-500">Ringkasan aktivitas email di akun kamu.</p>
    </div>
    @if(auth()->user()->mailbox_provider === 'google' && auth()->user()->google_connected_at === null)
        <a href="{{ route('google-mailbox.redirect') }}" class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-3 text-sm font-bold text-white hover:bg-indigo-700">Hubungkan akun Google</a>
    @elseif(auth()->user()->mailbox_provider === 'google' || auth()->user()->provisioning_status === 'active')
        <form method="POST" action="{{ auth()->user()->mailbox_provider === 'google' ? route('google-mailbox.sync') : route('inbox.sync') }}">@csrf<button class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-bold text-slate-700 hover:bg-slate-50">Refresh inbox</button></form>
    @endif
</div>

@if(!empty($syncError))
    <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">
        {{ $syncError }}
    </div>
@endif

<div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
    <a href="{{ route('inbox.index') }}" class="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-indigo-200">
        <span class="text-sm font-medium text-slate-500">Inbox</span>
        <p class="mt-3 font-display text-2xl font-extrabold text-slate-900">{{ $inboxTotal }}</p>
    </a>
    <a href="{{ route('inbox.index') }}" class="rounded-2xl border border-indigo-100 bg-indigo-50/70 p-5 transition hover:border-indigo-200">
        <span class="text-sm font-medium text-indigo-800">Belum dibaca</span>
        <p class="mt-3 font-display text-2xl font-extrabold text-indigo-900">{{ $unreadCount }}</p>
    </a>
    <a href="{{ route('inbox.spam') }}" class="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-indigo-200">
        <span class="text-sm font-medium text-slate-500">Spam</span>
        <p class="mt-3 font-display text-2xl font-extrabold text-slate-900">{{ $spamCount }}</p>
    </a>
    <a href="{{ route('inbox.archive') }}" class="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-indigo-200">
        <span class="text-sm font-medium text-slate-500">Arsip</span>
        <p class="mt-3 font-display text-2xl font-extrabold text-slate-900">{{ $archivedCount }}</p>
    </a>
    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <span class="text-sm font-medium text-slate-500">Alamat email</span>
        <p class="mt-3 truncate text-sm font-bold text-slate-800">{{ auth()->user()->email }}</p>
    </div>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
        <div>
            <h2 class="text-sm font-bold text-slate-800">Email terbaru</h2>
            <p class="text-xs text-slate-400">5 email terakhir di inbox</p>
        </div>
        <a href="{{ route('inbox.index') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-700">Lihat semua</a>
    </div>
    @if($recentMessages->isEmpty())
        <div class="px-6 py-12 text-center text-sm text-slate-500">Belum ada email. Email baru akan muncul di sini.</div>
    @else
        <div class="divide-y divide-slate-100">
            @foreach($recentMessages as $message)
                <div class="flex items-center justify-between gap-4 px-5 py-4 transition hover:bg-indigo-50/40 sm:px-6">
                    <a href="{{ route('inbox.show', $message) }}" class="min-w-0 flex-1">
                        <p class="truncate text-sm {{ $message->read_at ? 'font-medium text-slate-700' : 'font-bold text-slate-900' }}">{{ $message->subject }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $message->from_name }} · {{ $message->preview }}</p>
                    </a>
                    <span class="shrink-0 text-xs text-slate-400">{{ $message->received_at->diffForHumans() }}</span>
                    <form method="POST" action="{{ route('inbox.archive-message', $message) }}" onclick="event.stopPropagation()">@csrf @method('PATCH')<button type="submit" aria-label="Arsipkan email" title="Arsipkan email" class="grid size-9 shrink-0 place-items-center rounded-lg text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-700"><svg viewBox="0 0 24 24" fill="none" class="size-4"><path d="M4 5h16v4H4zM5 9v10h14V9M9 13h6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></button></form>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
