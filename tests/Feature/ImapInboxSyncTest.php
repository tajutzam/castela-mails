<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ImapInboxSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;
use Webklex\PHPIMAP\Client;
use Webklex\PHPIMAP\ClientManager;
use Webklex\PHPIMAP\Folder;
use Webklex\PHPIMAP\Message;
use Webklex\PHPIMAP\Query\WhereQuery;
use Webklex\PHPIMAP\Support\FolderCollection;
use Webklex\PHPIMAP\Support\MessageCollection;

class ImapInboxSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_imap_sync_limits_messages_across_all_folders_to_ten(): void
    {
        $mailbox = User::factory()->create([
            'role' => 'mailbox',
            'mailbox_provider' => 'cpanel',
        ]);
        $client = Mockery::mock(Client::class);
        $client->shouldReceive('connect')->once();
        $client->shouldReceive('disconnect')->once();
        $client->shouldReceive('getFolders')->once()->with(false)->andReturn(FolderCollection::make([
            $firstFolder = Mockery::mock(Folder::class),
            $secondFolder = Mockery::mock(Folder::class),
        ]));
        $this->mock(ClientManager::class)->shouldReceive('make')->once()->andReturn($client);
        $firstFolder->path = 'INBOX';
        $secondFolder->path = 'INBOX.Junk';
        $this->assertSame(2, FolderCollection::make([$firstFolder, $secondFolder])->count());
        $this->assertSame('INBOX.Junk', $secondFolder->path);
        $this->mockFolderMessages($firstFolder, 7, 10, 1);
        $this->mockFolderMessages($secondFolder, 3, 3, 8);

        $syncedCount = app(ImapInboxSyncService::class)->syncForUser($mailbox);

        $this->assertSame(10, $syncedCount);
        $this->assertDatabaseCount('inbox_messages', 10);
        $this->assertDatabaseHas('inbox_messages', [
            'user_id' => $mailbox->id,
            'message_id' => 'imap-message-10@example.com',
        ]);
        $this->assertDatabaseMissing('inbox_messages', [
            'user_id' => $mailbox->id,
            'message_id' => 'imap-message-11@example.com',
        ]);
    }

    private function mockFolderMessages(Folder $folder, int $messageCount, int $expectedLimit, int $firstMessageNumber): void
    {
        $query = Mockery::mock(WhereQuery::class);
        $query->shouldReceive('all')->once()->andReturnSelf();
        $query->shouldReceive('limit')->once()->with($expectedLimit)->andReturnSelf();
        $query->shouldReceive('setFetchOrder')->once()->with('desc')->andReturnSelf();
        $query->shouldReceive('setExtensions')->once()->with(['INTERNALDATE'])->andReturnSelf();
        $query->shouldReceive('get')->once()->andReturn($this->messages($messageCount, $firstMessageNumber));
        $folder->shouldReceive('messages')->once()->andReturn($query);
    }

    private function messages(int $count, int $firstMessageNumber): MessageCollection
    {
        $messages = MessageCollection::make();

        for ($messageNumber = $firstMessageNumber; $messageNumber < $firstMessageNumber + $count; $messageNumber++) {
            $messages->push(Message::fromString(implode("\r\n", [
                'From: Sender <sender@example.com>',
                'To: Mailbox <mailbox@example.com>',
                'Subject: IMAP message '.$messageNumber,
                'Message-ID: <imap-message-'.$messageNumber.'@example.com>',
                'Date: Mon, 1 Dec 2025 10:00:00 +0000',
                'Content-Type: text/plain; charset=UTF-8',
                '',
                'Message body '.$messageNumber,
            ])));
        }

        return $messages;
    }
}
