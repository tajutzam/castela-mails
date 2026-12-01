<?php

namespace App\Http\Resources;

use App\Models\InboxMessage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin InboxMessage
 */
class InboxMessageResource extends JsonResource
{
    public function __construct($resource, private readonly ?string $otpCode = null)
    {
        parent::__construct($resource);
    }

    /**
     * @return array{id: int, subject: string, preview: ?string, from_name: ?string, from_email: ?string, avatar_url: ?string, is_read: bool, is_spam: bool, otp_code: ?string, received_human: string, url: string}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'subject' => $this->subject,
            'preview' => $this->preview,
            'from_name' => $this->from_name,
            'from_email' => $this->from_email,
            'avatar_url' => filled($this->from_avatar_path) ? route('inbox.avatar', $this->resource) : null,
            'is_read' => $this->read_at !== null,
            'is_spam' => (bool) $this->is_spam || str_starts_with($this->subject, '[SPAM]'),
            'otp_code' => $this->otpCode,
            'received_human' => $this->received_at->diffForHumans(),
            'url' => route('inbox.show', $this->resource),
        ];
    }
}
