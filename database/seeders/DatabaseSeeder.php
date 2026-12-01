<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@castela.test'],
            [
                'name' => 'Admin Castela',
                'password' => 'password',
                'role' => 'admin',
            ],
        );

        $mailbox = User::firstOrCreate(
            ['email' => 'hello@castela.test'],
            [
                'name' => 'Castela Studio',
                'password' => 'password',
                'role' => 'mailbox',
            ],
        );

        if ($mailbox->inboxMessages()->exists()) {
            return;
        }

        $messages = [
            [
                'from_name' => 'Nadia Putri',
                'from_email' => 'nadia@studio.co',
                'subject' => 'Kolaborasi desain untuk proyek baru',
                'preview' => 'Halo! Kami sudah melihat portofolio Castela dan ingin mengajak tim kamu berdiskusi.',
                'body' => "Halo tim Castela,\n\nKami dari Studio Co sedang menyiapkan proyek identitas visual baru dan tertarik untuk berkolaborasi dengan tim kalian. Portofolio terbaru kalian terlihat sangat menarik.\n\nApakah minggu ini ada waktu untuk panggilan singkat? Kami bisa menyesuaikan jadwal.\n\nSalam hangat,\nNadia Putri\nCreative Lead, Studio Co",
                'received_at' => now()->subMinutes(18),
            ],
            [
                'from_name' => 'Raka Pratama',
                'from_email' => 'raka@ruangkerja.id',
                'subject' => 'Re: Proposal website Ruang Kerja',
                'preview' => 'Terima kasih, proposalnya sudah kami terima. Ada satu pertanyaan tentang timeline.',
                'body' => "Halo Castela,\n\nTerima kasih sudah mengirimkan proposalnya. Kami sudah membacanya dan tertarik untuk melanjutkan.\n\nSebelum kita mulai, apakah timeline pengerjaan bisa disesuaikan menjadi sekitar enam minggu?\n\nTerima kasih,\nRaka",
                'received_at' => now()->subHours(2),
                'read_at' => now()->subHour(),
            ],
            [
                'from_name' => 'Figma',
                'from_email' => 'updates@figma.com',
                'subject' => 'Your weekly design digest is here',
                'preview' => 'Catch up on the latest files, comments, and activity from your team.',
                'body' => "Hi Castela Studio,\n\nHere's what happened in your team this week.\n\n• 3 new comments on Brand refresh\n• 2 files shared with you\n• Your team has 4 new community resources\n\nSee you in Figma!",
                'received_at' => now()->subDay(),
                'read_at' => now()->subHours(20),
            ],
            [
                'from_name' => 'Dimas from Paperplane',
                'from_email' => 'dimas@paperplane.co',
                'subject' => 'Invoice #INV-2025-084',
                'preview' => 'Invoice untuk pekerjaan bulan ini sudah tersedia. Terlampir detailnya.',
                'body' => "Halo Castela,\n\nInvoice untuk pekerjaan bulan ini sudah tersedia. Kamu bisa membalas email ini jika membutuhkan detail tambahan.\n\nTerima kasih atas kerja samanya!\nDimas",
                'received_at' => now()->subDays(2),
                'read_at' => now()->subDays(2),
            ],
            [
                'from_name' => 'Mailchimp',
                'from_email' => 'hello@mailchimp.com',
                'subject' => 'A few ideas for your next campaign',
                'preview' => 'A little inspiration to help your next newsletter stand out.',
                'body' => "Hello there,\n\nYour next great campaign starts with a small idea. Explore what's new and make something your audience will love.\n\nHappy creating!\nThe Mailchimp Team",
                'received_at' => now()->subDays(3),
                'read_at' => now()->subDays(3),
            ],
        ];

        foreach ($messages as $message) {
            $mailbox->inboxMessages()->create($message);
        }
    }
}
