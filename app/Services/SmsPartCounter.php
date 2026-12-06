<?php

namespace App\Services;

class SmsPartCounter
{
    public const GSM_SINGLE_LIMIT = 160;

    public const GSM_MULTIPART_LIMIT = 153;

    public const UNICODE_SINGLE_LIMIT = 70;

    public const UNICODE_MULTIPART_LIMIT = 67;

    public static function requiresUnicodeEncoding(string $message): bool
    {
        return preg_match('/[^\x00-\x7F]/', $message) === 1;
    }

    public static function containsEmoji(string $message): bool
    {
        if ($message === '') {
            return false;
        }

        return preg_match('/\p{Extended_Pictographic}/u', $message) === 1;
    }

    public static function partsForMessage(string $message): int
    {
        $message = trim($message);

        if ($message === '') {
            return 0;
        }

        if (self::requiresUnicodeEncoding($message)) {
            $length = mb_strlen($message, 'UTF-8');

            if ($length <= self::UNICODE_SINGLE_LIMIT) {
                return 1;
            }

            return (int) ceil($length / self::UNICODE_MULTIPART_LIMIT);
        }

        $length = strlen($message);

        if ($length <= self::GSM_SINGLE_LIMIT) {
            return 1;
        }

        return (int) ceil($length / self::GSM_MULTIPART_LIMIT);
    }

    public static function totalCreditsForSend(string $message, int $recipientCount): int
    {
        if ($recipientCount < 1) {
            return 0;
        }

        return self::partsForMessage($message) * $recipientCount;
    }

    public static function hint(string $message, int $recipientCount): string
    {
        $parts = self::partsForMessage($message);

        if ($parts === 0) {
            return '—';
        }

        if ($recipientCount < 1) {
            return (string) $parts;
        }

        return (string) self::totalCreditsForSend($message, $recipientCount);
    }
}
