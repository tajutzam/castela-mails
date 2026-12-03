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

    public function test_inbox_displays_email_without_extracting_a_separate_otp_code(): void
    {
        $mailbox = User::factory()->create(['role' => 'mailbox']);
        $message = InboxMessage::factory()->for($mailbox)->create([
            'from_email' => 'no-reply@example.com',
            'subject' => 'Your verification code',
            'body' => 'Enter this code: 482913 to activate your account.',
            'read_at' => null,
            'received_at' => now(),
        ]);
        $readMessage = InboxMessage::factory()->for($mailbox)->create([
            'subject' => 'Read message',
            'read_at' => now()->subMinute(),
            'received_at' => now()->subMinute(),
        ]);

        $this->actingAs($mailbox)->get(route('inbox.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('inbox/Index')
                ->where('isSpam', false)
                ->where('messages.data.0.subject', $message->subject)
                ->where('messages.data.0.is_read', false)
                ->where('messages.data.1.subject', $readMessage->subject)
                ->where('messages.data.1.is_read', true)
                ->missing('latestOtp')
                ->missing('messages.data.0.otp_code'));
    }

    public function test_received_email_time_is_displayed_in_wib(): void
    {
        $mailbox = User::factory()->create(['role' => 'mailbox']);
        $message = InboxMessage::factory()->for($mailbox)->create([
            'received_at' => '2026-12-02 17:34:00',
        ]);

        $this->actingAs($mailbox)->get(route('inbox.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('inbox/Index')
                ->where('messages.data.0.received_human', '2026-12-02T17:34:00+00:00'));

        $this->actingAs($mailbox)->get(route('inbox.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('inbox/Dashboard')
                ->where('recentMessages.0.received_human', '2026-12-02T17:34:00+00:00'));

        $this->actingAs($mailbox)->get(route('inbox.show', $message))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('inbox/Show')
                ->where('message.received_at', '03 Dec 2026, 00:34')
                ->where('message.received_iso', '2026-12-02T17:34:00+00:00'));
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
                ->where('message.body', 'Teks biasa')
                ->where('message.email_document', fn (string $document) => str_contains($document, '<p>Halo <strong>dunia</strong></p>')));
    }

    public function test_first_login_defers_inbox_sync_to_the_progress_modal(): void
    {
        $mailbox = User::factory()->create([
            'role' => 'mailbox',
            'provisioning_status' => 'active',
        ]);

        $this->withHeader('Sec-Fetch-Site', 'same-origin')->post('/login', [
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

    public function test_sidebar_counts_inbox_spam_and_archive_messages(): void
    {
        $mailbox = User::factory()->create(['role' => 'mailbox']);
        InboxMessage::factory()->for($mailbox)->create();
        InboxMessage::factory()->for($mailbox)->create(['is_spam' => true]);
        InboxMessage::factory()->for($mailbox)->create(['archived_at' => now()]);

        $this->actingAs($mailbox)->get(route('inbox.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('mailboxCounts.inbox', 1)
                ->where('mailboxCounts.spam', 1)
                ->where('mailboxCounts.archive', 1));
    }

    public function test_dashboard_summarizes_inbox_spam_and_archived_messages(): void
    {
        $mailbox = User::factory()->create(['role' => 'mailbox']);
        InboxMessage::factory()->for($mailbox)->create();
        InboxMessage::factory()->for($mailbox)->create(['is_spam' => true]);
        InboxMessage::factory()->for($mailbox)->create(['archived_at' => now()]);

        $this->actingAs($mailbox)->get(route('inbox.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('inbox/Dashboard')
                ->where('inboxTotal', 1)
                ->where('spamCount', 1)
                ->where('archivedCount', 1));
    }

    public function test_user_can_archive_and_restore_only_their_own_email(): void
    {
        $mailbox = User::factory()->create(['role' => 'mailbox']);
        $otherMailbox = User::factory()->create(['role' => 'mailbox']);
        $message = InboxMessage::factory()->for($mailbox)->create(['archived_at' => null]);
        $otherMessage = InboxMessage::factory()->for($otherMailbox)->create();

        $this->actingAs($mailbox)
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->patch(route('inbox.archive-message', $message))
            ->assertRedirect(route('inbox.index'));

        $this->assertNotNull($message->fresh()->archived_at);
        $this->get(route('inbox.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('messages.data', 0));
        $this->get(route('inbox.archive'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('isArchived', true)
                ->has('messages.data', 1)
                ->where('messages.data.0.id', $message->id));

        $this->patch(route('inbox.restore-message', $message))
            ->assertRedirect(route('inbox.archive'));

        $this->assertNull($message->fresh()->archived_at);
        $this->patch(route('inbox.archive-message', $otherMessage))->assertNotFound();
        $this->assertNull($otherMessage->fresh()->archived_at);
    }
}
