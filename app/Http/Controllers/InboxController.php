<?php

namespace App\Http\Controllers;

use App\Models\InboxMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InboxController extends Controller
{
    public function index(Request $request): View
    {
        $mailbox = $request->user();
        $unreadCount = $mailbox->inboxMessages()->whereNull('read_at')->count();
        $messages = $mailbox->inboxMessages()->latest('received_at')->paginate(12);

        $isLiveMailbox = $mailbox->provisioning_status === 'active';

        return view('inbox.index', compact('messages', 'unreadCount', 'isLiveMailbox'));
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
