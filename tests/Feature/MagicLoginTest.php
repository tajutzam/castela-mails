<?php

namespace Tests\Feature;

use App\Models\MagicLoginLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MagicLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_generate_a_ten_minute_reusable_link_for_a_mailbox(): void
    {
        $this->freezeTime();
        $admin = User::factory()->create(['role' => 'admin']);
        $mailbox = User::factory()->create(['role' => 'mailbox']);

        $response = $this->actingAs($admin)
            ->post(route('admin.mailboxes.magic-link.store', $mailbox), ['duration' => 10, 'unit' => 'minutes']);

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/mailboxes/MagicLink')
                ->where('mailbox.email', $mailbox->email)
                ->has('url'));

        $magicLoginLink = MagicLoginLink::query()->sole();
        $this->assertSame($admin->id, $magicLoginLink->created_by);
        $this->assertSame(now()->addMinutes(10)->toDateTimeString(), $magicLoginLink->expires_at->toDateTimeString());
        $this->assertSame(64, strlen($magicLoginLink->token_hash));
        $url = $response->viewData('page')['props']['url'];
        $token = basename((string) parse_url($url, PHP_URL_PATH));
        $this->assertSame(32, strlen($token));
        $this->assertSame($magicLoginLink->token_hash, hash('sha256', $token));
        $this->assertSame('', (string) parse_url($url, PHP_URL_QUERY));
    }

    public function test_admin_can_generate_a_link_with_custom_duration(): void
    {
        $this->freezeTime();
        $admin = User::factory()->create(['role' => 'admin']);
        $mailbox = User::factory()->create(['role' => 'mailbox']);

        $response = $this->actingAs($admin)
            ->post(route('admin.mailboxes.magic-link.store', $mailbox), ['duration' => 2, 'unit' => 'hours'])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/mailboxes/MagicLink')
                ->where('durationLabel', '2 jam'));

        $magicLoginLink = MagicLoginLink::query()->sole();
        $this->assertSame(now()->addHours(2)->toDateTimeString(), $magicLoginLink->expires_at->toDateTimeString());
        $this->assertStringStartsWith('/magic-login/', (string) parse_url($response->viewData('page')['props']['url'], PHP_URL_PATH));
    }

    public function test_custom_duration_is_limited_to_thirty_days(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $mailbox = User::factory()->create(['role' => 'mailbox']);

        $this->actingAs($admin)
            ->post(route('admin.mailboxes.magic-link.store', $mailbox), ['duration' => 31, 'unit' => 'days'])
            ->assertSessionHasErrors('duration');

        $this->actingAs($admin)
            ->post(route('admin.mailboxes.magic-link.store', $mailbox), ['duration' => 0, 'unit' => 'minutes'])
            ->assertSessionHasErrors('duration');

        $this->assertDatabaseCount('magic_login_links', 0);
    }

    public function test_valid_link_can_authenticate_repeatedly_until_it_expires(): void
    {
        $this->freezeTime();
        $mailbox = User::factory()->create(['role' => 'mailbox']);
        $token = Str::random(32);
        $magicLoginLink = $mailbox->magicLoginLinks()->create([
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addMinutes(10),
        ]);
        $magicLoginUrl = route('magic-login.confirm', ['token' => $token]);

        $this->get($magicLoginUrl)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('auth/MagicLoginConfirmation')
                ->where('action', route('magic-login.authenticate', ['token' => $token])));
        $this->assertGuest();
        $this->assertNull($magicLoginLink->fresh()->used_at);

        $this->post(route('magic-login.authenticate', ['token' => $token]))
            ->assertRedirect(route('inbox.dashboard'));

        $this->assertAuthenticatedAs($mailbox);
        $this->assertNull($magicLoginLink->fresh()->used_at);
        $this->get(route('inbox.dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('inbox/Dashboard')
                ->where('magicLoginUsed', true)
                ->where('magicLoginExpiresAt', $magicLoginLink->expires_at->format('d M Y H:i')));
        $this->get(route('inbox.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('magicLoginUsed', true)
                ->where('magicLoginExpiresAt', $magicLoginLink->expires_at->format('d M Y H:i')));
        $this->post(route('magic-login.authenticate', ['token' => $token]))
            ->assertRedirect(route('inbox.dashboard'));
        $this->assertAuthenticatedAs($mailbox);
        $this->assertNull($magicLoginLink->fresh()->used_at);

        $this->travel(11)->minutes();
        $this->post(route('magic-login.authenticate', ['token' => $token]))->assertForbidden();
    }

    public function test_expired_link_cannot_authenticate(): void
    {
        $this->freezeTime();
        $mailbox = User::factory()->create(['role' => 'mailbox']);
        $token = Str::random(32);
        $mailbox->magicLoginLinks()->create([
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addMinutes(10),
        ]);

        $this->travel(11)->minutes();

        $this->get(route('magic-login.confirm', ['token' => $token]))->assertForbidden();
        $this->post(route('magic-login.authenticate', ['token' => $token]))->assertForbidden();
        $this->assertGuest();
    }

    public function test_creating_a_new_link_revokes_the_previous_link(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $mailbox = User::factory()->create(['role' => 'mailbox']);
        $firstToken = Str::random(32);
        $mailbox->magicLoginLinks()->create([
            'token_hash' => hash('sha256', $firstToken),
            'expires_at' => now()->addMinutes(10),
        ]);
        $previousUrl = route('magic-login.confirm', ['token' => $firstToken]);

        $this->actingAs($admin)->post(route('admin.mailboxes.magic-link.store', $mailbox), ['duration' => 10, 'unit' => 'minutes'])->assertOk();

        $this->assertDatabaseCount('magic_login_links', 1);
        $this->get($previousUrl)->assertForbidden();
    }

    public function test_non_admin_cannot_generate_or_revoke_a_mailbox_link(): void
    {
        $mailbox = User::factory()->create(['role' => 'mailbox']);
        $anotherMailbox = User::factory()->create(['role' => 'mailbox']);

        $this->actingAs($mailbox)
            ->post(route('admin.mailboxes.magic-link.store', $anotherMailbox))
            ->assertForbidden();

        $this->delete(route('admin.mailboxes.magic-link.revoke', $anotherMailbox))
            ->assertForbidden();

        $this->assertDatabaseCount('magic_login_links', 0);
    }
}
