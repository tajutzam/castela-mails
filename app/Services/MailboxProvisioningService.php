<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class MailboxProvisioningService
{
    public const MAILBOX_PASSWORD = 'Rahasia123!@#';

    public function __construct(
        private CpanelUapiMailboxProvisioner $cpanel,
        private DemoMailboxProvisioner $demo,
    ) {}

    public function create(User $mailbox, string $email): void
    {
        $mailbox->forceFill(['mailbox_provider' => 'cpanel'])->save();

        if (config('services.cpanel.enabled')) {
            $this->cpanel->create($email, self::MAILBOX_PASSWORD);
            $status = 'active';
        } else {
            $this->demo->create($email, self::MAILBOX_PASSWORD);
            $status = 'demo';
        }

        $mailbox->forceFill([
            'email' => $email,
            'provisioning_status' => $status,
            'provisioning_error' => null,
        ])->save();
    }

    public function delete(User $mailbox): void
    {
        if ($mailbox->mailbox_provider !== 'cpanel' || $mailbox->provisioning_status !== 'active') {
            return;
        }

        if (! config('services.cpanel.enabled')) {
            throw new MailboxProvisioningException('Aktifkan kembali integrasi cPanel sebelum menghapus mailbox live.');
        }

        $this->cpanel->delete($mailbox->email);
    }

    /**
     * Sinkronisasi akun email yang sudah ada di cPanel ke tabel users (role = mailbox).
     *
     * @return array{created: int, updated: int}
     */
    public function syncFromCpanel(): array
    {
        if (! config('services.cpanel.enabled')) {
            throw new MailboxProvisioningException('Aktifkan integrasi cPanel terlebih dahulu sebelum sinkronisasi.');
        }

        $mailboxes = $this->cpanel->listMailboxes();
        $created = 0;
        $updated = 0;

        foreach ($mailboxes as $item) {
            $email = $item['email'] ?? null;

            if (! is_string($email) || ! str_contains($email, '@') || str_starts_with($email, 'Main Account')) {
                continue;
            }

            $normalizedEmail = Str::lower(trim($email));
            $localPart = explode('@', $normalizedEmail)[0];

            $existing = User::where('email', $normalizedEmail)->first();

            if ($existing?->mailbox_provider === 'google') {
                continue;
            }

            if ($existing) {
                $existing->forceFill([
                    'role' => 'mailbox',
                    'mailbox_provider' => 'cpanel',
                    'provisioning_status' => 'active',
                    'provisioning_error' => null,
                ])->save();
                $updated++;
            } else {
                User::create([
                    'name' => Str::headline($localPart),
                    'email' => $normalizedEmail,
                    'password' => Hash::make(Str::random(24)), // Login via Magic Link atau di-reset admin
                    'role' => 'mailbox',
                    'mailbox_provider' => 'cpanel',
                    'provisioning_status' => 'active',
                    'provisioning_error' => null,
                ]);
                $created++;
            }
        }

        return ['created' => $created, 'updated' => $updated];
    }
}
