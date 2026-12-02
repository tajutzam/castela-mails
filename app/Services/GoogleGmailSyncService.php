<?php

namespace App\Services;

use App\Models\InboxMessage;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Webklex\PHPIMAP\Message;

class GoogleGmailSyncService
{
    private const MAX_MESSAGES_PER_SYNC = 30;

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

        $senderAvatars = app(SenderAvatarService::class);
        $newMessageCount = 0;
        $pageToken = null;
        $tokenRefreshAttempted = false;

        do {
            try {
                $response = Http::withToken($accessToken)
                    ->acceptJson()
                    ->connectTimeout(5)
                    ->timeout(15)
                    ->get('https://gmail.googleapis.com/gmail/v1/users/me/messages', array_filter([
                        'maxResults' => min(100, self::MAX_MESSAGES_PER_SYNC - $newMessageCount),
                        'pageToken' => $pageToken,
                        'includeSpamTrash' => true,
                    ], fn (mixed $value): bool => $value !== null));
            } catch (ConnectionException $exception) {
                throw new RuntimeException('Tidak dapat mengambil daftar email dari Gmail.', previous: $exception);
            }

            if ($response->status() === 401) {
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

            if (! $response->successful()) {
                throw new RuntimeException('Gmail gagal mengembalikan daftar pesan (HTTP '.$response->status().').');
            }

            $messages = $response->json('messages', []);
            if (! is_array($messages)) {
                throw new RuntimeException('Respons daftar email dari Gmail tidak valid.');
            }

            foreach ($messages as $messageReference) {
                if ($newMessageCount >= self::MAX_MESSAGES_PER_SYNC) {
                    break 2;
                }

                $googleMessageId = $messageReference['id'] ?? null;
                if (! is_string($googleMessageId) || $googleMessageId === '') {
                    continue;
                }

                if (InboxMessage::query()->where('user_id', $mailbox->id)->where('message_id', $googleMessageId)->exists()) {
                    continue;
                }

                $raw = $this->fetchRawMessage($mailbox, $googleMessageId, $accessToken, $tokenRefreshAttempted);
                $decodedMessage = base64_decode(strtr($raw, '-_', '+/'), true);
                if ($decodedMessage === false) {
                    throw new RuntimeException('Isi pesan dari Gmail tidak valid.');
                }

                $message = Message::fromString($decodedMessage);
                $this->storeMessage($mailbox, $message, $googleMessageId, $senderAvatars);
                $newMessageCount++;
            }

            $pageToken = $response->json('nextPageToken');
        } while (is_string($pageToken) && $pageToken !== '' && $newMessageCount < self::MAX_MESSAGES_PER_SYNC);

        return $newMessageCount;
    }

    private function fetchRawMessage(User $mailbox, string $googleMessageId, string &$accessToken, bool &$tokenRefreshAttempted): string
    {
        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                $response = Http::withToken($accessToken)
                    ->acceptJson()
                    ->connectTimeout(5)
                    ->timeout(15)
                    ->get('https://gmail.googleapis.com/gmail/v1/users/me/messages/'.rawurlencode($googleMessageId), [
                        'format' => 'raw',
                    ]);
            } catch (ConnectionException $exception) {
                throw new RuntimeException('Tidak dapat mengunduh pesan Gmail.', previous: $exception);
            }

            if ($response->status() === 401) {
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

            if (! $response->successful() || ! is_string($raw = $response->json('raw'))) {
                throw new RuntimeException('Gmail gagal mengembalikan isi pesan.');
            }

            return $raw;
        }

        throw new RuntimeException('Gmail gagal mengembalikan isi pesan setelah memperbarui token.');
    }

    private function storeMessage(User $mailbox, Message $message, string $googleMessageId, SenderAvatarService $senderAvatars): void
    {
        $fromCollection = $message->getFrom();
        $from = $fromCollection?->first();
        $fromEmail = (string) ($from?->mail ?? 'unknown@sender.local');
        $fromName = (string) (filled($from?->personal) ? $from->personal : explode('@', $fromEmail)[0]);
        $subject = $this->attributeToString($message->getSubject());
        $subject = $subject !== '' ? $subject : '(Tanpa Subjek)';
        $rawDate = $this->attributeToString($message->getDate());
        $receivedAt = $rawDate !== '' ? Carbon::parse($rawDate) : now();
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
            'from_avatar_path' => $senderAvatars->storeFor($fromEmail),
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
