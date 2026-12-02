<?php

namespace App\Http\Controllers;

use App\Http\Resources\InboxMessageDetailResource;
use App\Http\Resources\InboxMessageResource;
use App\Models\InboxMessage;
use App\Services\GoogleGmailSyncService;
use App\Services\ImapInboxSyncService;
use App\Services\SenderAvatarService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;

class InboxController extends Controller
{
    public function index(Request $request, ImapInboxSyncService $imapSync, GoogleGmailSyncService $gmailSync): InertiaResponse
    {
        return $this->listMessages($request, $imapSync, $gmailSync);
    }

    public function spam(Request $request, ImapInboxSyncService $imapSync, GoogleGmailSyncService $gmailSync): InertiaResponse
    {
        return $this->listMessages($request, $imapSync, $gmailSync, isSpam: true);
    }

    public function archive(Request $request, ImapInboxSyncService $imapSync, GoogleGmailSyncService $gmailSync): InertiaResponse
    {
        return $this->listMessages($request, $imapSync, $gmailSync, isArchived: true);
    }

    public function dashboard(Request $request, ImapInboxSyncService $imapSync, GoogleGmailSyncService $gmailSync): InertiaResponse
    {
        $mailbox = $request->user();
        $syncError = $this->syncMailbox($request, $imapSync, $gmailSync);

        $inboxTotal = $mailbox->inboxMessages()->where('is_spam', false)->whereNull('archived_at')->count();
        $unreadCount = $mailbox->inboxMessages()->where('is_spam', false)->whereNull('archived_at')->whereNull('read_at')->count();
        $spamCount = $mailbox->inboxMessages()->where('is_spam', true)->whereNull('archived_at')->count();
        $archivedCount = $mailbox->inboxMessages()->whereNotNull('archived_at')->count();
        $recentMessages = $mailbox->inboxMessages()->where('is_spam', false)->whereNull('archived_at')->latest('received_at')->limit(5)->get()
            ->map(fn (InboxMessage $message) => (new InboxMessageResource($message))->resolve())
            ->values();

        return Inertia::render('inbox/Dashboard', compact('inboxTotal', 'unreadCount', 'spamCount', 'archivedCount', 'recentMessages', 'syncError'));
    }

    public function sync(Request $request, ImapInboxSyncService $imapSync, GoogleGmailSyncService $gmailSync): RedirectResponse
    {
        $mailbox = $request->user();
        abort_unless($mailbox->role === 'mailbox', 404);

        if ($mailbox->mailbox_provider === 'google') {
            try {
                $count = $gmailSync->syncForUser($mailbox);
                Cache::put("inbox_google_sync_user_{$mailbox->id}", true, now()->addSeconds(30));

                return redirect()->route('inbox.index')->with('status', "Sinkronisasi Gmail selesai: {$count} email baru ditemukan.");
            } catch (\RuntimeException $exception) {
                return redirect()->route('inbox.index')->withErrors(['sync' => $exception->getMessage()]);
            }
        }

        if ($mailbox->provisioning_status !== 'active') {
            return redirect()->route('inbox.index')
                ->withErrors(['sync' => 'Akun mailbox belum aktif.']);
        }

        try {
            $count = $imapSync->syncForUser($mailbox);
            Cache::put("inbox_imap_sync_user_{$mailbox->id}", true, now()->addSeconds(30));

            return redirect()->route('inbox.index')
                ->with('status', "Sinkronisasi selesai: {$count} email baru ditemukan.");
        } catch (\Throwable $e) {
            return redirect()->route('inbox.index')
                ->withErrors(['sync' => 'Gagal menarik email dari server: '.$e->getMessage()]);
        }
    }

