@extends('layouts.app', ['title' => 'Mailboxes'])

@section('content')
<div class="mb-8 flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
    <div>
        <div class="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-[.16em] text-indigo-600"><span class="size-2 rounded-full bg-indigo-500"></span>Administration</div>
        <h1 class="font-display text-3xl font-extrabold tracking-tight text-slate-900">Mailboxes</h1>
        <p class="mt-2 text-sm text-slate-500">Kelola akun email dan akses kotak masuk untuk tim kamu.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2.5">
        @if($cpanelEnabled)
            <form method="POST" action="{{ route('admin.mailboxes.sync-cpanel') }}">
                @csrf
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-slate-100 px-4 py-3 text-sm font-bold text-slate-700 transition hover:bg-slate-200">
                    <svg viewBox="0 0 24 24" fill="none" class="size-[18px]"><path d="M4 12a8 8 0 0 1 13.66-5.66L20 8.5M20 4v4.5h-4.5M20 12a8 8 0 0 1-13.66 5.66L4 15.5M4 20v-4.5h4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Sync dari cPanel
                </button>
            </form>
        @endif
        <a href="{{ route('admin.mailboxes.create') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-800 px-4 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-slate-700">
            <svg viewBox="0 0 24 24" fill="none" class="size-[18px]"><path d="M12 5v14m-7-7h14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            Tambah mailbox
        </a>
    </div>
</div>

@if(session('status'))
    <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
        {{ session('status') }}
    </div>
@endif

@if($errors->any())
    <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
        {{ $errors->first() }}
    </div>
@endif

