<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\CpanelUapiMailboxProvisioner;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CpanelMailboxUserSeeder extends Seeder
{
    public function run(CpanelUapiMailboxProvisioner $provisioner): void
    {
        $mailboxes = $provisioner->listMailboxes();

        $defaultWebPassword = 'Rahasia123!@#';

        foreach ($mailboxes as $item) {
            $email = $item['email'] ?? null;

            if (! is_string($email) || ! str_contains($email, '@')) {
                continue;
            }

            if (str_starts_with($email, 'Main Account')) {
                continue;
            }

            $localPart = explode('@', $email)[0];

            User::updateOrCreate(
                ['email' => Str::lower($email)],
                [
                    'name' => Str::headline($localPart),
                    'password' => Hash::make($defaultWebPassword),
                    'provisioning_status' => 'active',
                    'provisioning_error' => null,
                    'mailbox_password' => null,
                ]
            );
        }

        $this->command->info(count($mailboxes).' akun email dari cPanel berhasil disinkronkan ke tabel users.');
    }
}
