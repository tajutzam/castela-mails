<?php

namespace App\Services;

use App\Models\User;
use Webklex\PHPIMAP\ClientManager;

class UserMailboxReader
{
    public function getInboxMessages(User $user, int $limit = 20): array
    {
        $cm = new ClientManager();

        $client = $cm->make([
            'host'          => config('services.cpanel.host', 'castelaress.com'), 
            'port'          => 993,
            'encryption'    => 'ssl',
            'validate_cert' => true,
            'username'      => $user->email,
            'password'      => $user->mailbox_password,
            'protocol'      => 'imap',
        ]);

        $client->connect();

        $folder = $client->getFolder('INBOX');
        $messages = $folder->messages()->all()->limit($limit)->setFetchOrder('desc')->get();

        $items = [];
        foreach ($messages as $message) {
            $items[] = [
                'uid'        => $message->getUid(),
                'subject'    => (string) $message->getSubject(),
                'from'       => $message->getFrom()[0]->mail ?? '',
                'date'       => $message->getDate()->toString(),
                'body_html'  => $message->getHTMLBody(),
                'body_text'  => $message->getTextBody(),
                'is_seen'    => $message->getFlags()->has('seen'),
            ];
        }

        $client->disconnect();

        return $items;
    }
}