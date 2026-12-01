<?php

namespace Tests\Feature;

use App\Models\InboxMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_inbox_shows_latest_otp_code_from_claude(): void
    {
        $mailbox = User::factory()->create(['role' => 'mailbox']);
        InboxMessage::factory()->for($mailbox)->create([
            'from_email' => 'no-reply@anthropic.com',
            'subject' => 'Your Claude verification code',
            'body' => 'Enter this code: 482913 to activate your account.',
            'received_at' => now(),
        ]);

        $this->actingAs($mailbox)->get(route('inbox.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('inbox/Index')
                ->where('latestOtp.otp_code', '482913')
                ->where('isSpam', false));
    }

    public function test_message_page_passes_sanitized_html_document_to_the_sandboxed_frame(): void
    {
        $mailbox = User::factory()->create(['role' => 'mailbox']);
        $message = InboxMessage::factory()->for($mailbox)->create([
            'body' => 'Teks biasa',
            'body_html' => '<p>Halo <strong>dunia</strong></p>',
        ]);

        $this->actingAs($mailbox)->get(route('inbox.show', $message))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('inbox/Show')
                ->where('message.id', $message->id)
                ->whereNot('message.email_document', null));
    }

    public function test_first_login_defers_inbox_sync_to_the_progress_modal(): void
    {
        $mailbox = User::factory()->create([
            'role' => 'mailbox',
            'provisioning_status' => 'active',
        ]);

        $this->post('/login', [
            'email' => $mailbox->email,
            'password' => 'password',
        ])->assertRedirect(route('inbox.index'))
            ->assertSessionHas('syncOnLogin', true);
    }

    public function test_flagged_inbox_page_skips_sync_and_tells_the_frontend_to_start_it(): void
    {
        $mailbox = User::factory()->create([
            'role' => 'mailbox',
            'provisioning_status' => 'active',
        ]);

        $this->actingAs($mailbox)
            ->withSession(['syncOnLogin' => true])
            ->get(route('inbox.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('inbox/Index')
                ->where('syncOnLogin', true));
    }

    public function test_spam_messages_are_listed_only_on_the_spam_page(): void
    {
        $mailbox = User::factory()->create(['role' => 'mailbox']);
        $inboxMessage = InboxMessage::factory()->for($mailbox)->create(['subject' => 'Rapat besok', 'is_spam' => false]);
        $spamMessage = InboxMessage::factory()->for($mailbox)->create(['subject' => 'Hadiah untuk Anda', 'is_spam' => true]);

        $this->actingAs($mailbox)->get(route('inbox.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('inbox/Index')
                ->where('isSpam', false)
                ->has('messages.data', 1)
                ->where('messages.data.0.subject', $inboxMessage->subject));

        $this->actingAs($mailbox)->get(route('inbox.spam'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('inbox/Index')
                ->where('isSpam', true)
                ->has('messages.data', 1)
                ->where('messages.data.0.subject', $spamMessage->subject));
    }

    public function test_dashboard_summarizes_inbox_spam_and_latest_otp(): void
    {
        $mailbox = User::factory()->create(['role' => 'mailbox']);
        InboxMessage::factory()->for($mailbox)->create(['from_email' => 'no-reply@anthropic.com', 'subject' => 'Your Claude verification code', 'body' => 'Enter this code: 482913', 'received_at' => now()]);
        InboxMessage::factory()->for($mailbox)->create(['is_spam' => true]);

        $this->actingAs($mailbox)->get(route('inbox.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('inbox/Dashboard')
                ->where('spamCount', 1)
                ->where('latestOtp.otp_code', '482913'));
    }
}
