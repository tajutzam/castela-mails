<?php

namespace Tests\Feature;

use App\Models\InboxMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GoogleMailboxConnectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['inertia.ssr.enabled' => false]);
        config([
            'services.google.client_id' => 'google-client-id',
            'services.google.client_secret' => 'google-client-secret',
            'services.google.redirect_uri' => 'https://castela.test/google/callback',
        ]);
    }

    public function test_registered_google_mailbox_can_begin_oauth_with_scoped_state(): void
    {
        $mailbox = User::factory()->create([
            'email' => 'owner@gmail.com',
            'role' => 'mailbox',
            'mailbox_provider' => 'google',
        ]);

        $response = $this->get(route('google-mailbox.login', ['email' => $mailbox->email]));

        $response->assertRedirect();
        $authorizationUrl = $response->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $authorizationUrl);
        parse_str((string) parse_url($authorizationUrl, PHP_URL_QUERY), $authorizationQuery);
        $this->assertSame('https://castela.test/google/callback', $authorizationQuery['redirect_uri']);
        $this->assertSame('https://www.googleapis.com/auth/gmail.readonly', explode(' ', $authorizationQuery['scope'])[2]);
        $this->assertNotEmpty($authorizationQuery['state']);
        $this->assertSame($mailbox->id, session('google_mailbox_oauth.mailbox_id'));
        $this->assertSame($authorizationQuery['state'], session('google_mailbox_oauth.state'));
    }

    public function test_admin_can_start_google_oauth_for_a_registered_google_mailbox(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $mailbox = User::factory()->create([
            'email' => 'owner@gmail.com',
            'role' => 'mailbox',
            'mailbox_provider' => 'google',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.mailboxes.google-login', $mailbox));

        $response->assertRedirect();
        $authorizationUrl = $response->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $authorizationUrl);
        parse_str((string) parse_url($authorizationUrl, PHP_URL_QUERY), $authorizationQuery);
        $this->assertSame($mailbox->id, session('google_mailbox_oauth.mailbox_id'));
        $this->assertNotEmpty($authorizationQuery['state']);
    }

    public function test_admin_cannot_start_google_oauth_for_a_non_google_mailbox(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $mailbox = User::factory()->create([
            'role' => 'mailbox',
            'mailbox_provider' => 'cpanel',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.mailboxes.google-login', $mailbox))
            ->assertNotFound();
    }

    public function test_unregistered_google_mailbox_cannot_begin_oauth(): void
    {
        $this->get(route('google-mailbox.login', ['email' => 'unknown@gmail.com']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertNull(session('google_mailbox_oauth'));
    }

    public function test_google_callback_rejects_an_invalid_or_replayed_state_without_calling_google(): void
    {
        Http::preventStrayRequests();
        $mailbox = User::factory()->create([
            'email' => 'owner@gmail.com',
            'role' => 'mailbox',
            'mailbox_provider' => 'google',
        ]);

        $this->withSession(['google_mailbox_oauth' => ['state' => 'expected-state', 'mailbox_id' => $mailbox->id]])
            ->get(route('google-mailbox.callback', ['state' => 'wrong-state', 'code' => 'authorization-code']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertNull($mailbox->fresh()->google_connected_at);
        $this->assertNull(session('google_mailbox_oauth'));
    }

    public function test_google_callback_rejects_an_email_that_does_not_match_the_registered_mailbox(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'access-token',
                'refresh_token' => 'refresh-token',
                'expires_in' => 3600,
            ]),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'email' => 'other@gmail.com',
                'email_verified' => true,
            ]),
        ]);
        $mailbox = User::factory()->create([
            'email' => 'owner@gmail.com',
            'role' => 'mailbox',
            'mailbox_provider' => 'google',
        ]);

        $this->withSession(['google_mailbox_oauth' => ['state' => 'valid-state', 'mailbox_id' => $mailbox->id]])
            ->get(route('google-mailbox.callback', ['state' => 'valid-state', 'code' => 'authorization-code']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertNull($mailbox->fresh()->google_connected_at);
        $this->assertGuest();
    }

    public function test_google_callback_connects_the_verified_matching_account_and_encrypts_tokens(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'access-token',
                'refresh_token' => 'refresh-token',
                'expires_in' => 3600,
            ]),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'email' => 'OWNER@gmail.com',
                'email_verified' => true,
            ]),
        ]);
        $mailbox = User::factory()->create([
            'email' => 'owner@gmail.com',
            'role' => 'mailbox',
            'mailbox_provider' => 'google',
            'provisioning_status' => 'demo',
        ]);

        $this->withSession(['google_mailbox_oauth' => ['state' => 'valid-state', 'mailbox_id' => $mailbox->id]])
            ->get(route('google-mailbox.callback', ['state' => 'valid-state', 'code' => 'authorization-code']))
            ->assertRedirect(route('inbox.index'))
            ->assertSessionHas('syncOnLogin', true)
            ->assertSessionHas('status', 'Akun Google berhasil dihubungkan.');

        $storedMailbox = $mailbox->fresh();
        $this->assertAuthenticatedAs($storedMailbox);
        $this->assertSame('access-token', $storedMailbox->google_access_token);
        $this->assertSame('refresh-token', $storedMailbox->google_refresh_token);
        $this->assertSame('active', $storedMailbox->provisioning_status);
        $this->assertNotNull($storedMailbox->google_connected_at);
        $this->assertStringNotContainsString('access-token', $storedMailbox->getRawOriginal('google_access_token'));
        $this->assertStringNotContainsString('refresh-token', $storedMailbox->getRawOriginal('google_refresh_token'));
    }

    public function test_google_sync_route_only_allows_connected_google_mailbox_users(): void
    {
        Http::preventStrayRequests();
        $mailbox = User::factory()->create([
            'role' => 'mailbox',
            'mailbox_provider' => 'google',
        ]);

        $this->actingAs($mailbox)->withHeader('Sec-Fetch-Site', 'same-origin')->post(route('google-mailbox.sync'))
            ->assertRedirect(route('inbox.index'))
            ->assertSessionHasErrors('sync');

        $this->assertDatabaseCount('inbox_messages', 0);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('google-mailbox.sync'))->assertNotFound();
    }

    public function test_google_sync_stores_new_messages_and_deduplicates_repeated_gmail_ids(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://gmail.googleapis.com/gmail/v1/users/me/messages/gmail-message-1*' => Http::response([
                'raw' => base64_encode("From: Sender <sender@example.com>\r\nSubject: Hello from Gmail\r\nDate: Mon, 1 Dec 2025 10:00:00 +0000\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\nGmail message body"),
                'internalDate' => '1764583200000',
            ]),
            'https://gmail.googleapis.com/gmail/v1/users/me/messages*' => Http::response(['messages' => [['id' => 'gmail-message-1']]]),
        ]);
        $mailbox = User::factory()->create([
            'role' => 'mailbox',
            'mailbox_provider' => 'google',
            'google_access_token' => 'access-token',
            'google_connected_at' => now(),
            'google_token_expires_at' => now()->addHour(),
        ]);

        $this->actingAs($mailbox)->withHeader('Sec-Fetch-Site', 'same-origin')->post(route('google-mailbox.sync'))
            ->assertRedirect(route('inbox.index'))
            ->assertSessionHas('status', 'Sinkronisasi Gmail selesai: 1 email baru ditemukan.');
        $this->actingAs($mailbox)->withHeader('Sec-Fetch-Site', 'same-origin')->post(route('google-mailbox.sync'))
            ->assertRedirect(route('inbox.index'))
            ->assertSessionHas('status', 'Sinkronisasi Gmail selesai: 0 email baru ditemukan.');

        $this->assertDatabaseCount('inbox_messages', 1);
        $this->assertDatabaseHas('inbox_messages', [
            'user_id' => $mailbox->id,
            'message_id' => 'gmail-message-1',
            'subject' => 'Hello from Gmail',
            'body' => 'Gmail message body',
            'received_at' => '2025-12-01 10:00:00',
        ]);
        Http::assertSentCount(3);
    }

    public function test_gmail_sync_fetches_at_most_the_ten_latest_messages_per_request(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://gmail.googleapis.com/gmail/v1/users/me/messages/message-*' => fn ($request) => Http::response([
                'raw' => base64_encode('From: Sender <sender-'.basename(parse_url($request->url(), PHP_URL_PATH))."@example.com>\r\nSubject: Latest Gmail message\r\nDate: Mon, 1 Dec 2025 10:00:00 +0000\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\nGmail message body"),
            ]),
            'https://gmail.googleapis.com/gmail/v1/users/me/messages*' => Http::response([
                'messages' => collect(range(1, 12))->map(fn (int $id): array => ['id' => 'message-'.$id])->all(),
            ]),
        ]);
        $mailbox = User::factory()->create([
            'role' => 'mailbox',
            'mailbox_provider' => 'google',
            'google_access_token' => 'access-token',
            'google_connected_at' => now(),
            'google_token_expires_at' => now()->addHour(),
        ]);

        $this->actingAs($mailbox)->withHeader('Sec-Fetch-Site', 'same-origin')->post(route('google-mailbox.sync'))
            ->assertRedirect(route('inbox.index'))
            ->assertSessionHas('status', 'Sinkronisasi Gmail selesai: 10 email baru ditemukan.');

        $this->assertDatabaseCount('inbox_messages', 10);
        Http::assertSent(fn ($request): bool => parse_url($request->url(), PHP_URL_PATH) === '/gmail/v1/users/me/messages'
            && $request['maxResults'] === 10);
        Http::assertSentCount(11);
    }

    public function test_gmail_sync_refreshes_an_expired_access_token_before_fetching_messages(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'refreshed-access-token',
                'expires_in' => 3600,
            ]),
            'https://gmail.googleapis.com/gmail/v1/users/me/messages*' => Http::response(['messages' => []]),
        ]);
        $mailbox = User::factory()->create([
            'role' => 'mailbox',
            'mailbox_provider' => 'google',
            'google_access_token' => 'expired-access-token',
            'google_refresh_token' => 'refresh-token',
            'google_connected_at' => now(),
            'google_token_expires_at' => now()->subMinute(),
        ]);

        $this->actingAs($mailbox)->withHeader('Sec-Fetch-Site', 'same-origin')->post(route('google-mailbox.sync'))
            ->assertRedirect(route('inbox.index'))
            ->assertSessionHas('status', 'Sinkronisasi Gmail selesai: 0 email baru ditemukan.');

        $this->assertSame('refreshed-access-token', $mailbox->fresh()->google_access_token);
        Http::assertSent(fn ($request): bool => parse_url($request->url(), PHP_URL_PATH) === '/gmail/v1/users/me/messages'
            && $request->hasHeader('Authorization', 'Bearer refreshed-access-token'));
    }

    public function test_google_email_is_not_synced_when_mailbox_is_not_connected(): void
    {
        Http::preventStrayRequests();
        $mailbox = User::factory()->create([
            'role' => 'mailbox',
            'mailbox_provider' => 'google',
            'google_connected_at' => null,
        ]);
        InboxMessage::factory()->for($mailbox)->create();

        $this->actingAs($mailbox)
            ->get(route('inbox.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('inbox/Index')
                ->has('messages.data', 1));
    }
}
