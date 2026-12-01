<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @if($method !== 'POST')@method($method)@endif
    <div class="grid gap-5 sm:grid-cols-2">
        <div class="sm:col-span-2"><label for="name" class="mb-2 block text-sm font-semibold text-slate-700">Nama
                mailbox</label><input id="name" name="name" value="{{ old('name', $mailbox?->name) }}" required
                maxlength="255" placeholder="contoh: Tim Support"
                class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-100">@error('name')
                <p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>
        <div class="sm:col-span-2"><label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Alamat
                mailbox</label><input id="email" name="email" type="email" value="{{ old('email', $mailbox?->email) }}"
                required maxlength="255" {{ $mailbox?->provisioning_status === 'active' ? 'readonly' : '' }}
                placeholder="nama@domain.com"
                class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-100 read-only:bg-slate-50">@error('email')
                <p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror<p class="mt-1.5 text-xs text-slate-400">
                {{ $mailbox?->provisioning_status === 'active' ? 'Mailbox live tidak dapat diganti namanya dari sini.' : 'Di mode cPanel, alamat ini akan dibuat pada domain yang dikonfigurasi.' }}
            </p>
        </div>
        <div><label for="password" class="mb-2 block text-sm font-semibold text-slate-700">Password login aplikasi
                {{ $mailbox ? '(opsional)' : '' }}</label><input id="password" name="password" type="password" {{ $mailbox ? '' : 'required' }} minlength="12" autocomplete="new-password"
                placeholder="Minimal 12 karakter"
                class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-100">@error('password')
                <p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>
        <div><label for="password_confirmation" class="mb-2 block text-sm font-semibold text-slate-700">Konfirmasi
                password aplikasi</label><input id="password_confirmation" name="password_confirmation" type="password"
                {{ $mailbox ? '' : 'required' }} minlength="12" autocomplete="new-password"
                placeholder="Ulangi password aplikasi"
                class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-100">
        </div>
    </div>
    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-between"><a
            href="{{ route('admin.mailboxes.index') }}"
            class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Batal</a><button
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-indigo-200 transition hover:bg-indigo-700">{{ $submitLabel }}<svg
                viewBox="0 0 24 24" fill="none" class="size-4">
                <path d="M5 12h14m-6-6 6 6-6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                    stroke-linejoin="round" />
            </svg></button></div>
</form>