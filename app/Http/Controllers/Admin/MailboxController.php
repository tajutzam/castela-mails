<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InboxMessage;
use App\Models\User;
use App\Services\ImapInboxSyncService;
use App\Services\MailboxProvisioningException;
use App\Services\MailboxProvisioningService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class MailboxController extends Controller
{
    public function index(): InertiaResponse
    {
        $mailboxes = User::query()
            ->where('role', 'mailbox')
            ->withCount(['inboxMessages as message_count', 'inboxMessages as unread_count' => fn ($query) => $query->whereNull('read_at')])
            ->with(['magicLoginLinks' => fn ($query) => $query->where('expires_at', '>', now())->latest()->limit(1)])
            ->latest()
            ->paginate(10)
            ->through(fn (User $mailbox) => [
                'id' => $mailbox->id,
                'name' => $mailbox->name,
                'email' => $mailbox->email,
                'is_live' => $mailbox->provisioning_status === 'active',
                'provider' => $mailbox->mailbox_provider,
                'google_connected' => $mailbox->google_connected_at !== null,
                'message_count' => $mailbox->message_count,
                'unread_count' => $mailbox->unread_count,
                'has_magic_link' => $mailbox->magicLoginLinks->isNotEmpty(),
                'created_at' => $mailbox->created_at->format('d M Y'),
            ]);

        $totalMessages = InboxMessage::count();
        $cpanelEnabled = (bool) config('services.cpanel.enabled');
        $emailDomain = config('services.cpanel.email_domain');

        return Inertia::render('admin/mailboxes/Index', compact('mailboxes', 'totalMessages', 'cpanelEnabled', 'emailDomain'));
    }

    public function create(): InertiaResponse
    {
        return Inertia::render('admin/mailboxes/Create', [
            'cpanelEnabled' => (bool) config('services.cpanel.enabled'),
            'emailDomain' => config('services.cpanel.email_domain') ?: 'your-domain.com',
        ]);
    }

    public function store(Request $request, MailboxProvisioningService $provisioner): RedirectResponse
    {
        $validated = $request->validate([
            'provider' => ['sometimes', 'required', Rule::in(['google', 'cpanel'])],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => [Rule::requiredIf($request->input('provider', 'cpanel') === 'cpanel'), 'nullable', 'string', 'min:12', 'confirmed'],
        ]);

        $mailbox = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password'] ?? Str::random(48)),
            'role' => 'mailbox',
            'mailbox_provider' => $validated['provider'] ?? 'cpanel',
        ]);

        if (($validated['provider'] ?? 'cpanel') === 'google') {
            return redirect()->route('admin.mailboxes.index')
                ->with('status', 'Mailbox Google berhasil didaftarkan. Pengguna dapat menghubungkannya lewat tombol Google di halaman masuk.');
        }

        try {
            $provisioner->create($mailbox, $validated['email']);
        } catch (MailboxProvisioningException $exception) {
            $mailbox->delete();

            return back()->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors(['email' => $exception->getMessage()]);
        }

        $status = $mailbox->provisioning_status === 'active'
            ? 'Mailbox berhasil dibuat di cPanel.'
            : 'Akun demo berhasil dibuat. cPanel belum dikonfigurasi.';

        return redirect()->route('admin.mailboxes.index')->with('status', $status);
    }

    public function edit(User $mailbox): InertiaResponse
    {
        abort_unless($mailbox->role === 'mailbox', 404);

        return Inertia::render('admin/mailboxes/Edit', [
            'mailbox' => [
                'id' => $mailbox->id,
                'name' => $mailbox->name,
                'email' => $mailbox->email,
                'is_live' => $mailbox->provisioning_status === 'active',
                'provider' => $mailbox->mailbox_provider,
                'google_connected' => $mailbox->google_connected_at !== null,
            ],
        ]);
    }

    public function update(Request $request, User $mailbox, MailboxProvisioningService $provisioner): RedirectResponse
    {
        abort_unless($mailbox->role === 'mailbox', 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($mailbox->id),
                Rule::when($mailbox->provisioning_status === 'active' || $mailbox->google_connected_at !== null, [Rule::in([$mailbox->email])]),
            ],
            'password' => ['nullable', 'string', 'min:12', 'confirmed'],
        ]);

        $mailbox->name = $validated['name'];
        $mailbox->email = $validated['email'];

        if ($validated['password'] ?? false) {
            $mailbox->password = Hash::make($validated['password']);
        }

        $mailbox->save();

        return redirect()->route('admin.mailboxes.index')->with('status', 'Perubahan mailbox berhasil disimpan.');
    }

    public function destroy(User $mailbox, MailboxProvisioningService $provisioner): RedirectResponse
    {
        abort_unless($mailbox->role === 'mailbox', 404);

        if ($mailbox->mailbox_provider === 'google') {
            $mailbox->forceFill([
                'google_access_token' => null,
                'google_refresh_token' => null,
                'google_token_expires_at' => null,
                'google_connected_at' => null,
            ])->save();
        }

        try {
            $provisioner->delete($mailbox);
        } catch (MailboxProvisioningException $exception) {
            return back()->withErrors(['email' => $exception->getMessage()]);
        }

        $mailbox->delete();

        return redirect()->route('admin.mailboxes.index')->with('status', 'Mailbox berhasil dihapus.');
    }

    public function syncCpanel(MailboxProvisioningService $provisioner): RedirectResponse
    {
        try {
            $result = $provisioner->syncFromCpanel();
        } catch (MailboxProvisioningException $exception) {
            return back()->withErrors(['email' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.mailboxes.index')
            ->with('status', "Sync cPanel selesai: {$result['created']} akun baru ditambahkan, {$result['updated']} diperbarui.");
    }

    public function syncInbox(User $mailbox, ImapInboxSyncService $imapSync): RedirectResponse
    {
        abort_unless($mailbox->role === 'mailbox' && $mailbox->mailbox_provider === 'cpanel', 404);

        try {
            $count = $imapSync->syncForUser($mailbox);
        } catch (\Throwable $exception) {
            return back()->withErrors([
                'email' => "Gagal menarik inbox {$mailbox->email}: ".$exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('admin.mailboxes.index')
            ->with('status', "Sync inbox {$mailbox->email} selesai: {$count} pesan baru ditemukan.");
    }
}
