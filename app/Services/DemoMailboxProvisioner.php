<?php

namespace App\Services;

class DemoMailboxProvisioner
{
    public function create(string $email, string $password): void
    {
        if (config('app.env') !== 'local' && ! app()->environment('testing')) {
            throw new MailboxProvisioningException('Mode demo hanya boleh digunakan di local atau testing.');
        }
    }
}