<div class="mb-6 grid gap-4 sm:grid-cols-3">
    <div class="rounded-2xl border border-slate-200 bg-white p-5"><div class="flex items-center justify-between"><span class="text-sm font-medium text-slate-500">Total mailbox</span><span class="grid size-9 place-items-center rounded-xl bg-indigo-50 text-indigo-600"><svg viewBox="0 0 24 24" fill="none" class="size-5"><path d="M4 7.5A2.5 2.5 0 0 1 6.5 5h11A2.5 2.5 0 0 1 20 7.5v9a2.5 2.5 0 0 1-2.5 2.5h-11A2.5 2.5 0 0 1 4 16.5v-9Z" stroke="currentColor" stroke-width="1.7"/><path d="M4.5 14h4l1.5 2h4l1.5-2h4" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg></span></div><p class="mt-4 font-display text-3xl font-extrabold text-slate-900">{{ $mailboxes->total() }}</p><p class="mt-1 text-xs text-slate-400">Akun email terdaftar</p></div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5"><div class="flex items-center justify-between"><span class="text-sm font-medium text-slate-500">Total pesan</span><span class="grid size-9 place-items-center rounded-xl bg-sky-50 text-sky-600"><svg viewBox="0 0 24 24" fill="none" class="size-5"><path d="M4 7.5 12 13l8-5.5M5.5 5h13A1.5 1.5 0 0 1 20 6.5v11a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 17.5v-11A1.5 1.5 0 0 1 5.5 5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg></span></div><p class="mt-4 font-display text-3xl font-extrabold text-slate-900">{{ $totalMessages }}</p><p class="mt-1 text-xs text-slate-400">Pesan di seluruh inbox</p></div>
    <div class="rounded-2xl border {{ $cpanelEnabled ? 'border-emerald-100 bg-emerald-50/70' : 'border-amber-100 bg-amber-50/70' }} p-5"><div class="flex items-center justify-between"><span class="text-sm font-medium {{ $cpanelEnabled ? 'text-emerald-800' : 'text-amber-800' }}">Provisioning mailbox</span><span class="grid size-9 place-items-center rounded-xl bg-white {{ $cpanelEnabled ? 'text-emerald-600' : 'text-amber-600' }}"><svg viewBox="0 0 24 24" fill="none" class="size-5"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.7"/><path d="m8 12 2.5 2.5L16 9" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span></div><p class="mt-4 text-lg font-extrabold {{ $cpanelEnabled ? 'text-emerald-900' : 'text-amber-900' }}">{{ $cpanelEnabled ? 'cPanel API aktif' : 'Demo lokal' }}</p><p class="mt-1 text-xs {{ $cpanelEnabled ? 'text-emerald-800/70' : 'text-amber-800/70' }}">{{ $cpanelEnabled ? config('services.cpanel.email_domain') : 'Aktifkan cPanel untuk live' }}</p></div>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
    <div class="flex flex-col gap-2 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div><h2 class="text-sm font-bold text-slate-800">Semua akun</h2><p class="mt-1 text-xs text-slate-400">Setiap mailbox hanya dapat melihat inbox miliknya.</p></div>
        <span class="inline-flex w-fit items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700"><span class="size-1.5 rounded-full bg-emerald-500"></span>Semua aktif</span>
    </div>
    @if($mailboxes->isEmpty())
        <div class="px-6 py-16 text-center">
            <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-slate-100 text-slate-400"><svg viewBox="0 0 24 24" fill="none" class="size-7"><path d="M4 7.5A2.5 2.5 0 0 1 6.5 5h11A2.5 2.5 0 0 1 20 7.5v9a2.5 2.5 0 0 1-2.5 2.5h-11A2.5 2.5 0 0 1 4 16.5v-9Z" stroke="currentColor" stroke-width="1.7"/><path d="M4.5 14h4l1.5 2h4l1.5-2h4" stroke="currentColor" stroke-width="1.7"/></svg></span>
            <h3 class="mt-4 text-sm font-bold text-slate-800">Belum ada mailbox</h3>
            <p class="mt-1 text-sm text-slate-500">Tambahkan akun email pertama atau tarik akun yang sudah ada dari cPanel.</p>
            <div class="mt-5 flex flex-wrap items-center justify-center gap-2.5">
                @if($cpanelEnabled)
                    <form method="POST" action="{{ route('admin.mailboxes.sync-cpanel') }}">
                        @csrf
                        <button type="submit" class="inline-flex rounded-xl border border-slate-200 bg-slate-100 px-4 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-200">Sync dari cPanel</button>
                    </form>
                @endif
                <a href="{{ route('admin.mailboxes.create') }}" class="inline-flex rounded-xl bg-slate-800 px-4 py-2.5 text-sm font-bold text-white hover:bg-slate-700">Tambah mailbox</a>
            </div>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-left">
                <thead class="bg-slate-50/80 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                    <tr>
                        <th class="px-6 py-3.5">Akun</th>
                        <th class="px-6 py-3.5">Pesan</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5">Dibuat</th>
                        <th class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @foreach($mailboxes as $mailbox)
                    <tr class="transition hover:bg-slate-50/70">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <span class="grid size-10 place-items-center rounded-xl bg-gradient-to-br from-indigo-100 to-violet-100 text-sm font-bold text-indigo-700">{{ strtoupper(substr($mailbox->name, 0, 1)) }}</span>
                                <span>
                                    <span class="block text-sm font-bold text-slate-800">{{ $mailbox->name }}</span>
                                    <span class="mt-0.5 block text-xs text-slate-500">{{ $mailbox->email }}</span>
                                </span>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="text-sm font-semibold text-slate-700">{{ $mailbox->message_count }}</span>
                            <span class="ml-1.5 text-xs text-slate-400">({{ $mailbox->unread_count }} belum dibaca)</span>
                        </td>
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $mailbox->mailbox_provider === 'google' ? ($mailbox->google_connected_at ? 'bg-emerald-50 text-emerald-700' : 'bg-sky-50 text-sky-700') : ($mailbox->provisioning_status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800') }}">
                                <span class="size-1.5 rounded-full {{ $mailbox->mailbox_provider === 'google' ? ($mailbox->google_connected_at ? 'bg-emerald-500' : 'bg-sky-500') : ($mailbox->provisioning_status === 'active' ? 'bg-emerald-500' : 'bg-amber-500') }}"></span>
                                {{ $mailbox->mailbox_provider === 'google' ? ($mailbox->google_connected_at ? 'Google terhubung' : 'Menunggu koneksi Google') : ($mailbox->provisioning_status === 'active' ? 'Live cPanel' : 'Demo lokal') }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-xs text-slate-500">{{ $mailbox->created_at->format('d M Y') }}</td>
                        <td class="px-6 py-4">
                            <div class="flex flex-wrap items-center justify-end gap-2">
                                @if($mailbox->provisioning_status === 'active' && $mailbox->mailbox_provider === 'cpanel')
                                    <form method="POST" action="{{ route('admin.mailboxes.sync-inbox', $mailbox) }}">
                                        @csrf
                                        <button type="submit" class="rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-200">Sync Inbox</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('admin.mailboxes.magic-link.store', $mailbox) }}">
                                    @csrf
                                    <button class="rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-200">{{ $mailbox->magicLoginLinks->isNotEmpty() ? 'Link aktif' : 'Buat link' }}</button>
                                </form>
                                @if($mailbox->magicLoginLinks->isNotEmpty())
                                    <form method="POST" action="{{ route('admin.mailboxes.magic-link.revoke', $mailbox) }}">
                                        @csrf @method('DELETE')
                                        <button class="rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-200">Cabut link</button>
                                    </form>
                                @endif
                                <a href="{{ route('admin.mailboxes.edit', $mailbox) }}" class="rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-200">Edit</a>
                                <form method="POST" action="{{ route('admin.mailboxes.destroy', $mailbox) }}" onsubmit="return confirm('Hapus mailbox ini beserta semua pesan demonya?')">
                                    @csrf @method('DELETE')
                                    <button class="rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-200">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-6 py-4">{{ $mailboxes->links() }}</div>
    @endif
</div>

<div class="mt-5 flex items-start gap-3 rounded-xl border border-indigo-100 bg-indigo-50/70 p-4">
    <span class="mt-0.5 text-indigo-600">ⓘ</span>
    <p class="text-xs leading-5 text-indigo-800/80"><strong class="font-bold text-indigo-900">Info Sinkronisasi:</strong> {{ $cpanelEnabled ? 'Gunakan tombol "Sync dari cPanel" untuk mengimpor akun email lama dari cPanel, lalu isi Mailbox Password lewat menu Edit agar tombol "Sync Inbox" dapat menarik pesan masuk.' : 'Mode lokal aktif. Aktifkan konfigurasi cPanel di .env untuk provisioning dan sinkronisasi live.' }}</p>
</div>
@endsection