<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MagicLoginLink;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class MagicLoginLinkController extends Controller
{
    public function store(Request $request, User $mailbox): Response
    {
        abort_unless($mailbox->role === 'mailbox', 404);

        $token = Str::random(64);

        $magicLoginLink = DB::transaction(function () use ($mailbox, $request, $token): MagicLoginLink {
            $lockedMailbox = User::query()->whereKey($mailbox->id)->lockForUpdate()->firstOrFail();
            $lockedMailbox->magicLoginLinks()->delete();

            return $lockedMailbox->magicLoginLinks()->create([
                'created_by' => $request->user()->id,
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addMinutes(10),
            ]);
        });

        $url = URL::temporarySignedRoute(
            'magic-login.confirm',
            $magicLoginLink->expires_at,
            ['token' => $token],
        );

        return response()->view('admin.mailboxes.magic-link', [
            'mailbox' => $mailbox,
            'url' => $url,
            'expiresAt' => $magicLoginLink->expires_at,
        ]);
    }

    public function revoke(User $mailbox): RedirectResponse
    {
        abort_unless($mailbox->role === 'mailbox', 404);

        $mailbox->magicLoginLinks()->delete();

        return redirect()->route('admin.mailboxes.index')->with('status', 'Link login mailbox berhasil dicabut.');
    }
}
