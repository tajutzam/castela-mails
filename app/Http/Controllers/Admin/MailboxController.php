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
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MailboxController extends Controller
{
    public function index(): View
    {
        $mailboxes = User::query()
            ->where('role', 'mailbox')
            ->withCount(['inboxMessages as message_count', 'inboxMessages as unread_count' => fn ($query) => $query->whereNull('read_at')])
            ->with(['magicLoginLinks' => fn ($query) => $query->whereNull('used_at')->where('expires_at', '>', now())->latest()->limit(1)])
            ->latest()
            ->paginate(10);

        $totalMessages = InboxMessage::count();
        $cpanelEnabled = (bool) config('services.cpanel.enabled');

        return view('admin.mailboxes.index', compact('mailboxes', 'totalMessages', 'cpanelEnabled'));
    }

    public function create(): View
    {
        return view('admin.mailboxes.create');
    }

    public function store(Request $request, MailboxProvisioningService $provisioner): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'mailbox_password' => ['required', 'string', 'min:12', 'confirmed', 'different:password'],
        ]);

        $mailbox = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'mailbox',
        ]);

        try {
            $provisioner->create($mailbox, $validated['email'], $validated['mailbox_password']);
        } catch (MailboxProvisioningException $exception) {
            $mailbox->delete();

            return back()->withInput($request->except(['password', 'password_confirmation', 'mailbox_password', 'mailbox_password_confirmation']))
                ->withErrors(['email' => $exception->getMessage()]);
        }

        $status = $mailbox->provisioning_status === 'active'
            ? 'Mailbox berhasil dibuat di cPanel.'
            : 'Akun demo berhasil dibuat. cPanel belum dikonfigurasi.';

        return redirect()->route('admin.mailboxes.index')->with('status', $status);
    }

    public function edit(User $mailbox): View
    {
        abort_unless($mailbox->role === 'mailbox', 404);

        return view('admin.mailboxes.edit', compact('mailbox'));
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
                Rule::when($mailbox->provisioning_status === 'active', [Rule::in([$mailbox->email])]),
            ],
            'password' => ['nullable', 'string', 'min:12', 'confirmed'],
            'mailbox_password' => ['nullable', 'string', 'min:12', 'confirmed', 'different:password'],
        ]);

        if ($validated['mailbox_password'] ?? false) {
            try {
                $provisioner->changePassword($mailbox, $validated['mailbox_password']);
            } catch (MailboxProvisioningException $exception) {
                return back()->withInput($request->except(['password', 'password_confirmation', 'mailbox_password', 'mailbox_password_confirmation']))
                    ->withErrors(['mailbox_password' => $exception->getMessage()]);
            }
        }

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
        abort_unless($mailbox->role === 'mailbox', 404);

        if (blank($mailbox->mailbox_password)) {
            return back()->withErrors([
                'email' => "Password mailbox untuk {$mailbox->email} belum diisi. Klik Edit lalu isi Mailbox Password terlebih dahulu.",
            ]);
        }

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
