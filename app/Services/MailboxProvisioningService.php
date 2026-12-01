<?php

namespace App\Services;

use App\Models\User;

class MailboxProvisioningService
{
    public function __construct(
        private CpanelUapiMailboxProvisioner $cpanel,
        private DemoMailboxProvisioner $demo,
    ) {}

    public function create(User $mailbox, string $email, string $mailboxPassword): void
    {
        if (config('services.cpanel.enabled')) {
            $this->cpanel->create($email, $mailboxPassword);
            $status = 'active';
        } else {
            $this->demo->create($email, $mailboxPassword);
            $status = 'demo';
        }

        $mailbox->forceFill([
            'email' => $email,
            'mailbox_password' => $mailboxPassword,
            'provisioning_status' => $status,
            'provisioning_error' => null,
        ])->save();
    }

    public function delete(User $mailbox): void
    {
        if ($mailbox->provisioning_status !== 'active') {
            return;
        }

        if (! config('services.cpanel.enabled')) {
            throw new MailboxProvisioningException('Aktifkan kembali integrasi cPanel sebelum menghapus mailbox live.');
        }

        $this->cpanel->delete($mailbox->email);
    }

    public function changePassword(User $mailbox, string $mailboxPassword): void
    {
        if ($mailbox->provisioning_status === 'active') {
            if (! config('services.cpanel.enabled')) {
                throw new MailboxProvisioningException('Aktifkan kembali integrasi cPanel sebelum mengubah password mailbox live.');
            }

            $this->cpanel->changePassword($mailbox->email, $mailboxPassword);
        } else {
            $this->demo->create($mailbox->email, $mailboxPassword);
        }

        $mailbox->forceFill([
            'mailbox_password' => $mailboxPassword,
            'provisioning_error' => null,
        ])->save();
    }
}
