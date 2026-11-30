<?php

use Illuminate\Support\Str;

if (! function_exists('money')) {
    function money(float $amount): string
    {
        $amount = round(abs($amount), 2);

        if ($amount === 0.0) {
            return '—';
        }

        return '৳'.number_format($amount, 2);
    }
}

if (! function_exists('get_uuid')) {
    function get_uuid(): string
    {
        return Str::uuid().time();
    }
}
