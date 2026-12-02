<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class GoogleOAuthService
{
    public function authorizationUrl(string $state): string
    {
        $this->ensureConfigured();

        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => config('services.google.redirect_uri'),
            'response_type' => 'code',
            'scope' => implode(' ', [
                'openid',
                'email',
                config('services.google.gmail_scope'),
            ]),
            'access_type' => 'offline',
            'prompt' => 'consent',
            'include_granted_scopes' => 'true',
            'state' => $state,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * @return array{access_token: string, refresh_token: ?string, expires_in: int}
     */
    public function exchangeCode(string $code): array
    {
        $this->ensureConfigured();

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(15)
                ->post('https://oauth2.googleapis.com/token', [
                    'code' => $code,
                    'client_id' => config('services.google.client_id'),
                    'client_secret' => config('services.google.client_secret'),
                    'redirect_uri' => config('services.google.redirect_uri'),
                    'grant_type' => 'authorization_code',
                ]);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('Tidak dapat menghubungi layanan Google OAuth.', previous: $exception);
        }

        if (! $response->successful()) {
            throw new RuntimeException('Google menolak proses otorisasi. Silakan coba hubungkan ulang.');
        }

        $accessToken = $response->json('access_token');
        $expiresIn = $response->json('expires_in');
        $refreshToken = $response->json('refresh_token');

        if (! is_string($accessToken) || ! is_numeric($expiresIn)) {
            throw new RuntimeException('Respons otorisasi Google tidak lengkap.');
        }

        return [
            'access_token' => $accessToken,
            'refresh_token' => is_string($refreshToken) ? $refreshToken : null,
            'expires_in' => (int) $expiresIn,
        ];
    }

    /**
     * @return array{email: string, email_verified: bool}
     */
    public function userInfo(string $accessToken): array
    {
        try {
            $response = Http::withToken($accessToken)
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(10)
                ->get('https://openidconnect.googleapis.com/v1/userinfo');
        } catch (ConnectionException $exception) {
            throw new RuntimeException('Tidak dapat memverifikasi akun Google.', previous: $exception);
        }

        if (! $response->successful()) {
            throw new RuntimeException('Google gagal memverifikasi akun. Silakan coba lagi.');
        }

        $email = $response->json('email');
        $emailVerified = $response->json('email_verified');

        if (! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL) || $emailVerified !== true) {
            throw new RuntimeException('Google tidak mengembalikan alamat email terverifikasi.');
        }

        return [
            'email' => Str::lower($email),
            'email_verified' => true,
        ];
    }

    /**
     * @return array{access_token: string, expires_in: int}
     */
    public function refreshAccessToken(User $mailbox): array
    {
        $this->ensureConfigured();

        if (! filled($mailbox->google_refresh_token)) {
            throw new RuntimeException('Koneksi Google kedaluwarsa. Hubungkan kembali akun Google.');
        }

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(15)
                ->post('https://oauth2.googleapis.com/token', [
                    'client_id' => config('services.google.client_id'),
                    'client_secret' => config('services.google.client_secret'),
                    'refresh_token' => $mailbox->google_refresh_token,
                    'grant_type' => 'refresh_token',
                ]);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('Tidak dapat memperbarui koneksi Google.', previous: $exception);
        }

        if (! $response->successful()) {
            if ($response->json('error') === 'invalid_grant') {
                throw new RuntimeException('Izin Google sudah dicabut atau kedaluwarsa. Hubungkan kembali akun Google.');
            }

            throw new RuntimeException('Google gagal memperbarui koneksi mailbox.');
        }

        $accessToken = $response->json('access_token');
        $expiresIn = $response->json('expires_in');

        if (! is_string($accessToken) || ! is_numeric($expiresIn)) {
            throw new RuntimeException('Respons pembaruan token Google tidak lengkap.');
        }

        return [
            'access_token' => $accessToken,
            'expires_in' => (int) $expiresIn,
        ];
    }

    private function ensureConfigured(): void
    {
        if (! filled(config('services.google.client_id'))
            || ! filled(config('services.google.client_secret'))
            || ! filled(config('services.google.redirect_uri'))) {
            throw new RuntimeException('Integrasi Google OAuth belum dikonfigurasi oleh administrator.');
        }
    }
}
