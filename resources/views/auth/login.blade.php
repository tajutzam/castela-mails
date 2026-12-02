@extends('layouts.app', ['title' => 'Masuk'])

@section('content')
<div class="grid min-h-[calc(100vh-10rem)] items-center gap-10 lg:grid-cols-[1fr_440px] lg:gap-16">
    <section class="mx-auto w-full max-w-xl py-8 lg:py-0">
        <div class="mb-8 inline-flex items-center gap-2 rounded-full border border-indigo-100 bg-indigo-50 px-3 py-1.5 text-xs font-bold text-indigo-700"><span class="size-2 rounded-full bg-indigo-500"></span>MAIL, MADE SIMPLE</div>
        <h1 class="font-display text-4xl font-extrabold leading-[1.12] tracking-tight text-slate-900 sm:text-5xl">Semua pesan,<br><span class="text-indigo-600">satu tempat.</span></h1>
        <p class="mt-5 max-w-md text-base leading-7 text-slate-500">Ruang kerja email yang tenang dan rapi. Masuk untuk membuka kotak masuk kamu.</p>
        <div class="mt-10 grid max-w-md grid-cols-3 gap-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-4"><div class="mb-3 grid size-9 place-items-center rounded-xl bg-violet-50 text-violet-600"><svg viewBox="0 0 24 24" fill="none" class="size-5"><path d="M4 7.5 12 13l8-5.5M5.5 5h13A1.5 1.5 0 0 1 20 6.5v11a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 17.5v-11A1.5 1.5 0 0 1 5.5 5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg></div><p class="text-xs font-bold text-slate-800">Inbox rapi</p></div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4"><div class="mb-3 grid size-9 place-items-center rounded-xl bg-emerald-50 text-emerald-600"><svg viewBox="0 0 24 24" fill="none" class="size-5"><path d="M12 3 5 6v5c0 4.5 3 7.5 7 10 4-2.5 7-5.5 7-10V6l-7-3Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></div><p class="text-xs font-bold text-slate-800">Privat</p></div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4"><div class="mb-3 grid size-9 place-items-center rounded-xl bg-amber-50 text-amber-600"><svg viewBox="0 0 24 24" fill="none" class="size-5"><path d="M12 8v4l2.5 1.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></div><p class="text-xs font-bold text-slate-800">Selalu siap</p></div>
        </div>
    </section>
    <section class="mx-auto w-full max-w-md rounded-[28px] border border-slate-200 bg-white p-6 shadow-xl shadow-slate-200/50 sm:p-9">
        <div class="mb-8"><h2 class="font-display text-2xl font-extrabold tracking-tight text-slate-900">Selamat datang 👋</h2><p class="mt-2 text-sm text-slate-500">Masukkan detail akun untuk melanjutkan.</p></div>
        <form method="POST" action="{{ route('login') }}" class="space-y-5">
            @csrf
            <div><label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Alamat email</label><div class="relative"><svg viewBox="0 0 24 24" fill="none" class="absolute left-3.5 top-1/2 size-[18px] -translate-y-1/2 text-slate-400"><path d="M4 7.5 12 13l8-5.5M5.5 5h13A1.5 1.5 0 0 1 20 6.5v11a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 17.5v-11A1.5 1.5 0 0 1 5.5 5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg><input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="nama@email.com" class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-100"></div>@error('email')<p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror</div>
            <div><label for="password" class="mb-2 block text-sm font-semibold text-slate-700">Kata sandi</label><div class="relative"><svg viewBox="0 0 24 24" fill="none" class="absolute left-3.5 top-1/2 size-[18px] -translate-y-1/2 text-slate-400"><rect x="5" y="10" width="14" height="10" rx="2" stroke="currentColor" stroke-width="1.7"/><path d="M8 10V7a4 4 0 1 1 8 0v3m-4 4v2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg><input id="password" name="password" type="password" required autocomplete="current-password" placeholder="Masukkan kata sandi" class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-100"></div></div>
            <label class="flex items-center gap-2 text-sm text-slate-500"><input name="remember" type="checkbox" value="1" class="size-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">Ingat saya</label>
            <button class="flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-indigo-200 transition hover:bg-indigo-700">Masuk ke inbox <svg viewBox="0 0 24 24" fill="none" class="size-4"><path d="M5 12h14m-6-6 6 6-6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
        </form>
        <div class="my-6 flex items-center gap-3 text-xs font-medium text-slate-400"><span class="h-px flex-1 bg-slate-200"></span>ATAU<span class="h-px flex-1 bg-slate-200"></span></div>
        <a href="{{ route('google-mailbox.login', ['email' => old('email')]) }}" class="flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-3.5 text-sm font-bold text-slate-700 transition hover:bg-slate-50">Masuk dengan Google</a>
        <p class="mt-3 text-center text-xs leading-5 text-slate-400">Masukkan email yang didaftarkan admin terlebih dahulu untuk masuk dengan Google.</p>
    </section>
</div>
@endsection
