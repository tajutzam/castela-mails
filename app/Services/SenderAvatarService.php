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

        $hash = md5($normalizedEmail);
        $path = self::DIRECTORY.'/'.$hash.'.jpg';

        if (Storage::disk(self::DISK)->exists($path)) {
            return $path;
        }

        $missKey = "sender-avatar-miss:{$hash}";

        if (Cache::has($missKey)) {
            return null;
        }

        try {
            $response = Http::timeout(3)->get("https://www.gravatar.com/avatar/{$hash}", [
                's' => 96,
                'd' => '404',
            ]);
        } catch (\Throwable) {
            return null;
        }

        if (! $response->successful() || ! str_starts_with((string) $response->header('Content-Type'), 'image/')) {
            Cache::put($missKey, true, now()->addDays(7));

            return null;
        }

        Storage::disk(self::DISK)->put($path, $response->body());

        return $path;
    }
}
