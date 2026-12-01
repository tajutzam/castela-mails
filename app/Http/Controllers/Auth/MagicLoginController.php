<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\MagicLoginLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class MagicLoginController extends Controller
{
    private const string INVALID_LINK_MESSAGE = 'Link login tidak valid atau sudah kedaluwarsa.';

    public function confirm(Request $request, string $token): InertiaResponse|RedirectResponse
    {
        $magicLoginLink = $this->findValidLink($token);

        abort_unless($magicLoginLink, 403, self::INVALID_LINK_MESSAGE);

        return Inertia::render('auth/MagicLoginConfirmation', [
            'mailbox' => [
                'email' => $magicLoginLink->user->email,
            ],
            'expiresAt' => $magicLoginLink->expires_at->format('d M Y H:i'),
            'action' => URL::temporarySignedRoute('magic-login.authenticate', $magicLoginLink->expires_at, ['token' => $token]),
        ]);
    }

    public function authenticate(Request $request, string $token): RedirectResponse
    {
        $magicLoginLink = $this->findValidLink($token);

        abort_unless($magicLoginLink, 403, self::INVALID_LINK_MESSAGE);

        Auth::login($magicLoginLink->user);
        $request->session()->regenerate();
        $request->session()->put('magic_login_expires_at', $magicLoginLink->expires_at->format('d M Y H:i'));

        return redirect()->route('inbox.dashboard')->with('syncOnLogin', $magicLoginLink->user->provisioning_status === 'active');
    }

    private function findValidLink(string $token): ?MagicLoginLink
    {
        $tokenHash = hash('sha256', $token);

        return MagicLoginLink::query()
            ->with('user')
            ->where('token_hash', $tokenHash)
            ->where('expires_at', '>', now())
            ->first();
    }
}
