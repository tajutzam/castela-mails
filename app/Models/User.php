<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token', 'mailbox_password'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    public function inboxMessages(): HasMany
    {
        return $this->hasMany(InboxMessage::class);
    }

    public function magicLoginLinks(): HasMany
    {
        return $this->hasMany(MagicLoginLink::class);
    }

    /**
     * @return array{inbox: int, spam: int, archive: int}
     */
    public function inboxMessageCounts(): array
    {
        $counts = $this->inboxMessages()
            ->selectRaw('COUNT(CASE WHEN is_spam = ? AND archived_at IS NULL THEN id END) AS inbox_count', [false])
            ->selectRaw('COUNT(CASE WHEN is_spam = ? AND archived_at IS NULL THEN id END) AS spam_count', [true])
            ->selectRaw('COUNT(CASE WHEN archived_at IS NOT NULL THEN id END) AS archive_count')
            ->first();

        return [
            'inbox' => (int) $counts->inbox_count,
            'spam' => (int) $counts->spam_count,
            'archive' => (int) $counts->archive_count,
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'mailbox_password' => 'encrypted',
        ];
    }
}