    private function listMessages(Request $request, ImapInboxSyncService $imapSync, GoogleGmailSyncService $gmailSync, bool $isSpam = false, bool $isArchived = false): InertiaResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['search'] ?? '');
        $mailbox = $request->user();
        $syncError = $this->syncMailbox($request, $imapSync, $gmailSync);
        $messagesQuery = $mailbox->inboxMessages();

        if ($isArchived) {
            $messagesQuery->whereNotNull('archived_at');
        } else {
            $messagesQuery->where('is_spam', $isSpam)->whereNull('archived_at');
        }

        if ($search !== '') {
            $searchPattern = "%{$search}%";
            $messagesQuery->where(function (Builder $query) use ($searchPattern): void {
                $query->whereLike('from_name', $searchPattern)
                    ->orWhereLike('from_email', $searchPattern)
                    ->orWhereLike('subject', $searchPattern)
                    ->orWhereLike('preview', $searchPattern)
                    ->orWhereLike('body', $searchPattern);
            });
        }

        $unreadCount = (clone $messagesQuery)->whereNull('read_at')->count();
        $messages = $messagesQuery->latest('received_at')->paginate(12)->withQueryString()
            ->through(fn (InboxMessage $message) => (new InboxMessageResource($message))->resolve());

        return Inertia::render('inbox/Index', compact('messages', 'unreadCount', 'isSpam', 'isArchived', 'syncError', 'search'));
    }

    private function syncMailbox(Request $request, ImapInboxSyncService $imapSync, GoogleGmailSyncService $gmailSync): ?string
    {
        $mailbox = $request->user();

        if ($mailbox->mailbox_provider === 'google') {
            if ($mailbox->google_connected_at === null || $request->session()->get('syncOnLogin')) {
                return null;
            }

            if (! $request->boolean('refresh') && Cache::has("inbox_google_sync_user_{$mailbox->id}")) {
                return null;
            }

            try {
                $gmailSync->syncForUser($mailbox);
                Cache::put("inbox_google_sync_user_{$mailbox->id}", true, now()->addSeconds(30));

                return null;
            } catch (\Throwable $e) {
                return 'Gagal menyinkronkan email dari Gmail: '.$e->getMessage();
            }
        }

        if ($mailbox->provisioning_status !== 'active') {
            return null;
        }

        if ($request->session()->get('syncOnLogin')) {
            return null;
        }

        $cacheKey = "inbox_imap_sync_user_{$mailbox->id}";

        if (! $request->boolean('refresh') && Cache::has($cacheKey)) {
            return null;
        }

        try {
            $imapSync->syncForUser($mailbox);
            Cache::put($cacheKey, true, now()->addSeconds(30));

            return null;
        } catch (\Throwable $e) {
            return 'Gagal menyinkronkan email terbaru dari server: '.$e->getMessage();
        }
    }

    public function show(Request $request, InboxMessage $message): InertiaResponse
    {
        abort_unless($message->user_id === $request->user()->id, 404);

        if ($message->read_at === null) {
            $message->update(['read_at' => now()]);
        }

        return Inertia::render('inbox/Show', [
            'message' => (new InboxMessageDetailResource($message))->resolve(),
        ]);
    }

    public function avatar(Request $request, InboxMessage $message, SenderAvatarService $senderAvatarService): Response
    {
        abort_unless($message->user_id === $request->user()->id, 404);

        $avatarPath = $message->from_avatar_path ?? $senderAvatarService->storeFor($message->from_email);

        abort_unless(filled($avatarPath), 404);

        if ($message->from_avatar_path === null) {
            $message->update(['from_avatar_path' => $avatarPath]);
        }

        return Storage::disk('local')->response($avatarPath, null, ['Cache-Control' => 'private, max-age=86400']);
    }

    public function archiveMessage(Request $request, InboxMessage $message): RedirectResponse
    {
        abort_unless($message->user_id === $request->user()->id, 404);

        $message->update(['archived_at' => now()]);

        return redirect()->route('inbox.index')->with('status', 'Email dipindahkan ke arsip.');
    }

    public function restoreMessage(Request $request, InboxMessage $message): RedirectResponse
    {
        abort_unless($message->user_id === $request->user()->id, 404);

        $message->update(['archived_at' => null]);

        return redirect()->route('inbox.archive')->with('status', 'Email dikembalikan dari arsip.');
    }

    public function markUnread(Request $request, InboxMessage $message): RedirectResponse
    {
        abort_unless($message->user_id === $request->user()->id, 404);

        $message->update(['read_at' => null]);

        return redirect()->route('inbox.index')->with('status', 'Email ditandai belum dibaca.');
    }
}
