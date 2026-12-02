<?php

namespace App\Services;

use App\Models\InboxMessage;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Webklex\PHPIMAP\Client;
use Webklex\PHPIMAP\ClientManager;
use Webklex\PHPIMAP\Message;

class ImapInboxSyncService
{
    public function __construct(private ClientManager $clientManager) {}

    public function syncForUser(User $mailbox, int $limit = 10): int
    {
        $limit = min(max($limit, 1), 10);

        if ($mailbox->role !== 'mailbox' || $mailbox->mailbox_provider !== 'cpanel') {
            return 0;
        }

        $client = $this->clientManager->make([
            'host' => config('services.cpanel.host'),
            'port' => (int) config('imap.accounts.default.port', 993),
            'encryption' => config('imap.accounts.default.encryption', 'ssl'),
            'validate_cert' => false,
            'username' => $mailbox->email,
            'password' => MailboxProvisioningService::MAILBOX_PASSWORD,
            'protocol' => 'imap',
            'timeout' => 8,
        ]);

        $client->connect();

        try {
            return $this->syncMessages($client, $mailbox, $limit);
        } finally {
            $client->disconnect();
        }
    }

    private function syncMessages(Client $client, User $mailbox, int $limit): int
    {
        $hasSpamColumn = Schema::hasColumn('inbox_messages', 'is_spam');
        $hasMessageIdColumn = Schema::hasColumn('inbox_messages', 'message_id');
        $syncedCount = 0;
        $fetchedCount = 0;

        // Ambil semua folder langsung dari server IMAP (INBOX, INBOX.spam, INBOX.Junk, dll)
        $folders = $client->getFolders(false);

        foreach ($folders as $folder) {
            if ($fetchedCount >= $limit) {
                break;
            }

            $folderPath = (string) $folder->path;

            // Lewati folder Sent, Drafts, Trash, Archive
            if (preg_match('/(sent|draft|trash|archive)/i', $folderPath)) {
                continue;
            }

            $isSpamFolder = (bool) preg_match('/(spam|junk)/i', $folderPath);
            $messages = $folder->messages()->all()->limit($limit - $fetchedCount)->setFetchOrder('desc')->setExtensions(['INTERNALDATE'])->get();

            /** @var Message $message */
            foreach ($messages as $message) {
                if ($fetchedCount >= $limit) {
                    break 2;
                }

                $fetchedCount++;
                $uid = (string) $message->getUid();
                $rawMessageId = $this->attributeToString($message->getMessageId());
                $messageId = $rawMessageId !== '' ? $rawMessageId : "{$folderPath}-{$uid}";

                $fromCollection = $message->getFrom();
                $from = $fromCollection ? $fromCollection->first() : null;
                $fromEmail = (string) ($from?->mail ?? 'unknown@sender.local');
                $fromName = (string) (filled($from?->personal) ? $from->personal : explode('@', $fromEmail)[0]);

                $rawSubject = $this->attributeToString($message->getSubject());
                if ($rawSubject === '') {
                    $rawSubject = '(Tanpa Subjek)';
                }

                $spamCheck = $this->detectSpam($message, $isSpamFolder);

                $subject = (! $hasSpamColumn && $spamCheck['is_spam'] && ! str_starts_with($rawSubject, '[SPAM]'))
                    ? '[SPAM] '.$rawSubject
                    : $rawSubject;

                $headerAttributes = array_change_key_case($message->getHeader()->getAttributes(), CASE_LOWER);
                $rawInternalDate = $this->attributeToString($headerAttributes['internaldate'] ?? null);
                $rawDate = $this->attributeToString($message->getDate());
                $receivedAt = $rawInternalDate !== ''
                    ? Carbon::parse($rawInternalDate)
                    : ($rawDate !== '' ? Carbon::parse($rawDate) : now());

                // Cek duplikasi email agar tidak double saat refresh berulang
                $duplicateQuery = InboxMessage::where('user_id', $mailbox->id);
                if ($hasMessageIdColumn) {
                    $duplicateQuery->where('message_id', $messageId);
                } else {
                    $duplicateQuery->where('from_email', $fromEmail)
                        ->where('subject', $subject)
                        ->where('received_at', $receivedAt->format('Y-m-d H:i:s'));
                }

                if ($duplicateQuery->exists()) {
                    continue;
                }

                $textBody = (string) $message->getTextBody();
                $htmlBody = (string) $message->getHTMLBody();
                if (blank($textBody)) {
                    $textBody = trim(html_entity_decode(strip_tags($htmlBody), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                }

                $data = [
                    'user_id' => $mailbox->id,
                    'from_name' => Str::limit($fromName, 250, ''),
                    'from_email' => Str::limit($fromEmail, 250, ''),
                    'subject' => Str::limit($subject, 250, ''),
                    'preview' => Str::limit(preg_replace('/\s+/', ' ', $textBody), 160),
                    'body' => $textBody !== '' ? $textBody : '(Pesan kosong)',
                    'body_html' => $htmlBody !== '' ? $htmlBody : null,
                    'received_at' => $receivedAt,
                    'read_at' => $message->getFlags()->has('seen') ? now() : null,
                ];

                if ($hasMessageIdColumn) {
                    $data['message_id'] = $messageId;
                }

                if ($hasSpamColumn) {
                    $data['is_spam'] = $spamCheck['is_spam'];
                }

                InboxMessage::create($data);
                $syncedCount++;
            }
        }

        return $syncedCount;
    }

    /**
     * @return array{is_spam: bool, score: float}
     */
    private function detectSpam(Message $message, bool $fromSpamFolder): array
    {
        $header = $message->getHeader();
        $score = $fromSpamFolder ? 6.0 : 0.0;

        $spamFlag = strtoupper($this->attributeToString($header->get('x-spam-flag')));
        $spamStatus = strtoupper($this->attributeToString($header->get('x-spam-status')));
        $rawScoreStr = $this->attributeToString($header->get('x-spam-score'));
        $rawScore = is_numeric($rawScoreStr) ? (float) $rawScoreStr : 0.0;

        if ($rawScore > 0) {
            $score = max($score, $rawScore / 10);
        }

        if (str_contains($spamFlag, 'YES') || str_starts_with($spamStatus, 'YES')) {
            $score = max($score, 5.5);
        }

        $authResults = strtolower($this->attributeToString($header->get('authentication-results')));
        if (str_contains($authResults, 'spf=fail') || str_contains($authResults, 'dmarc=fail')) {
            $score += 3.5;
        }

        return [
            'is_spam' => $score >= 5.0,
            'score' => round($score, 2),
        ];
    }

    private function attributeToString(mixed $attribute): string
    {
        if ($attribute === null) {
            return '';
        }

        if (is_object($attribute) && method_exists($attribute, 'toString')) {
            return trim((string) $attribute->toString());
        }

        return trim((string) $attribute);
    }
}
