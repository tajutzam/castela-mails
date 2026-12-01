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
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class MagicLoginLinkController extends Controller
{
    private const int MAX_DURATION_MINUTES = 43200;

    /** @var array<string, array{minutes: int, label: string}> */
    private const array DURATION_UNITS = [
        'minutes' => ['minutes' => 1, 'label' => 'menit'],
        'hours' => ['minutes' => 60, 'label' => 'jam'],
        'days' => ['minutes' => 1440, 'label' => 'hari'],
    ];

    public function store(Request $request, User $mailbox): InertiaResponse
    {
        abort_unless($mailbox->role === 'mailbox', 404);

        $validated = $request->validate([
            'duration' => ['required', 'integer', 'min:1'],
            'unit' => ['required', Rule::in(array_keys(self::DURATION_UNITS))],
        ]);

        $unit = self::DURATION_UNITS[$validated['unit']];
        $durationMinutes = (int) $validated['duration'] * $unit['minutes'];

        if ($durationMinutes > self::MAX_DURATION_MINUTES) {
            throw ValidationException::withMessages([
                'duration' => 'Durasi link maksimal 30 hari.',
            ]);
        }

        $token = Str::random(64);

        $magicLoginLink = DB::transaction(function () use ($mailbox, $request, $token, $durationMinutes): MagicLoginLink {
            $lockedMailbox = User::query()->whereKey($mailbox->id)->lockForUpdate()->firstOrFail();
            $lockedMailbox->magicLoginLinks()->delete();

            return $lockedMailbox->magicLoginLinks()->create([
                'created_by' => $request->user()->id,
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addMinutes($durationMinutes),
            ]);
        });

        $url = URL::temporarySignedRoute(
            'magic-login.confirm',
            $magicLoginLink->expires_at,
            ['token' => $token],
        );

        return Inertia::render('admin/mailboxes/MagicLink', [
            'mailbox' => [
                'name' => $mailbox->name,
                'email' => $mailbox->email,
            ],
            'url' => $url,
            'durationLabel' => $validated['duration'].' '.$unit['label'],
            'expiresAt' => $magicLoginLink->expires_at->format('d M Y H:i'),
        ]);
    }

    public function revoke(User $mailbox): RedirectResponse
    {
        abort_unless($mailbox->role === 'mailbox', 404);

        $mailbox->magicLoginLinks()->delete();

        return redirect()->route('admin.mailboxes.index')->with('status', 'Link login mailbox berhasil dicabut.');
    }
}
