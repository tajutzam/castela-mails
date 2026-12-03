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
    /**
     * @return array{id: int, subject: string, preview: ?string, from_name: ?string, from_email: ?string, avatar_url: string, is_read: bool, is_spam: bool, is_archived: bool, received_human: string, url: string}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'subject' => $this->subject,
            'preview' => $this->preview,
            'from_name' => $this->from_name,
            'from_email' => $this->from_email,
            'avatar_url' => route('inbox.avatar', $this->resource),
            'is_read' => $this->read_at !== null,
            'is_spam' => (bool) $this->is_spam || str_starts_with($this->subject, '[SPAM]'),
            'is_archived' => $this->archived_at !== null,
            'received_human' => $this->received_at->toIso8601String(),
            'url' => route('inbox.show', $this->resource),
        ];
    }
}
