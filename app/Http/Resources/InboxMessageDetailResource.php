<?php

namespace App\Http\Resources;

use App\Models\InboxMessage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin InboxMessage
 */
class InboxMessageDetailResource extends JsonResource
{
    public function __construct($resource, private readonly ?string $otpCode = null)
    {
        parent::__construct($resource);
    }

    /**
     * @return array{id: int, subject: string, is_spam: bool, from_name: ?string, from_email: ?string, avatar_url: ?string, received_at: string, received_iso: string, otp_code: ?string, body: ?string, email_document: ?string}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'subject' => $this->subject,
            'is_spam' => (bool) $this->is_spam || str_starts_with($this->subject, '[SPAM]'),
            'from_name' => $this->from_name,
            'from_email' => $this->from_email,
            'avatar_url' => filled($this->from_avatar_path) ? route('inbox.avatar', $this->resource) : null,
            'received_at' => $this->received_at->format('d M Y, H:i'),
            'received_iso' => $this->received_at->toIso8601String(),
            'otp_code' => $this->otpCode,
            'body' => $this->body,
            'email_document' => filled($this->body_html)
                ? '<base target="_blank"><style>html,body{margin:0;padding:0;background:#fff}body{padding:24px 28px;font-family:ui-sans-serif,system-ui,sans-serif;font-size:14px;line-height:1.7;color:#334155;word-break:break-word}img{max-width:100%;height:auto}</style>'.$this->body_html
                : null,
        ];
    }
}
