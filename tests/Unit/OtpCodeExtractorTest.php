<?php

namespace Tests\Unit;

use App\Models\InboxMessage;
use App\Services\OtpCodeExtractor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class OtpCodeExtractorTest extends TestCase
{
    #[DataProvider('extractionCases')]
    public function test_extracts_the_verification_code(string $fromEmail, string $subject, string $body, ?string $expected): void
    {
        $message = new InboxMessage(['from_email' => $fromEmail, 'subject' => $subject, 'body' => $body]);

        $this->assertSame($expected, (new OtpCodeExtractor)->extract($message));
    }

    public static function extractionCases(): array
    {
        return [
            'claude sender with six digit code' => ['no-reply@anthropic.com', 'Sign in to Claude', 'Your code is 123456.', '123456'],
            'claude sender ignores year when six digit code is present' => ['no-reply@anthropic.com', 'Claude', 'Sent in 2026. Code: 654321', '654321'],
            'claude sender accepts shorter code as fallback' => ['no-reply@anthropic.com', 'Claude code', 'Code: 4821', '4821'],
            'other sender with keyword and six digit code' => ['noreply@example.com', 'Kode verifikasi', 'Kode Anda 909090', '909090'],
            'other sender without keyword is ignored' => ['shop@example.com', 'Promo', 'Diskon 123456 hari ini', null],
            'keyword without any code returns null' => ['noreply@example.com', 'Verify', 'Please verify your email.', null],
        ];
    }
}
