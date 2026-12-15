<?php

use App\Models\Setting;
use Illuminate\Support\Str;

if (! function_exists('money')) {
    function money(float $amount): string
    {
        $amount = round(abs($amount), 2);

        if ($amount === 0.0) {
            return '—';
        }

        return number_format($amount, 2).' '.Setting::currencyName();
    }
}

if (! function_exists('signedMoney')) {
    function signedMoney(float $amount): string
    {
        $amount = round($amount, 2);

        if ($amount === 0.0) {
            return '—';
        }

        $prefix = $amount < 0 ? '-' : '';

        return $prefix.number_format(abs($amount), 2).' '.Setting::currencyName();
    }
}

if (! function_exists('get_uuid')) {
    function get_uuid(): string
    {
        return Str::uuid().time();
    }
}

if (! function_exists('user_agent_summary')) {
    /**
     * @return array{browser: string, device: string}
     */
    function user_agent_summary(?string $userAgent): array
    {
        $userAgent = strtolower($userAgent ?? '');

        $browser = 'Unknown browser';

        if (str_contains($userAgent, 'edg/')) {
            $browser = 'Edge';
        } elseif (str_contains($userAgent, 'firefox/')) {
            $browser = 'Firefox';
        } elseif (str_contains($userAgent, 'chrome/') || str_contains($userAgent, 'crios/')) {
            $browser = 'Chrome';
        } elseif (str_contains($userAgent, 'safari/') && ! str_contains($userAgent, 'chrome/')) {
            $browser = 'Safari';
        } elseif (str_contains($userAgent, 'opr/') || str_contains($userAgent, 'opera')) {
            $browser = 'Opera';
        }

        $device = 'Desktop';

        if (str_contains($userAgent, 'ipad') || str_contains($userAgent, 'tablet')) {
            $device = 'Tablet';
        } elseif (str_contains($userAgent, 'mobile')
            || str_contains($userAgent, 'iphone')
            || str_contains($userAgent, 'android')) {
            $device = 'Mobile';
        }

        return [
            'browser' => $browser,
            'device' => $device,
        ];
    }
}
