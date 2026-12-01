<?php

namespace App\Http\Controllers;

use App\Models\InboxMessage;
use App\Services\ImapInboxSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class InboxController extends Controller
{
    public function index(Request $request, ImapInboxSyncService $imapSync): View
    {
        $mailbox = $request->user();
        $isLiveMailbox = $mailbox->provisioning_status === 'active';
        $syncError = null;

        if ($isLiveMailbox && filled($mailbox->mailbox_password)) {
            $cacheKey = "inbox_imap_sync_user_{$mailbox->id}";

            if ($request->boolean('refresh') || ! Cache::has($cacheKey)) {
                try {
                    $imapSync->syncForUser($mailbox);
                    Cache::put($cacheKey, true, now()->addSeconds(30));
                } catch (\Throwable $e) {
                    $syncError = 'Gagal menyinkronkan email terbaru dari server: '.$e->getMessage();
                }
            }
        } elseif ($isLiveMailbox && blank($mailbox->mailbox_password)) {
            $syncError = 'Password mailbox IMAP belum dikonfigurasi oleh admin.';
        }

        $unreadCount = $mailbox->inboxMessages()->whereNull('read_at')->count();
        $messages = $mailbox->inboxMessages()->latest('received_at')->paginate(12);

        return view('inbox.index', compact('messages', 'unreadCount', 'isLiveMailbox', 'syncError'));
    }

    public function sync(Request $request, ImapInboxSyncService $imapSync): RedirectResponse
    {
        $mailbox = $request->user();

        if ($mailbox->provisioning_status !== 'active' || blank($mailbox->mailbox_password)) {
            return redirect()->route('inbox.index')
                ->withErrors(['sync' => 'Akun mailbox belum aktif atau password IMAP belum diset.']);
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

    public function show(Request $request, InboxMessage $message): View
    {
        abort_unless($message->user_id === $request->user()->id, 404);

        if ($message->read_at === null) {
            $message->update(['read_at' => now()]);
        }

        return view('inbox.show', compact('message'));
    }

    public function markUnread(Request $request, InboxMessage $message): RedirectResponse
    {
        abort_unless($message->user_id === $request->user()->id, 404);

        $message->update(['read_at' => null]);

        return redirect()->route('inbox.index')->with('status', 'Email ditandai belum dibaca.');
    }
}