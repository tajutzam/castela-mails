<?php

namespace App\Services;

use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class CpanelUapiMailboxProvisioner
{
    public function create(string $email, string $password): void
    {
        $this->sendRequest('add_pop', $email, $password);
    }

    public function changePassword(string $email, string $password): void
    {
        $this->sendRequest('passwd_pop', $email, $password);
    }

    public function delete(string $email): void
    {
        $this->sendRequest('delete_pop', $email, null);
    }

    private function sendRequest(string $action, string $email, ?string $password): void
    {
        $host = (string) config('services.cpanel.host');
        $username = (string) config('services.cpanel.username');
        $token = (string) config('services.cpanel.api_token');
        $cpanelPassword = (string) config('services.cpanel.password');
        $domain = (string) config('services.cpanel.email_domain');

        if ($host === '' || $username === '' || ($token === '' && $cpanelPassword === '') || $domain === '') {
            throw new MailboxProvisioningException('Integrasi cPanel belum dikonfigurasi.');
        }

        if ((int) config('services.cpanel.port', 2083) !== 2083) {
            throw new MailboxProvisioningException('Port cPanel API wajib menggunakan HTTPS port 2083.');
        }

        if (filter_var($domain, FILTER_VALIDATE_IP) !== false || filter_var($host, FILTER_VALIDATE_IP) !== false) {
            throw new MailboxProvisioningException('Gunakan hostname cPanel dan domain email, bukan alamat IP.');
        }

        if (Str::contains($host, ['://', '/', '@']) || (filter_var($host, FILTER_VALIDATE_IP) === false && preg_match('/^[a-zA-Z0-9.-]+$/', $host) !== 1)) {
            throw new MailboxProvisioningException('Hostname cPanel tidak valid.');
        }

        if (preg_match('/^[a-zA-Z0-9.-]+$/', $domain) !== 1) {
            throw new MailboxProvisioningException('Domain email tidak valid.');
        }

        $emailParts = explode('@', $email);
        if (count($emailParts) !== 2 || Str::lower($emailParts[1]) !== Str::lower($domain)) {
            throw new MailboxProvisioningException('Alamat email harus menggunakan domain yang dikonfigurasi untuk cPanel.');
        }

        $baseUrl = 'https://'.$host.':'.(int) config('services.cpanel.port', 2083);
        $payload = array_filter([
            'email' => $emailParts[0],
            'password' => $password,
            'quota' => $password === null ? null : (int) config('services.cpanel.quota', 1024),
            'domain' => $domain,
            'send_welcome_email' => $password === null ? null : 0,
        ], fn (mixed $value): bool => $value !== null);

        try {
            if ($token !== '') {
                $response = Http::acceptJson()
                    ->withHeaders([
                        'Authorization' => 'cpanel '.$username.':'.$token,
                    ])
                    ->connectTimeout(5)
                    ->timeout(15)
                    ->asForm()
                    ->post($baseUrl.'/execute/Email/'.$action, $payload);
            } else {
                $cookieJar = new CookieJar();

                $loginResponse = Http::withOptions(['cookies' => $cookieJar])
                    ->acceptJson()
                    ->connectTimeout(5)
                    ->timeout(15)
                    ->asForm()
                    ->post($baseUrl.'/login/?login_only=1', [
                        'user' => $username,
                        'pass' => $cpanelPassword,
                    ]);

                $securityToken = $loginResponse->json('security_token');

                if (! $loginResponse->successful() || ! is_string($securityToken) || $securityToken === '') {
                    throw new MailboxProvisioningException(
                        'Login sesi cPanel gagal (HTTP '.$loginResponse->status().'). Periksa username, password, atau 2FA.'
                    );
                }

                $response = Http::withOptions(['cookies' => $cookieJar])
                    ->acceptJson()
                    ->connectTimeout(5)
                    ->timeout(15)
                    ->asForm()
                    ->post($baseUrl.$securityToken.'/execute/Email/'.$action, $payload);
            }
        } catch (ConnectionException) {
            throw new MailboxProvisioningException('Tidak dapat terhubung ke cPanel. Periksa hostname dan akses API hosting.');
        }

        if (! $response->successful()) {
            throw new MailboxProvisioningException('cPanel menolak permintaan pengelolaan mailbox (HTTP '.$response->status().').');
        }

        $result = $response->json('result');
        if (! is_array($result)) {
            $result = $response->json();
        }

        if (! is_array($result) || (int) ($result['status'] ?? 0) !== 1) {
            $errors = $result['errors'] ?? [];
            $message = is_array($errors) ? implode(' ', $errors) : '';

            throw new MailboxProvisioningException($message !== ''
                ? Str::limit($message, 250)
                : 'cPanel tidak mengonfirmasi operasi mailbox.');
        }
    }


    /**
     * Mengambil daftar akun email yang terdaftar di cPanel.
     *
     * @return array<int, array{email: string, user: string, domain: string}>
     */
    public function listMailboxes(): array
    {
        $host = (string) config('services.cpanel.host');
        $username = (string) config('services.cpanel.username');
        $token = (string) config('services.cpanel.api_token');
        $cpanelPassword = (string) config('services.cpanel.password');
        $domain = (string) config('services.cpanel.email_domain');

        if ($host === '' || $username === '' || ($token === '' && $cpanelPassword === '') || $domain === '') {
            throw new MailboxProvisioningException('Integrasi cPanel belum dikonfigurasi.');
        }

        $baseUrl = 'https://'.$host.':'.(int) config('services.cpanel.port', 2083);

        try {
            if ($token !== '') {
                $response = Http::acceptJson()
                    ->withHeaders(['Authorization' => 'cpanel '.$username.':'.$token])
                    ->connectTimeout(5)
                    ->timeout(15)
                    ->get($baseUrl.'/execute/Email/list_pops', [
                        'regex' => '@'.preg_quote($domain, '/').'$',
                    ]);
            } else {
                $cookieJar = new CookieJar();

                $loginResponse = Http::withOptions(['cookies' => $cookieJar])
                    ->acceptJson()
                    ->connectTimeout(5)
                    ->timeout(15)
                    ->asForm()
                    ->post($baseUrl.'/login/?login_only=1', [
                        'user' => $username,
                        'pass' => $cpanelPassword,
                    ]);

                $securityToken = $loginResponse->json('security_token');

                if (! $loginResponse->successful() || ! is_string($securityToken) || $securityToken === '') {
                    throw new MailboxProvisioningException('Login sesi cPanel gagal.');
                }

                $response = Http::withOptions(['cookies' => $cookieJar])
                    ->acceptJson()
                    ->connectTimeout(5)
                    ->timeout(15)
                    ->get($baseUrl.$securityToken.'/execute/Email/list_pops', [
                        'regex' => '@'.preg_quote($domain, '/').'$',
                    ]);
            }
        } catch (ConnectionException) {
            throw new MailboxProvisioningException('Tidak dapat terhubung ke cPanel.');
        }

        if (! $response->successful()) {
            throw new MailboxProvisioningException('Gagal mengambil daftar email dari cPanel (HTTP '.$response->status().').');
        }

        $result = $response->json('result') ?? $response->json();

        if (! is_array($result) || (int) ($result['status'] ?? 0) !== 1) {
            throw new MailboxProvisioningException('cPanel gagal mengembalikan daftar mailbox.');
        }

        return $result['data'] ?? [];
    }

}
