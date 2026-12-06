<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class BulkSmsBdGateway
{
    public function send(string $commaSeparatedNumbers, string $message): Response
    {
        $this->ensureConfigured();

        $message = trim($message);

        if ($message === '') {
            throw new InvalidArgumentException('SMS message cannot be empty.');
        }

        if (trim($commaSeparatedNumbers) === '') {
            throw new InvalidArgumentException('At least one phone number is required.');
        }

        /** @var string $url */
        $url = config('services.bulksmsbd.url');

        return Http::withoutVerifying()
            ->asForm()
            ->timeout(30)
            ->post($url, [
                'api_key' => config('services.bulksmsbd.api_key'),
                'senderid' => config('services.bulksmsbd.sender_id'),
                'number' => $commaSeparatedNumbers,
                'message' => $message,
            ]);
    }

    public function successful(Response $response): bool
    {
        if (! $response->successful()) {
            return false;
        }

        $body = $response->json();

        if (! is_array($body)) {
            return true;
        }

        if (array_key_exists('response_code', $body)) {
            return (int) $body['response_code'] === 202;
        }

        return true;
    }

    public function failureMessage(Response $response): string
    {
        $body = $response->json();

        if (is_array($body)) {
            foreach (['error_message', 'success_message', 'message'] as $key) {
                if (filled($body[$key] ?? null)) {
                    return (string) $body[$key];
                }
            }
        }

        if (filled($response->body())) {
            return $response->body();
        }

        return 'The SMS provider returned an unexpected response.';
    }

    public function ensureConfigured(): void
    {
        if (blank(config('services.bulksmsbd.api_key')) || blank(config('services.bulksmsbd.sender_id'))) {
            throw new RuntimeException('BulkSMS BD API key and sender ID are not configured.');
        }
    }

    public static function normalizeBangladeshMsisdn(string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '880') && strlen($digits) >= 13) {
            return $digits;
        }

        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            return '88'.$digits;
        }

        if (strlen($digits) === 10 && str_starts_with($digits, '1')) {
            return '880'.$digits;
        }

        if (strlen($digits) >= 11) {
            return $digits;
        }

        return null;
    }

    /**
     * @param  list<string>  $phones
     */
    public static function commaSeparatedNumbers(array $phones): string
    {
        $normalized = [];

        foreach ($phones as $phone) {
            $msisdn = self::normalizeBangladeshMsisdn($phone);

            if ($msisdn === null) {
                throw new InvalidArgumentException("Invalid phone number [{$phone}].");
            }

            $normalized[$msisdn] = $msisdn;
        }

        return implode(',', array_values($normalized));
    }
}
