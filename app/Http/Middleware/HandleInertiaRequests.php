<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'mailboxCounts' => fn () => $request->user()?->role === 'mailbox'
                ? $request->user()->inboxMessageCounts()
                : null,
            'auth' => [
                'user' => $request->user() === null ? null : [
                    'name' => $request->user()->name,
                    'email' => $request->user()->email,
                    'isAdmin' => $request->user()->isAdmin(),
                    'isLiveMailbox' => $request->user()->provisioning_status === 'active' && $request->user()->mailbox_provider === 'cpanel',
                    'mailboxProvider' => $request->user()->mailbox_provider,
                    'googleConnected' => $request->user()->google_connected_at !== null,
                ],
            ],
            'status' => fn () => $request->session()->get('status'),
            'magicLoginUsed' => fn () => (bool) $request->session()->get('magic_login_used', false),
            'magicLoginExpiresAt' => fn () => $request->session()->get('magic_login_expires_at'),
            'syncOnLogin' => fn () => (bool) $request->session()->get('syncOnLogin', false),
        ];
    }
}
