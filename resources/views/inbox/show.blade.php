@extends('layouts.app', ['title' => $message->subject])

@section('content')
@php
    $isLiveMailbox = auth()->user()->provisioning_status === 'active';
    $isSpam = ($message->is_spam ?? false) || str_starts_with($message->subject, '[SPAM]');
    $emailDocument = '<base target="_blank"><style>html,body{margin:0;padding:0;background:#fff}body{padding:24px 28px;font-family:ui-sans-serif,system-ui,sans-serif;font-size:14px;line-height:1.7;color:#334155;word-break:break-word}img{max-width:100%;height:auto}</style>'.$message->body_html;
@endphp
<div class="mx-auto max-w-4xl">
    <a href="{{ route('inbox.index') }}" class="mb-5 inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-indigo-700">
        <svg viewBox="0 0 24 24" fill="none" class="size-4"><path d="m15 18-6-6 6-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Kembali ke inbox
    </a>

    @if(session('status'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800">{{ session('status') }}</div>
    @endif

    @if($errors->any())
        <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-800">{{ $errors->first() }}</div>
    @endif

    @if(!$isLiveMailbox)
        <div class="mb-5 flex items-start gap-3 rounded-xl border border-amber-100 bg-amber-50/70 px-4 py-3">
            <svg viewBox="0 0 24 24" fill="none" class="mt-0.5 size-4 shrink-0 text-amber-700"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.7"/><path d="M12 11v5M12 8h.01" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
            <p class="text-xs leading-5 text-amber-900/80">Tampilan ini berisi data demo lokal. Email asli dari hosting belum diambil.</p>
        </div>
    @endif

    <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <header class="border-b border-slate-100 px-5 py-6 sm:px-7">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <div class="mb-3 flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-2 rounded-full {{ $isLiveMailbox ? 'bg-emerald-50 text-emerald-700' : 'bg-indigo-50 text-indigo-700' }} px-3 py-1 text-xs font-bold">
                            <span class="size-1.5 rounded-full {{ $isLiveMailbox ? 'bg-emerald-500' : 'bg-indigo-500' }}"></span>
                            {{ $isLiveMailbox ? 'Pesan masuk' : 'Email demo' }}
                        </span>
                        @if($isSpam)
                            <span class="inline-flex items-center rounded-full bg-rose-100 px-3 py-1 text-xs font-bold text-rose-700">Terdeteksi spam</span>
                        @endif
                    </div>
                    <h1 class="break-words font-display text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-3xl">{{ $message->subject }}</h1>
                </div>
                <form method="POST" action="{{ route('inbox.unread', $message) }}" class="shrink-0">
                    @csrf @method('PATCH')
                    <button class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                        <svg viewBox="0 0 24 24" fill="none" class="size-4"><path d="M4 7.5 12 13l8-5.5M5.5 5h13A1.5 1.5 0 0 1 20 6.5v11a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 17.5v-11A1.5 1.5 0 0 1 5.5 5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
                        Tandai belum dibaca
                    </button>
                </form>
            </div>

            <div class="mt-5 flex items-center gap-3">
                @if($message->from_avatar_path)
                    <img src="{{ route('inbox.avatar', $message) }}" alt="" class="size-11 shrink-0 rounded-full object-cover">
                @else
                    <span class="grid size-11 shrink-0 place-items-center rounded-full bg-gradient-to-br from-indigo-100 to-violet-100 text-sm font-bold text-indigo-700">{{ strtoupper(substr($message->from_name, 0, 1)) }}</span>
                @endif
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-bold text-slate-900">{{ $message->from_name }} <span class="font-normal text-slate-500">&lt;{{ $message->from_email }}&gt;</span></p>
                    <p class="truncate text-xs text-slate-500">Kepada {{ auth()->user()->email }}</p>
                </div>
                <time datetime="{{ $message->received_at->toIso8601String() }}" class="shrink-0 text-xs text-slate-400">{{ $message->received_at->format('d M Y, H:i') }}</time>
            </div>
        </header>

        @if($otpCode)
            <div class="flex flex-col gap-3 border-b border-violet-100 bg-violet-50/70 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-7">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[.16em] text-violet-700">Kode verifikasi</p>
                    <p class="mt-1 font-display text-2xl font-extrabold tracking-[.2em] text-slate-900">{{ $otpCode }}</p>
                </div>
                <button type="button" data-code="{{ $otpCode }}" onclick="navigator.clipboard.writeText(this.dataset.code)" class="self-start rounded-xl bg-white px-4 py-2 text-sm font-bold text-violet-700 shadow-sm ring-1 ring-violet-200 transition hover:bg-violet-50 sm:self-auto">Salin kode</button>
            </div>
        @endif

        @if($message->body_html)
            <iframe title="Isi email" sandbox="allow-popups allow-popups-to-escape-sandbox" referrerpolicy="no-referrer" srcdoc="{{ $emailDocument }}" class="h-[32rem] w-full border-0 bg-white sm:h-[40rem]"></iframe>
        @else
            <div class="min-h-48 whitespace-pre-line break-words px-5 py-6 text-sm leading-7 text-slate-700 sm:px-7 sm:py-8">{{ $message->body }}</div>
        @endif
    </article>
</div>
@endsection
