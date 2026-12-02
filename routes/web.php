<?php

use App\Http\Controllers\Admin\MagicLoginLinkController;
use App\Http\Controllers\Admin\MailboxController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\GoogleMailboxConnectionController;
use App\Http\Controllers\Auth\MagicLoginController;
use App\Http\Controllers\InboxController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route(auth()->check()
        ? (auth()->user()->isAdmin() ? 'admin.mailboxes.index' : 'inbox.dashboard')
        : 'login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login');
    Route::get('/google/login', [GoogleMailboxConnectionController::class, 'redirect'])
        ->name('google-mailbox.login')
        ->middleware('throttle:10,1');
});

Route::get('/google/callback', [GoogleMailboxConnectionController::class, 'callback'])
    ->name('google-mailbox.callback')
    ->middleware('throttle:10,1');

Route::get('/magic-login/{token}', [MagicLoginController::class, 'confirm'])
    ->middleware(['signed', 'throttle:10,1'])
    ->name('magic-login.confirm');
Route::post('/magic-login/{token}', [MagicLoginController::class, 'authenticate'])
    ->middleware(['signed', 'throttle:10,1'])
    ->name('magic-login.authenticate');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/google/connect', [GoogleMailboxConnectionController::class, 'redirect'])
        ->name('google-mailbox.redirect')
        ->middleware('throttle:10,1');
    Route::post('/google/sync', [InboxController::class, 'sync'])
        ->name('google-mailbox.sync')
        ->middleware('throttle:10,1');

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/mailboxes/{mailbox}/google-login', [GoogleMailboxConnectionController::class, 'redirectForAdmin'])
            ->name('mailboxes.google-login')
            ->middleware('throttle:10,1');
        Route::post('/mailboxes/sync-cpanel', [MailboxController::class, 'syncCpanel'])
            ->name('mailboxes.sync-cpanel');
        Route::post('/mailboxes/{mailbox}/sync-inbox', [MailboxController::class, 'syncInbox'])
            ->name('mailboxes.sync-inbox');
        Route::post('/mailboxes/{mailbox}/magic-link', [MagicLoginLinkController::class, 'store'])
            ->name('mailboxes.magic-link.store');
        Route::delete('/mailboxes/{mailbox}/magic-link', [MagicLoginLinkController::class, 'revoke'])
            ->name('mailboxes.magic-link.revoke');
        Route::resource('mailboxes', MailboxController::class)->except('show');
    });

    Route::get('/dashboard', [InboxController::class, 'dashboard'])->name('inbox.dashboard');
    Route::get('/inbox', [InboxController::class, 'index'])->name('inbox.index');
    Route::get('/spam', [InboxController::class, 'spam'])->name('inbox.spam');
    Route::get('/archive', [InboxController::class, 'archive'])->name('inbox.archive');
    Route::post('/inbox/sync', [InboxController::class, 'sync'])->name('inbox.sync');
    Route::get('/inbox/{message}', [InboxController::class, 'show'])->name('inbox.show');
    Route::get('/inbox/{message}/avatar', [InboxController::class, 'avatar'])->name('inbox.avatar');
    Route::patch('/inbox/{message}/archive', [InboxController::class, 'archiveMessage'])->name('inbox.archive-message');
    Route::patch('/inbox/{message}/restore', [InboxController::class, 'restoreMessage'])->name('inbox.restore-message');
    Route::patch('/inbox/{message}/unread', [InboxController::class, 'markUnread'])->name('inbox.unread');
});
