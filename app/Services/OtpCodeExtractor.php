<?php

namespace App\Services;

use App\Models\InboxMessage;
use Illuminate\Support\Str;

class OtpCodeExtractor
{
    private const VERIFICATION_KEYWORDS = '/\b(otp|one[- ]time|verification|verify|verifikasi|kode|code|aktivasi|activate|activation|sign[- ]?in|login)\b/i';

    /**
     * Mengambil kode OTP/verifikasi dari email. Email dari Anthropic (Claude) dianggap verifikasi
     * sehingga kode 4-8 digit diterima; pengirim lain hanya dianggap OTP bila ada kata kunci verifikasi.
     */
    public function extract(InboxMessage $message): ?string
    {
        $text = $message->subject."\n".$message->body;
        $isClaudeSender = Str::contains(Str::lower($message->from_email), 'anthropic')
            || Str::contains(Str::lower($text), 'claude');

        if (! $isClaudeSender && preg_match(self::VERIFICATION_KEYWORDS, $text) !== 1) {
            return null;
        }

        if (preg_match('/(?<!\d)(\d{6})(?!\d)/', $text, $matches) === 1) {
            return $matches[1];
        }

        if ($isClaudeSender && preg_match('/(?<!\d)(\d{4,8})(?!\d)/', $text, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }
}
