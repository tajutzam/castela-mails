<?php

namespace Tests\Feature;

use App\Models\InboxMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MailboxWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_log_in_and_is_redirected_to_their_inbox(): void
    {
        $mailbox = User::factory()->create([
            'email' => 'owner@example.com',
            'password' => 'password',
            'role' => 'mailbox',
        ]);

        $response = $this->post('/login', [
            'email' => $mailbox->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('inbox.index'));
        $this->assertAuthenticatedAs($mailbox);
    }

    public function test_admin_can_create_update_and_delete_a_demo_mailbox(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $this->post(route('admin.mailboxes.store'), [
            'name' => 'Support Team',
            'email' => 'support@example.com',
            'password' => 'app-password-123',
            'password_confirmation' => 'app-password-123',
            'mailbox_password' => 'mail-password-123',
            'mailbox_password_confirmation' => 'mail-password-123',
        ])->assertRedirect(route('admin.mailboxes.index'));

        $mailbox = User::where('email', 'support@example.com')->firstOrFail();
        $this->assertSame('mailbox', $mailbox->role);
        $this->assertSame('demo', $mailbox->provisioning_status);
        $this->assertNotSame('mail-password-123', $mailbox->getRawOriginal('mailbox_password'));
        $this->assertSame('mail-password-123', Crypt::decryptString($mailbox->getRawOriginal('mailbox_password')));

        $this->put(route('admin.mailboxes.update', $mailbox), [
            'name' => 'Customer Support',
            'email' => 'support@example.com',
            'password' => '',
            'password_confirmation' => '',
            'mailbox_password' => '',
            'mailbox_password_confirmation' => '',
        ])->assertRedirect(route('admin.mailboxes.index'));

        $this->assertDatabaseHas('users', [
            'id' => $mailbox->id,
            'name' => 'Customer Support',
            'email' => 'support@example.com',
        ]);

        $this->delete(route('admin.mailboxes.destroy', $mailbox))
            ->assertRedirect(route('admin.mailboxes.index'));

        $this->assertDatabaseMissing('users', ['id' => $mailbox->id]);
    }

    public function test_cpanel_uapi_creates_a_live_mailbox_with_an_api_token(): void
    {
        config([
            'services.cpanel.enabled' => true,
            'services.cpanel.host' => 'cpanel.example.com',
            'services.cpanel.port' => 2083,
            'services.cpanel.username' => 'cpanel_user',
            'services.cpanel.api_token' => 'test-token',
            'services.cpanel.email_domain' => 'example.com',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://cpanel.example.com:2083/execute/Email/add_pop' => Http::response([
                'result' => ['status' => 1, 'data' => ['email' => 'support@example.com']],
            ]),
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.mailboxes.store'), [
            'name' => 'Support Team',
            'email' => 'support@example.com',
            'password' => 'app-password-123',
            'password_confirmation' => 'app-password-123',
            'mailbox_password' => 'mail-password-123',
            'mailbox_password_confirmation' => 'mail-password-123',
        ])->assertRedirect(route('admin.mailboxes.index'));

        $mailbox = User::where('email', 'support@example.com')->firstOrFail();
        $this->assertSame('active', $mailbox->provisioning_status);
        Http::assertSent(fn ($request): bool => $request->method() === 'POST'
            && $request->url() === 'https://cpanel.example.com:2083/execute/Email/add_pop'
            && $request->hasHeader('Authorization', 'cpanel cpanel_user:test-token')
            && $request->hasHeader('Content-Type', 'application/x-www-form-urlencoded')
            && $request['email'] === 'support'
            && $request['domain'] === 'example.com'
            && $request['password'] === 'mail-password-123');
    }

    public function test_admin_changes_a_live_mailbox_password_through_cpanel_before_saving_it(): void
    {
        config([
            'services.cpanel.enabled' => true,
            'services.cpanel.host' => 'cpanel.example.com',
            'services.cpanel.port' => 2083,
            'services.cpanel.username' => 'cpanel_user',
            'services.cpanel.api_token' => 'test-token',
            'services.cpanel.email_domain' => 'example.com',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://cpanel.example.com:2083/execute/Email/passwd_pop' => Http::response([
                'result' => ['status' => 1],
            ]),
        ]);
        $admin = User::factory()->create(['role' => 'admin']);
        $mailbox = User::factory()->create([
            'email' => 'support@example.com',
            'role' => 'mailbox',
            'provisioning_status' => 'active',
            'mailbox_password' => 'mailbox-password-123',
        ]);

        $this->actingAs($admin)->put(route('admin.mailboxes.update', $mailbox), [
            'name' => $mailbox->name,
            'email' => $mailbox->email,
            'password' => '',
            'password_confirmation' => '',
            'mailbox_password' => 'new-mailbox-password-456',
            'mailbox_password_confirmation' => 'new-mailbox-password-456',
        ])->assertRedirect(route('admin.mailboxes.index'));

        $this->assertSame('new-mailbox-password-456', $mailbox->fresh()->mailbox_password);
        Http::assertSent(fn ($request): bool => $request->url() === 'https://cpanel.example.com:2083/execute/Email/passwd_pop'
            && $request->hasHeader('Authorization', 'cpanel cpanel_user:test-token')
            && $request['email'] === 'support'
            && $request['password'] === 'new-mailbox-password-456');
    }

    public function test_cpanel_provisioning_rejects_an_email_outside_the_configured_domain(): void
    {
        config([
            'services.cpanel.enabled' => true,
            'services.cpanel.host' => 'cpanel.example.com',
            'services.cpanel.username' => 'cpanel_user',
            'services.cpanel.api_token' => 'test-token',
            'services.cpanel.email_domain' => 'example.com',
        ]);
        Http::preventStrayRequests();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->from(route('admin.mailboxes.create'))->post(route('admin.mailboxes.store'), [
            'name' => 'Support Team',
            'email' => 'support@other-domain.com',
            'password' => 'app-password-123',
            'password_confirmation' => 'app-password-123',
            'mailbox_password' => 'mail-password-123',
            'mailbox_password_confirmation' => 'mail-password-123',
        ])->assertRedirect(route('admin.mailboxes.create'))
            ->assertSessionHasErrors(['email' => 'Alamat email harus menggunakan domain yang dikonfigurasi untuk cPanel.']);

        $this->assertDatabaseMissing('users', ['email' => 'support@other-domain.com']);
    }

    public function test_deleting_a_live_mailbox_deletes_it_from_cpanel_first(): void
    {
        config([
            'services.cpanel.enabled' => true,
            'services.cpanel.host' => 'cpanel.example.com',
            'services.cpanel.username' => 'cpanel_user',
            'services.cpanel.api_token' => 'test-token',
            'services.cpanel.email_domain' => 'example.com',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://cpanel.example.com:2083/execute/Email/delete_pop' => Http::response([
                'result' => ['status' => 1],
            ]),
        ]);
        $admin = User::factory()->create(['role' => 'admin']);
        $mailbox = User::factory()->create([
            'email' => 'support@example.com',
            'role' => 'mailbox',
            'provisioning_status' => 'active',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.mailboxes.destroy', $mailbox))
            ->assertRedirect(route('admin.mailboxes.index'));

        $this->assertDatabaseMissing('users', ['id' => $mailbox->id]);
        Http::assertSent(fn ($request): bool => $request->url() === 'https://cpanel.example.com:2083/execute/Email/delete_pop'
            && $request['email'] === 'support'
            && $request['domain'] === 'example.com');
    }

    public function test_cpanel_provisioning_failure_does_not_leave_an_app_user(): void
    {
        config([
            'services.cpanel.enabled' => true,
            'services.cpanel.host' => 'cpanel.example.com',
            'services.cpanel.username' => 'cpanel_user',
            'services.cpanel.api_token' => 'test-token',
            'services.cpanel.email_domain' => 'example.com',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://cpanel.example.com:2083/execute/Email/add_pop' => Http::response([
                'result' => ['status' => 0, 'errors' => ['Mailbox quota exceeded.']],
            ]),
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->from(route('admin.mailboxes.create'))->post(route('admin.mailboxes.store'), [
            'name' => 'Support Team',
            'email' => 'support@example.com',
            'password' => 'app-password-123',
            'password_confirmation' => 'app-password-123',
            'mailbox_password' => 'mail-password-123',
            'mailbox_password_confirmation' => 'mail-password-123',
        ])->assertRedirect(route('admin.mailboxes.create'))
            ->assertSessionHasErrors(['email' => 'Mailbox quota exceeded.']);

        $this->assertDatabaseMissing('users', ['email' => 'support@example.com']);
    }

    public function test_admin_cannot_set_identical_application_and_mailbox_passwords(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->from(route('admin.mailboxes.create'))->post(route('admin.mailboxes.store'), [
            'name' => 'Support Team',
            'email' => 'support@example.com',
            'password' => 'shared-password-123',
            'password_confirmation' => 'shared-password-123',
            'mailbox_password' => 'shared-password-123',
            'mailbox_password_confirmation' => 'shared-password-123',
        ])->assertRedirect(route('admin.mailboxes.create'))
            ->assertSessionHasErrors('mailbox_password');

        $this->assertDatabaseMissing('users', ['email' => 'support@example.com']);
    }

    public function test_admin_cannot_delete_a_live_mailbox_while_cpanel_is_disabled(): void
    {
        config(['services.cpanel.enabled' => false]);
        Http::preventStrayRequests();
        $admin = User::factory()->create(['role' => 'admin']);
        $mailbox = User::factory()->create([
            'email' => 'support@example.com',
            'role' => 'mailbox',
            'provisioning_status' => 'active',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.mailboxes.index'))
            ->delete(route('admin.mailboxes.destroy', $mailbox))
            ->assertRedirect(route('admin.mailboxes.index'))
            ->assertSessionHasErrors('email');

        $this->assertModelExists($mailbox);
    }

    public function test_admin_cannot_change_a_live_mailbox_password_while_cpanel_is_disabled(): void
    {
        config(['services.cpanel.enabled' => false]);
        Http::preventStrayRequests();
        $admin = User::factory()->create(['role' => 'admin']);
        $mailbox = User::factory()->create([
            'email' => 'support@example.com',
            'role' => 'mailbox',
            'provisioning_status' => 'active',
            'mailbox_password' => 'mailbox-password-123',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.mailboxes.edit', $mailbox))
            ->put(route('admin.mailboxes.update', $mailbox), [
                'name' => $mailbox->name,
                'email' => $mailbox->email,
                'password' => '',
                'password_confirmation' => '',
                'mailbox_password' => 'new-mailbox-password-456',
                'mailbox_password_confirmation' => 'new-mailbox-password-456',
            ])
            ->assertRedirect(route('admin.mailboxes.edit', $mailbox))
            ->assertSessionHasErrors('mailbox_password');

        $this->assertSame('mailbox-password-123', $mailbox->fresh()->mailbox_password);
    }

    public function test_mailbox_user_cannot_access_admin_management(): void
    {
        $mailbox = User::factory()->create(['role' => 'mailbox']);

        $this->actingAs($mailbox)
            ->get(route('admin.mailboxes.index'))
            ->assertForbidden();
    }

    public function test_mailbox_user_only_sees_their_own_messages(): void
    {
        $owner = User::factory()->create(['role' => 'mailbox']);
        $otherMailbox = User::factory()->create(['role' => 'mailbox']);
        $ownMessage = InboxMessage::factory()->for($owner)->create(['subject' => 'Private message']);
        $otherMessage = InboxMessage::factory()->for($otherMailbox)->create(['subject' => 'Other private message']);

        $this->actingAs($owner)
            ->get(route('inbox.index'))
            ->assertOk()
            ->assertSee('Private message')
            ->assertDontSee('Other private message');

        $this->get(route('inbox.show', $otherMessage))->assertNotFound();
        $this->get(route('inbox.show', $ownMessage))->assertOk()->assertSee('Private message');
    }

    public function test_guest_is_redirected_to_login_when_opening_inbox(): void
    {
        $this->get(route('inbox.index'))
            ->assertRedirect(route('login'));
    }
}
