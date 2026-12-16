<?php

namespace App\Filament\Widgets;

use App\Models\Tenant;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;
use Illuminate\Support\Carbon;

class SubscriptionEndingNotice extends Widget
{
    protected static ?int $sort = -11;

    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.subscription-ending-notice';

    /**
     * @var int | string | array<string, int | null>
     */
    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return static::noticeForCurrentShop() !== null;
    }

    /**
     * @return array{days: int, end_date: string}|null
     */
    public static function noticeForCurrentShop(): ?array
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            return null;
        }

        return Tenant::subscriptionEndingNotice($user->tenant_id);
    }

    public function message(): string
    {
        $notice = static::noticeForCurrentShop();

        if ($notice === null) {
            return '';
        }

        $date = Carbon::parse($notice['end_date'])->translatedFormat('j F Y');

        return match ($notice['days']) {
            0 => __('Your subscription ends today, :date.', ['date' => $date]),
            1 => __('Your subscription ends tomorrow, :date.', ['date' => $date]),
            default => __('Your subscription ends in :days days, on :date.', [
                'days' => $notice['days'],
                'date' => $date,
            ]),
        };
    }

    public function renewUrl(): string
    {
        return 'https://wa.me/8801316288272?text='.rawurlencode(__('Hello, I want to renew my shop subscription.'));
    }
}
