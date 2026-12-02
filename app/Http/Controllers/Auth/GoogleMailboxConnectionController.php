<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\GoogleOAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use RuntimeException;

class GoogleMailboxConnectionController extends Controller
{
    public function redirect(Request $request, GoogleOAuthService $oauth): RedirectResponse
    {
        $mailbox = $request->user();

        if ($mailbox !== null) {
            abort_unless($mailbox->role === 'mailbox' && $mailbox->mailbox_provider === 'google', 404);
        } else {
            $email = $request->validate([
                'email' => ['required', 'email', 'max:255'],
            ])['email'];
            $rateLimitKey = 'google-mailbox-oauth:'.$request->ip().'|'.Str::lower($email);

            if (RateLimiter::tooManyAttempts($rateLimitKey, 10)) {
                return redirect()->route('login')->withErrors([
                    'email' => 'Terlalu banyak percobaan koneksi. Coba lagi dalam beberapa menit.',
                ]);
            }

            RateLimiter::hit($rateLimitKey, 300);

            $mailbox = User::query()
                ->where('email', Str::lower($email))
                ->where('role', 'mailbox')
                ->where('mailbox_provider', 'google')
                ->first();

            if ($mailbox === null) {
                return redirect()->route('login')->withErrors([
                    'email' => 'Akun Google ini belum didaftarkan oleh administrator.',
                ]);
            }
        }

        return $this->startOAuth($request, $mailbox, $oauth);
    }

    public function redirectForAdmin(Request $request, User $mailbox, GoogleOAuthService $oauth): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);
        abort_unless($mailbox->role === 'mailbox' && $mailbox->mailbox_provider === 'google', 404);

        return $this->startOAuth($request, $mailbox, $oauth);
    }

    private function startOAuth(Request $request, User $mailbox, GoogleOAuthService $oauth): RedirectResponse
    {
        $state = Str::random(64);
        $request->session()->put('google_mailbox_oauth', [
            'state' => $state,
            'mailbox_id' => $mailbox->id,
        ]);

        try {
            return redirect()->away($oauth->authorizationUrl($state));
        } catch (RuntimeException $exception) {
            $request->session()->forget('google_mailbox_oauth');

            return back()->withErrors(['email' => $exception->getMessage()]);
        }
    }

    public function callback(Request $request, GoogleOAuthService $oauth): RedirectResponse
    {
        $pendingConnection = $request->session()->pull('google_mailbox_oauth');

        if (! is_array($pendingConnection)
            || ! is_string($pendingConnection['state'] ?? null)
            || ! hash_equals($pendingConnection['state'], (string) $request->query('state'))
            || ! is_numeric($pendingConnection['mailbox_id'] ?? null)) {
            return redirect()->route('login')->withErrors([
                'email' => 'Sesi koneksi Google tidak valid atau sudah berakhir. Silakan mulai lagi.',
            ]);
        }

        if ($request->filled('error')) {
            return redirect()->route('login')->withErrors([
                'email' => 'Koneksi Google dibatalkan. Tidak ada perubahan pada akun.',
            ]);
        }

        $mailbox = User::query()
            ->whereKey((int) $pendingConnection['mailbox_id'])
            ->where('role', 'mailbox')
            ->where('mailbox_provider', 'google')
            ->first();

        if ($mailbox === null) {
            return redirect()->route('login')->withErrors([
                'email' => 'Akun mailbox tidak ditemukan. Hubungi administrator.',
            ]);
        }

        try {
            $tokens = $oauth->exchangeCode((string) $request->query('code', ''));
            $googleUser = $oauth->userInfo($tokens['access_token']);
        } catch (RuntimeException $exception) {
            return redirect()->route('login')->withErrors(['email' => $exception->getMessage()]);
        }

        if (! hash_equals(Str::lower($mailbox->email), $googleUser['email'])) {
            return redirect()->route('login')->withErrors([
                'email' => 'Email Google yang dipilih tidak cocok dengan mailbox yang didaftarkan.',
            ]);
        }

        RateLimiter::clear('google-mailbox-oauth:'.$request->ip().'|'.Str::lower($mailbox->email));

        $mailbox->forceFill([
            'google_access_token' => $tokens['access_token'],
            'google_refresh_token' => $tokens['refresh_token'] ?? $mailbox->google_refresh_token,
            'google_token_expires_at' => now()->addSeconds($tokens['expires_in'] - 60),
            'google_connected_at' => now(),
            'provisioning_status' => 'active',
            'provisioning_error' => null,
        ])->save();

        Auth::login($mailbox);
        $request->session()->regenerate();

        return redirect()->route('inbox.index')->with('syncOnLogin', true)->with('status', 'Akun Google berhasil dihubungkan.');
    }
}
