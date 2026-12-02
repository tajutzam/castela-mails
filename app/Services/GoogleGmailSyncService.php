<?php

namespace App\Services;

use App\Models\InboxMessage;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Webklex\PHPIMAP\Message;

class GoogleGmailSyncService
{
    private const MAX_MESSAGES_PER_SYNC = 10;

    public function __construct(private GoogleOAuthService $oauth) {}

    public function syncForUser(User $mailbox): int
    {
        if ($mailbox->role !== 'mailbox' || $mailbox->mailbox_provider !== 'google' || $mailbox->google_connected_at === null) {
            throw new RuntimeException('Mailbox Google belum terhubung.');
        }

        $accessToken = $mailbox->google_access_token;

        if (! is_string($accessToken) || $accessToken === '' || $mailbox->google_token_expires_at?->isPast()) {
            $tokens = $this->oauth->refreshAccessToken($mailbox);
            $mailbox->forceFill([
                'google_access_token' => $tokens['access_token'],
                'google_token_expires_at' => now()->addSeconds($tokens['expires_in'] - 60),
            ])->save();
            $accessToken = $tokens['access_token'];
        }

        $newMessageCount = 0;
        $tokenRefreshAttempted = false;
        $response = null;

        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                $response = Http::withToken($accessToken)
                    ->acceptJson()
                    ->connectTimeout(2)
                    ->timeout(5)
                    ->get('https://gmail.googleapis.com/gmail/v1/users/me/messages', [
                        'maxResults' => self::MAX_MESSAGES_PER_SYNC,
                        'includeSpamTrash' => true,
                    ]);
            } catch (ConnectionException $exception) {
                throw new RuntimeException('Tidak dapat mengambil daftar email dari Gmail.', previous: $exception);
            }

            if ($response->status() !== 401) {
                break;
            }

            if ($tokenRefreshAttempted) {
                throw new RuntimeException('Koneksi Google ditolak setelah pembaruan token. Hubungkan ulang akun Google.');
            }

