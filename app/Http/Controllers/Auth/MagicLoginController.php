<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\MagicLoginLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MagicLoginController extends Controller
{
    public function confirm(Request $request, string $token): View|RedirectResponse
    {
        $magicLoginLink = $this->findValidLink($token);

        abort_unless($magicLoginLink, 403, 'Link login tidak valid, sudah digunakan, atau kedaluwarsa.');

        return view('auth.magic-login-confirmation', [
            'token' => $token,
            'expiresAt' => $magicLoginLink->expires_at,
            'mailbox' => $magicLoginLink->user,
        ]);
    }

    public function authenticate(Request $request, string $token): RedirectResponse
    {
        $magicLoginLink = $this->findValidLink($token);

        abort_unless($magicLoginLink, 403, 'Link login tidak valid, sudah digunakan, atau kedaluwarsa.');

        DB::transaction(function () use ($magicLoginLink, $request): void {
            $lockedLink = MagicLoginLink::query()
                ->whereKey($magicLoginLink->id)
                ->lockForUpdate()
                ->first();

            abort_unless(
                $lockedLink && $lockedLink->used_at === null && $lockedLink->expires_at->isFuture(),
                403,
                'Link login tidak valid, sudah digunakan, atau kedaluwarsa.',
            );

            $lockedLink->update(['used_at' => now()]);
            Auth::login($lockedLink->user);
            $request->session()->regenerate();
        });

        return redirect()->route('inbox.index');
    }

    private function findValidLink(string $token): ?MagicLoginLink
    {
        $tokenHash = hash('sha256', $token);

        return MagicLoginLink::query()
            ->with('user')
            ->where('token_hash', $tokenHash)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->first();
    }
}
