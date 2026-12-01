<?php

namespace App\Http\Controllers;

use App\Http\Resources\InboxMessageDetailResource;
use App\Http\Resources\InboxMessageResource;
use App\Models\InboxMessage;
use App\Models\User;
use App\Services\ImapInboxSyncService;
use App\Services\OtpCodeExtractor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;

class InboxController extends Controller
{
    public function index(Request $request, ImapInboxSyncService $imapSync, OtpCodeExtractor $otpCodeExtractor): InertiaResponse
    {
        return $this->listMessages($request, $imapSync, $otpCodeExtractor, isSpam: false);
    }

    public function spam(Request $request, ImapInboxSyncService $imapSync, OtpCodeExtractor $otpCodeExtractor): InertiaResponse
    {
        return $this->listMessages($request, $imapSync, $otpCodeExtractor, isSpam: true);
    }

    public function dashboard(Request $request, ImapInboxSyncService $imapSync, OtpCodeExtractor $otpCodeExtractor): InertiaResponse
    {
        $mailbox = $request->user();
        $syncError = $this->syncMailbox($request, $imapSync);

        $inboxTotal = $mailbox->inboxMessages()->where('is_spam', false)->count();
        $unreadCount = $mailbox->inboxMessages()->where('is_spam', false)->whereNull('read_at')->count();
        $spamCount = $mailbox->inboxMessages()->where('is_spam', true)->count();
        $recentMessages = $mailbox->inboxMessages()->where('is_spam', false)->latest('received_at')->limit(5)->get()
            ->map(fn (InboxMessage $message) => (new InboxMessageResource($message))->resolve())
            ->values();
        $latestOtp = $this->otpPayload($this->latestOtp($mailbox, $otpCodeExtractor));

        return Inertia::render('inbox/Dashboard', compact('inboxTotal', 'unreadCount', 'spamCount', 'recentMessages', 'latestOtp', 'syncError'));
    }

    public function sync(Request $request, ImapInboxSyncService $imapSync): RedirectResponse
    {
        $mailbox = $request->user();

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

    private function listMessages(Request $request, ImapInboxSyncService $imapSync, OtpCodeExtractor $otpCodeExtractor, bool $isSpam): InertiaResponse
    {
        $mailbox = $request->user();
        $syncError = $this->syncMailbox($request, $imapSync);

        $unreadCount = $mailbox->inboxMessages()->where('is_spam', $isSpam)->whereNull('read_at')->count();
        $messages = $mailbox->inboxMessages()->where('is_spam', $isSpam)->latest('received_at')->paginate(12)
            ->through(fn (InboxMessage $message) => (new InboxMessageResource($message, $otpCodeExtractor->extract($message)))->resolve());
        $latestOtp = $isSpam ? null : $this->otpPayload($this->latestOtp($mailbox, $otpCodeExtractor));

        return Inertia::render('inbox/Index', compact('messages', 'unreadCount', 'isSpam', 'syncError', 'latestOtp'));
    }

    private function syncMailbox(Request $request, ImapInboxSyncService $imapSync): ?string
    {
        $mailbox = $request->user();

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

    /**
     * @return array{message: InboxMessage, code: string}|null
     */
    private function latestOtp(User $mailbox, OtpCodeExtractor $otpCodeExtractor): ?array
    {
        return $mailbox->inboxMessages()->where('is_spam', false)->latest('received_at')->limit(15)->get()
            ->map(fn (InboxMessage $message) => ['message' => $message, 'code' => $otpCodeExtractor->extract($message)])
            ->first(fn (array $otp) => $otp['code'] !== null);
    }

    /**
     * @param  array{message: InboxMessage, code: string}|null  $latestOtp
     * @return array<string, mixed>|null
     */
    private function otpPayload(?array $latestOtp): ?array
    {
        return $latestOtp
            ? (new InboxMessageResource($latestOtp['message'], $latestOtp['code']))->resolve()
            : null;
    }

    public function show(Request $request, InboxMessage $message, OtpCodeExtractor $otpCodeExtractor): InertiaResponse
    {
        abort_unless($message->user_id === $request->user()->id, 404);

        if ($message->read_at === null) {
            $message->update(['read_at' => now()]);
        }

        return Inertia::render('inbox/Show', [
            'message' => (new InboxMessageDetailResource($message, $otpCodeExtractor->extract($message)))->resolve(),
        ]);
    }

    public function avatar(Request $request, InboxMessage $message): Response
    {
        abort_unless($message->user_id === $request->user()->id && filled($message->from_avatar_path), 404);

        return Storage::disk('local')->response($message->from_avatar_path, null, ['Cache-Control' => 'private, max-age=86400']);
    }

    public function markUnread(Request $request, InboxMessage $message): RedirectResponse
    {
        abort_unless($message->user_id === $request->user()->id, 404);

        $message->update(['read_at' => null]);

        return redirect()->route('inbox.index')->with('status', 'Email ditandai belum dibaca.');
    }
}
