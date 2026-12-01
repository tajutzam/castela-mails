@extends('layouts.app', ['title' => $message->subject])

@section('content')
@php
    $isLiveMailbox = auth()->user()->provisioning_status === 'active';
    $isSpam = ($message->is_spam ?? false) || str_starts_with($message->subject, '[SPAM]');
@endphp
<div class="mx-auto max-w-4xl">
    <a href="{{ route('inbox.index') }}" class="mb-6 inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-indigo-700">
        <svg viewBox="0 0 24 24" fill="none" class="size-4"><path d="m15 18-6-6 6-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Kembali ke inbox
    </a>
    <div class="mb-5 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <div class="mb-3 flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-2 rounded-full {{ $isLiveMailbox ? 'bg-emerald-50 text-emerald-700' : 'bg-indigo-50 text-indigo-700' }} px-3 py-1.5 text-xs font-bold">
                    <span class="size-1.5 rounded-full {{ $isLiveMailbox ? 'bg-emerald-500' : 'bg-indigo-500' }}"></span>
                    {{ $isLiveMailbox ? 'Pesan masuk' : 'Email demo' }}
                </span>
                @if($isSpam)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-100 px-3 py-1.5 text-xs font-bold text-rose-700">
                        Terdeteksi Spam
                    </span>
                @endif
            </div>
            <h1 class="font-display text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-3xl">{{ $message->subject }}</h1>
        </div>
        <form method="POST" action="{{ route('inbox.unread', $message) }}">
            @csrf @method('PATCH')
            <button class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-slate-100 px-4 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-200">
                <svg viewBox="0 0 24 24" fill="none" class="size-4"><path d="M4 7.5 12 13l8-5.5M5.5 5h13A1.5 1.5 0 0 1 20 6.5v11a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 17.5v-11A1.5 1.5 0 0 1 5.5 5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
                Tandai belum dibaca
            </button>
        </form>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <div class="flex flex-col gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between sm:px-7 sm:py-6">
            <div class="flex min-w-0 items-center gap-3">
                <span class="grid size-12 shrink-0 place-items-center rounded-full bg-gradient-to-br from-indigo-100 to-violet-100 text-base font-bold text-indigo-700">{{ strtoupper(substr($message->from_name, 0, 1)) }}</span>
                <div class="min-w-0">
                    <p class="truncate text-sm font-bold text-slate-900">{{ $message->from_name }}</p>
                    <p class="truncate text-xs text-slate-500">{{ $message->from_email }}</p>
                    <p class="mt-1 text-[11px] text-slate-400">Kepada: {{ auth()->user()->email }}</p>
                </div>
            </div>
            <span class="shrink-0 text-xs text-slate-400">{{ $message->received_at->format('d M Y, H:i') }}</span>
        </div>
        <div class="min-h-64 whitespace-pre-line px-5 py-7 text-sm leading-7 text-slate-700 sm:px-7 sm:py-9">{{ $message->body }}</div>
        <div class="border-t border-slate-100 bg-slate-50/70 px-5 py-4 sm:px-7">
            <p class="text-xs text-slate-400">{{ $isLiveMailbox ? 'Diterima melalui server mail cPanel · '.auth()->user()->email : 'Pesan simulasi · Mailbox hosting belum tersambung' }}</p>
        </div>
    </div>

    @if(!$isLiveMailbox)
        <div class="mt-5 flex items-center gap-3 rounded-xl border border-amber-100 bg-amber-50/70 p-4">
            <span class="text-amber-700">ⓘ</span>
            <p class="text-xs leading-5 text-amber-900/80">Tampilan ini berisi data demo lokal. Email asli dari hosting belum diambil.</p>
        </div>
    @endif
</div>
@endsection