<?php

namespace Tests\Feature;

use App\Models\InboxMessage;
use App\Models\User;
use App\Services\SenderAvatarService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SenderAvatarTest extends TestCase
{
    use RefreshDatabase;

    public function test_sender_gravatar_is_stored_once_and_reused(): void
    {
        Storage::fake('local');
        Http::fake(['gravatar.com/*' => Http::response('jpeg-bytes', 200, ['Content-Type' => 'image/jpeg'])]);

        Http::preventStrayRequests();
        $path = app(SenderAvatarService::class)->storeFor('Budi@Example.com');
        $again = app(SenderAvatarService::class)->storeFor('budi@example.com');

        $this->assertSame('sender-avatars/'.hash('sha256', 'budi@example.com').'.jpg', $path);
        $this->assertSame($path, $again);
        Storage::disk('local')->assertExists($path);
        Http::assertSentCount(1);
    }

    public function test_sender_png_avatar_keeps_its_image_format(): void
    {
        Storage::fake('local');
        Http::preventStrayRequests();
        Http::fake(['gravatar.com/*' => Http::response('png-bytes', 200, ['Content-Type' => 'image/png'])]);

        $path = app(SenderAvatarService::class)->storeFor('sender@example.com');

        $this->assertSame('sender-avatars/'.hash('sha256', 'sender@example.com').'.png', $path);
        Storage::disk('local')->assertExists($path);
    }

    public function test_sender_without_gravatar_is_not_requested_again_for_a_week(): void
    {
        Storage::fake('local');
        Http::preventStrayRequests();
        Http::fake(['gravatar.com/*' => Http::response('', 404)]);

        $this->assertNull(app(SenderAvatarService::class)->storeFor('tanpa@example.com'));
        $this->assertNull(app(SenderAvatarService::class)->storeFor('tanpa@example.com'));
        Http::assertSentCount(1);
    }

    public function test_inbox_avatar_is_loaded_from_gravatar_and_cached_privately(): void
    {
        Storage::fake('local');
        Http::preventStrayRequests();
        Http::fake(['gravatar.com/*' => Http::response('jpeg-bytes', 200, ['Content-Type' => 'image/jpeg'])]);
        $owner = User::factory()->create(['role' => 'mailbox']);
        $message = InboxMessage::factory()->for($owner)->create([
            'from_email' => 'sender@example.com',
            'from_avatar_path' => null,
        ]);

        $this->actingAs($owner)->get(route('inbox.avatar', $message))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');

        $this->assertSame('sender-avatars/'.hash('sha256', 'sender@example.com').'.jpg', $message->fresh()->from_avatar_path);
        Storage::disk('local')->assertExists($message->fresh()->from_avatar_path);
    }

    public function test_owner_can_view_stored_sender_avatar_but_others_cannot(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('sender-avatars/test.jpg', 'jpeg-bytes');
        $owner = User::factory()->create(['role' => 'mailbox']);
        $otherMailbox = User::factory()->create(['role' => 'mailbox']);
        $message = InboxMessage::factory()->for($owner)->create(['from_avatar_path' => 'sender-avatars/test.jpg']);

        $this->actingAs($owner)->get(route('inbox.avatar', $message))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');

        $this->actingAs($otherMailbox)->get(route('inbox.avatar', $message))
            ->assertNotFound();
    }
}
