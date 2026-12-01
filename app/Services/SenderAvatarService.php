<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SenderAvatarService
{
    private const DISK = 'local';

    private const DIRECTORY = 'sender-avatars';

    /**
     * Mengambil foto profil pengirim dari Gravatar dan menyimpannya di disk privat.
     *
     * @return string|null path file di disk, atau null jika pengirim tidak punya foto
     */
    public function storeFor(string $email): ?string
    {
        $normalizedEmail = Str::lower(trim($email));

        if ($normalizedEmail === '' || ! str_contains($normalizedEmail, '@')) {
            return null;
        }

        $hash = hash('sha256', $normalizedEmail);
        $disk = Storage::disk(self::DISK);

        foreach (['jpg', 'png', 'gif', 'webp'] as $extension) {
            $path = self::DIRECTORY.'/'.$hash.'.'.$extension;

            if ($disk->exists($path)) {
                return $path;
            }
        }

        $missKey = "sender-avatar-miss:{$hash}";

        if (Cache::has($missKey)) {
            return null;
        }

        try {
            $response = Http::timeout(3)->get("https://gravatar.com/avatar/{$hash}", [
                's' => 96,
                'd' => '404',
            ]);
        } catch (\Throwable) {
            return null;
        }

        $contentType = strtolower(trim(explode(';', (string) $response->header('Content-Type'))[0]));
        $extension = match ($contentType) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            default => null,
        };

        if (! $response->successful() || $extension === null) {
            Cache::put($missKey, true, now()->addDays(7));

            return null;
        }

        $path = self::DIRECTORY.'/'.$hash.'.'.$extension;
        $disk->put($path, $response->body());

        return $path;
    }
}
