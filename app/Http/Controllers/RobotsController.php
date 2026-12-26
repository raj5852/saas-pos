<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class RobotsController extends Controller
{
    public function __invoke(): Response
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /user',
            'Disallow: /superadmin',
            'Disallow: /a4-invoice',
            'Disallow: /sale-invoice',
            'Disallow: /sale-chalan',
            'Disallow: /subscription-expired',
            'Disallow: /locale',
            'Disallow: /shop-appearance',
            'Disallow: /up',
            '',
            'Sitemap: '.route('sitemap'),
            '',
        ];

        return response(implode("\n", $lines), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