            $tokenRefreshAttempted = true;
            $tokens = $this->oauth->refreshAccessToken($mailbox);
            $mailbox->forceFill([
                'google_access_token' => $tokens['access_token'],
                'google_token_expires_at' => now()->addSeconds($tokens['expires_in'] - 60),
            ])->save();
            $accessToken = $tokens['access_token'];
        }

        if ($response === null || ! $response->successful()) {
            $status = $response?->status();
            throw new RuntimeException('Gmail gagal mengembalikan daftar pesan'.($status === null ? '.' : ' (HTTP '.$status.').'));
        }

        $messages = $response->json('messages', []);
        if (! is_array($messages)) {
            throw new RuntimeException('Respons daftar email dari Gmail tidak valid.');
        }

        $candidateMessageIds = collect(array_slice($messages, 0, self::MAX_MESSAGES_PER_SYNC))
            ->filter(fn (mixed $messageReference): bool => is_array($messageReference))
            ->map(fn (array $messageReference): mixed => $messageReference['id'] ?? null)
            ->filter(fn (mixed $messageId): bool => is_string($messageId) && $messageId !== '')
            ->unique()
            ->values();
        $existingMessageIds = InboxMessage::query()
            ->where('user_id', $mailbox->id)
            ->whereIn('message_id', $candidateMessageIds)
            ->pluck('message_id');
        $messageIds = $candidateMessageIds
            ->reject(fn (string $messageId): bool => $existingMessageIds->contains($messageId))
            ->all();

        $messageDetails = $this->fetchRawMessages($mailbox, $messageIds, $accessToken, $tokenRefreshAttempted);

        foreach ($messageIds as $googleMessageId) {
            $decodedMessage = base64_decode(strtr($messageDetails[$googleMessageId]['raw'], '-_', '+/'), true);
            if ($decodedMessage === false) {
                throw new RuntimeException('Isi pesan dari Gmail tidak valid.');
            }

            $message = Message::fromString($decodedMessage);
            $receivedAt = isset($messageDetails[$googleMessageId]['internalDate'])
                ? Carbon::createFromTimestampMsUTC($messageDetails[$googleMessageId]['internalDate'])
                : now();
            $this->storeMessage($mailbox, $message, $googleMessageId, $receivedAt);
            $newMessageCount++;
        }

        return $newMessageCount;
    }

    /**
     * @param  list<string>  $messageIds
     * @return array<string, array{raw: string, internalDate?: string}>
     */
    private function fetchRawMessages(User $mailbox, array $messageIds, string &$accessToken, bool &$tokenRefreshAttempted): array
    {
        if ($messageIds === []) {
            return [];
        }

        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                $responses = Http::pool(function (Pool $pool) use ($messageIds, $accessToken): array {
                    $requests = [];

                    foreach ($messageIds as $messageId) {
                        $requests[$messageId] = $pool->as($messageId)
                            ->withToken($accessToken)
                            ->acceptJson()
                            ->connectTimeout(2)
                            ->timeout(8)
                            ->get('https://gmail.googleapis.com/gmail/v1/users/me/messages/'.rawurlencode($messageId), [
                                'format' => 'raw',
                            ]);
                    }

                    return $requests;
                });
            } catch (ConnectionException $exception) {
                throw new RuntimeException('Tidak dapat mengunduh pesan Gmail.', previous: $exception);
            }

            foreach ($messageIds as $messageId) {
                if ($responses[$messageId] instanceof \Throwable) {
                    throw new RuntimeException('Tidak dapat mengunduh pesan Gmail.');
                }
            }

            $hasUnauthorizedResponse = collect($responses)->contains(fn ($response): bool => $response->status() === 401);

            if ($hasUnauthorizedResponse) {
                if ($tokenRefreshAttempted) {
                    throw new RuntimeException('Koneksi Google ditolak setelah pembaruan token. Hubungkan ulang akun Google.');
                }

                $tokenRefreshAttempted = true;
                $tokens = $this->oauth->refreshAccessToken($mailbox);
                $mailbox->forceFill([
                    'google_access_token' => $tokens['access_token'],
                    'google_token_expires_at' => now()->addSeconds($tokens['expires_in'] - 60),
                ])->save();
                $accessToken = $tokens['access_token'];

                continue;
            }

            $rawMessages = [];

            foreach ($messageIds as $messageId) {
                $response = $responses[$messageId];
                $raw = $response->json('raw');
                $internalDate = $response->json('internalDate');

                if (! $response->successful() || ! is_string($raw)) {
                    throw new RuntimeException('Gmail gagal mengembalikan isi pesan.');
                }

                $rawMessages[$messageId] = [
                    'raw' => $raw,
                    ...((is_string($internalDate) && ctype_digit($internalDate)) ? ['internalDate' => $internalDate] : []),
                ];
            }

            return $rawMessages;
        }

        throw new RuntimeException('Gmail gagal mengembalikan isi pesan setelah memperbarui token.');
    }

    private function storeMessage(User $mailbox, Message $message, string $googleMessageId, Carbon $receivedAt): void
    {
        $fromCollection = $message->getFrom();
        $from = $fromCollection?->first();
        $fromEmail = (string) ($from?->mail ?? 'unknown@sender.local');
        $fromName = (string) (filled($from?->personal) ? $from->personal : explode('@', $fromEmail)[0]);
        $subject = $this->attributeToString($message->getSubject());
        $subject = $subject !== '' ? $subject : '(Tanpa Subjek)';
        $textBody = (string) $message->getTextBody();
        $htmlBody = (string) $message->getHTMLBody();

        if (blank($textBody)) {
            $textBody = trim(html_entity_decode(strip_tags($htmlBody), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        $header = $message->getHeader();
        $isSpam = Str::contains(strtolower($this->attributeToString($header->get('x-spam-flag'))), 'yes')
            || Str::contains(strtolower($this->attributeToString($header->get('x-spam-status'))), 'yes');

        InboxMessage::create([
            'user_id' => $mailbox->id,
            'message_id' => $googleMessageId,
            'from_name' => Str::limit($fromName, 250, ''),
            'from_email' => Str::limit($fromEmail, 250, ''),
            'subject' => Str::limit($subject, 250, ''),
            'preview' => Str::limit(preg_replace('/\s+/', ' ', $textBody), 160),
            'body' => $textBody !== '' ? $textBody : '(Pesan kosong)',
            'body_html' => $htmlBody !== '' ? $htmlBody : null,
            'received_at' => $receivedAt,
            'read_at' => $message->getFlags()->has('unread') ? null : now(),
            'is_spam' => $isSpam,
        ]);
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
